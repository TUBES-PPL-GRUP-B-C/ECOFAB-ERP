<?php

namespace Tests\Feature;

use App\Models\EmissionFactor;
use App\Models\GreenBom;
use App\Models\Machine;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GreenBomCalculationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Product $product;

    private EmissionFactor $cotton;

    private EmissionFactor $electricity;

    private Machine $machine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->user = User::factory()->create();
        $this->user->assignRole('produksi');

        $this->product = Product::create(['sku' => 'PRD-CALC', 'name' => 'Kemeja Linen', 'unit' => 'pcs', 'selling_price' => 0]);
        $this->cotton = EmissionFactor::create(['name' => 'Linen', 'type' => 'material', 'unit' => 'kg CO2e/kg', 'value_kg_co2e' => 2.0]);
        $this->electricity = EmissionFactor::create(['name' => 'PLN', 'type' => 'electricity', 'unit' => 'kg CO2e/kWh', 'value_kg_co2e' => 0.8]);
        $this->machine = Machine::create([
            'code' => 'MSN-CALC',
            'name' => 'Mesin Jahit',
            'power_kw' => 1.5,
            'power_unit' => 'kW',
            'emission_factor_id' => $this->electricity->id,
            'status' => 'active',
        ]);
    }

    public function test_stored_line_subtotals_add_up_to_header_totals(): void
    {
        $bom = $this->createBom();

        // Bahan: 0.5 kg × 2.0 = 1.0 ; 0.333 kg × 2.0 = 0.666
        // Mesin: 2 jam × 1.5 kW × 0.8 = 2.4
        $this->assertEquals(4.066, (float) $bom->total_emission);
        $this->assertEquals(
            (float) $bom->total_emission,
            round($bom->materials->sum('subtotal_emission') + $bom->machines->sum('subtotal_emission'), 4)
        );
        $this->assertEquals(
            (float) $bom->total_cost,
            round($bom->materials->sum('subtotal_cost') + $bom->machines->sum('subtotal_cost'), 2)
        );
        $this->assertEquals(1.5, (float) $bom->machines->first()->power_kw);
    }

    public function test_recalculate_refreshes_line_subtotals_with_latest_master_data(): void
    {
        $bom = $this->createBom();

        $this->cotton->update(['value_kg_co2e' => 3.0]);
        $this->machine->update(['power_kw' => 2.0]);

        $this->actingAs($this->user)
            ->post("/produksi/bom/{$bom->id}/hitung")
            ->assertRedirect("/produksi/bom/{$bom->id}")
            ->assertSessionHas('success');

        $bom = $bom->fresh(['materials', 'machines']);

        // Bahan: 0.5 × 3.0 = 1.5 ; 0.333 × 3.0 = 0.999 ; Mesin: 2 × 2.0 × 0.8 = 3.2
        $this->assertEquals([1.5, 0.999], $bom->materials->pluck('subtotal_emission')->map(fn ($v) => (float) $v)->all());
        $this->assertEquals(3.2, (float) $bom->machines->first()->subtotal_emission);
        $this->assertEquals(2.0, (float) $bom->machines->first()->power_kw);
        $this->assertEquals(5.699, (float) $bom->total_emission);
    }

    public function test_result_too_large_for_storage_is_rejected_with_message(): void
    {
        $huge = EmissionFactor::create(['name' => 'Faktor ekstrem', 'type' => 'material', 'unit' => 'kg CO2e/kg', 'value_kg_co2e' => 9999999999.99999]);

        $this->actingAs($this->user)
            ->from('/produksi/bom/create')
            ->post('/produksi/bom', [
                'product_id' => $this->product->id,
                'version' => 'v-besar',
                'output_qty' => 1,
                'materials' => [
                    ['material_name' => 'Ekstrem', 'emission_factor_id' => $huge->id, 'quantity' => 99999999, 'unit' => 'kg'],
                ],
            ])
            ->assertRedirect('/produksi/bom/create')
            ->assertSessionHasErrors('materials');

        $this->assertDatabaseCount('green_boms', 0);
    }

    public function test_detail_warns_when_lines_have_no_emission_factor(): void
    {
        $this->actingAs($this->user)->post('/produksi/bom', [
            'product_id' => $this->product->id,
            'version' => 'v-tanpa-faktor',
            'output_qty' => 1,
            'materials' => [
                ['material_name' => 'Kancing', 'quantity' => 6, 'unit' => 'pcs'],
            ],
        ])->assertSessionHasNoErrors();

        $bom = GreenBom::where('version', 'v-tanpa-faktor')->firstOrFail();

        $this->actingAs($this->user)
            ->get("/produksi/bom/{$bom->id}")
            ->assertOk()
            ->assertSee('belum memiliki faktor emisi');
    }

    private function createBom(): GreenBom
    {
        $this->actingAs($this->user)->post('/produksi/bom', [
            'product_id' => $this->product->id,
            'version' => 'v1.0',
            'output_qty' => 3,
            'materials' => [
                ['material_name' => 'Linen', 'emission_factor_id' => $this->cotton->id, 'quantity' => 0.5, 'unit' => 'kg', 'unit_cost' => 80000],
                ['material_name' => 'Linen sisa', 'emission_factor_id' => $this->cotton->id, 'quantity' => 0.333, 'unit' => 'kg', 'unit_cost' => 80000.33],
            ],
            'machines' => [
                ['machine_id' => $this->machine->id, 'hours' => 2, 'rate_per_hour' => 12500.5],
            ],
        ])->assertSessionHasNoErrors();

        return GreenBom::with(['materials', 'machines'])->where('version', 'v1.0')->firstOrFail();
    }
}
