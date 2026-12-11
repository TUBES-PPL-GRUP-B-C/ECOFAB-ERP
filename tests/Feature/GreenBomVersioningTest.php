<?php

namespace Tests\Feature;

use App\Models\EmissionFactor;
use App\Models\GreenBom;
use App\Models\Machine;
use App\Models\Product;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GreenBomVersioningTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Product $product;

    private EmissionFactor $cotton;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->user = User::factory()->create();
        $this->user->assignRole('produksi');

        $this->product = Product::create(['sku' => 'PRD-TOTE', 'name' => 'Tote Bag', 'unit' => 'pcs', 'selling_price' => 50000]);
        $this->cotton = EmissionFactor::create([
            'name' => 'Kapas Organik',
            'type' => 'material',
            'unit' => 'kg CO2e/kg',
            'value_kg_co2e' => 2.0,
        ]);
    }

    public function test_material_unit_must_match_emission_factor_unit(): void
    {
        $glue = EmissionFactor::create([
            'name' => 'Lem Air',
            'type' => 'material',
            'unit' => 'kg CO2e/liter',
            'value_kg_co2e' => 1.25,
        ]);

        $this->actingAs($this->user)
            ->post('/produksi/bom', $this->payload([
                'materials' => [
                    ['material_name' => 'Lem Air', 'emission_factor_id' => $glue->id, 'quantity' => 2, 'unit' => 'kg'],
                ],
            ]))
            ->assertSessionHasErrors('materials.0.unit');

        $this->actingAs($this->user)
            ->post('/produksi/bom', $this->payload([
                'materials' => [
                    ['material_name' => 'Lem Air', 'emission_factor_id' => $glue->id, 'quantity' => 2, 'unit' => 'Liter'],
                ],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('green_bom_materials', ['material_name' => 'Lem Air', 'unit' => 'Liter']);
    }

    public function test_bom_requires_at_least_one_material_and_material_type_factor(): void
    {
        $electricity = EmissionFactor::create([
            'name' => 'Listrik PLN',
            'type' => 'electricity',
            'unit' => 'kg CO2e/kWh',
            'value_kg_co2e' => 0.8,
        ]);

        $this->actingAs($this->user)
            ->post('/produksi/bom', $this->payload(['materials' => []]))
            ->assertSessionHasErrors('materials');

        $this->actingAs($this->user)
            ->post('/produksi/bom', $this->payload([
                'materials' => [
                    ['material_name' => 'Kapas', 'emission_factor_id' => $electricity->id, 'quantity' => 1, 'unit' => 'kwh'],
                ],
            ]))
            ->assertSessionHasErrors('materials.0.emission_factor_id');

        $this->assertDatabaseCount('green_boms', 0);
    }

    public function test_rows_are_kept_when_validation_fails(): void
    {
        $this->actingAs($this->user)
            ->from('/produksi/bom/create')
            ->post('/produksi/bom', $this->payload([
                'materials' => [
                    ['material_name' => 'Kapas Organik Grade A', 'emission_factor_id' => $this->cotton->id, 'quantity' => -1, 'unit' => 'kg'],
                    ['material_name' => 'Benang Daur Ulang', 'quantity' => 0.25, 'unit' => 'kg'],
                ],
            ]))
            ->assertRedirect('/produksi/bom/create');

        $this->actingAs($this->user)
            ->get('/produksi/bom/create')
            ->assertOk()
            ->assertSee('Kapas Organik Grade A')
            ->assertSee('Benang Daur Ulang');
    }

    public function test_new_version_copies_lines_and_uses_current_factor_values(): void
    {
        $source = $this->createBom('v1.0');
        $this->assertEquals(1.0, (float) $source->total_emission);

        $this->cotton->update(['value_kg_co2e' => 3.0]);

        $response = $this->actingAs($this->user)
            ->post("/produksi/bom/{$source->id}/versi-baru", ['new_version' => 'v1.1']);

        $newBom = GreenBom::where('version', 'v1.1')->firstOrFail();
        $response->assertRedirect("/produksi/bom/{$newBom->id}/edit");

        $this->assertSame($source->product_id, $newBom->product_id);
        $this->assertCount(1, $newBom->materials);
        $this->assertEquals(1.5, (float) $newBom->total_emission);
        $this->assertEquals(1.0, (float) $source->fresh()->total_emission);
    }

    public function test_new_version_name_must_be_unique_per_product(): void
    {
        $source = $this->createBom('v1.0');

        $this->actingAs($this->user)
            ->post("/produksi/bom/{$source->id}/versi-baru", ['new_version' => 'v1.0'])
            ->assertSessionHasErrors('new_version');

        $this->assertDatabaseCount('green_boms', 1);
    }

    public function test_bom_used_by_running_work_order_is_locked(): void
    {
        $bom = $this->createBom('v1.0');
        $this->attachWorkOrder($bom, 'in_progress');

        $this->actingAs($this->user)
            ->get("/produksi/bom/{$bom->id}/edit")
            ->assertRedirect("/produksi/bom/{$bom->id}")
            ->assertSessionHas('error');

        $this->actingAs($this->user)
            ->put("/produksi/bom/{$bom->id}", $this->payload(['output_qty' => 5]))
            ->assertSessionHas('error');

        $this->actingAs($this->user)
            ->post("/produksi/bom/{$bom->id}/hitung")
            ->assertSessionHas('error');

        $this->assertEquals(1.0, (float) $bom->fresh()->output_qty);
        $this->actingAs($this->user)->get("/produksi/bom/{$bom->id}")->assertOk()->assertSee('Buat Versi Baru');
    }

    public function test_draft_work_order_does_not_lock_bom(): void
    {
        $bom = $this->createBom('v1.0');
        $this->attachWorkOrder($bom, 'draft');

        $this->actingAs($this->user)
            ->put("/produksi/bom/{$bom->id}", $this->payload(['output_qty' => 2]))
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('error');

        $this->assertEquals(2.0, (float) $bom->fresh()->output_qty);
    }

    public function test_edit_keeps_inactive_machine_used_by_the_bom(): void
    {
        $machine = Machine::create(['code' => 'MSN-OLD', 'name' => 'Mesin Lama', 'power_kw' => 1, 'power_unit' => 'kW', 'status' => 'active']);
        $bom = $this->createBom('v1.0', [['machine_id' => $machine->id, 'hours' => 1]]);
        $machine->update(['status' => 'inactive']);

        $this->actingAs($this->user)
            ->get("/produksi/bom/{$bom->id}/edit")
            ->assertOk()
            ->assertSee('Mesin Lama');
    }

    public function test_search_does_not_escape_product_filter(): void
    {
        $this->createBom('v1.0');
        $other = Product::create(['sku' => 'PRD-OTHER', 'name' => 'Produk Lain', 'unit' => 'pcs', 'selling_price' => 0]);
        GreenBom::create(['product_id' => $other->id, 'version' => 'v1.0-lain', 'output_qty' => 1]);

        $this->actingAs($this->user)
            ->get("/produksi/bom?product_id={$this->product->id}&cari=v1.0")
            ->assertOk()
            ->assertSee('Tote Bag')
            ->assertDontSee('v1.0-lain');
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'product_id' => $this->product->id,
            'version' => 'v1.0',
            'output_qty' => 1,
            'materials' => [
                ['material_name' => 'Kapas Organik', 'emission_factor_id' => $this->cotton->id, 'quantity' => 0.5, 'unit' => 'kg', 'unit_cost' => 20000],
            ],
            'machines' => [],
        ], $overrides);
    }

    private function createBom(string $version, array $machines = []): GreenBom
    {
        $this->actingAs($this->user)
            ->post('/produksi/bom', $this->payload(['version' => $version, 'machines' => $machines]))
            ->assertSessionHasNoErrors();

        return GreenBom::where('version', $version)->firstOrFail();
    }

    private function attachWorkOrder(GreenBom $bom, string $status): void
    {
        WorkOrder::forceCreate([
            'wo_number' => 'WO-'.strtoupper($status),
            'product_name' => $this->product->name,
            'product_id' => $this->product->id,
            'bom_id' => $bom->id,
            'target_quantity' => 1,
            'status' => $status,
        ]);
    }
}
