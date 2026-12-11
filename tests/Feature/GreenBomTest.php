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

class GreenBomTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_green_bom_master_detail_creation_and_calculation(): void
    {
        $user = User::factory()->create();
        $user->assignRole('produksi');

        $product = Product::create([
            'sku'           => 'PRD-ECO-01',
            'name'          => 'Eco Tote Bag',
            'unit'          => 'pcs',
            'selling_price' => 50000,
        ]);

        $electricFactor = EmissionFactor::create([
            'name'          => 'Listrik PLN',
            'type'          => 'electricity',
            'unit'          => 'kg CO2e/kWh',
            'value_kg_co2e' => 0.80000,
        ]);

        $materialFactor = EmissionFactor::create([
            'name'          => 'Kain Kanvas Organik',
            'type'          => 'material',
            'unit'          => 'kg CO2e/kg',
            'value_kg_co2e' => 2.00000,
        ]);

        $machine = Machine::create([
            'code'               => 'MSN-SEW-01',
            'name'               => 'Mesin Jahit Industri',
            'power_kw'           => 1.5,
            'power_unit'         => 'kW',
            'emission_factor_id' => $electricFactor->id,
            'status'             => 'active',
        ]);

        // Form create
        $this->actingAs($user)->get('/produksi/bom/create')->assertStatus(200);

        // Store BoM
        // Material: 0.5 kg * 2.00000 = 1.0 kg CO2e, cost 0.5 * 20000 = 10000
        // Machine: 2 hours * 1.5 kW * 0.80000 = 2.4 kg CO2e, cost 2 * 10000 = 20000
        // Total emission = 3.4 kg CO2e
        // Total cost = 30000
        $postRes = $this->actingAs($user)->post('/produksi/bom', [
            'product_id' => $product->id,
            'version'    => 'v1.0',
            'output_qty' => 1.0,
            'materials'  => [
                [
                    'material_name'      => 'Kain Kanvas Organik',
                    'emission_factor_id' => $materialFactor->id,
                    'quantity'           => 0.5,
                    'unit'               => 'kg',
                    'unit_cost'          => 20000,
                ],
            ],
            'machines'   => [
                [
                    'machine_id'    => $machine->id,
                    'hours'         => 2.0,
                    'rate_per_hour' => 10000,
                ],
            ],
        ]);

        $postRes->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('green_boms', [
            'product_id'     => $product->id,
            'version'        => 'v1.0',
            'total_emission' => 3.4,
            'total_cost'     => 30000,
        ]);

        $bom = GreenBom::where('product_id', $product->id)->first();
        $this->assertCount(1, $bom->materials);
        $this->assertCount(1, $bom->machines);
        $this->assertEquals(3.4, $bom->emission_per_unit);
        $this->assertEquals(30000, $bom->cost_per_unit);

        // Show BoM
        $this->actingAs($user)->get("/produksi/bom/{$bom->id}")->assertStatus(200);

        // Hitung endpoint
        $hitungRes = $this->actingAs($user)->post("/produksi/bom/{$bom->id}/hitung");
        $hitungRes->assertRedirect();

        // Update BoM
        $putRes = $this->actingAs($user)->put("/produksi/bom/{$bom->id}", [
            'output_qty' => 2.0,
            'materials'  => [
                [
                    'material_name'      => 'Kain Kanvas Organik',
                    'emission_factor_id' => $materialFactor->id,
                    'quantity'           => 1.0,
                    'unit'               => 'kg',
                    'unit_cost'          => 20000,
                ],
            ],
            'machines'   => [],
        ]);
        $putRes->assertSessionHasNoErrors()->assertRedirect("/produksi/bom/{$bom->id}");
        $bom->refresh();
        $this->assertEquals(2.0, (float) $bom->total_emission);
        $this->assertEquals(1.0, $bom->emission_per_unit); // 2.0 emission / 2 units output = 1.0 per unit

        // Delete BoM
        $delRes = $this->actingAs($user)->delete("/produksi/bom/{$bom->id}");
        $delRes->assertRedirect('/produksi/bom');
        $this->assertDatabaseMissing('green_boms', ['id' => $bom->id]);
    }

    public function test_green_bom_used_by_work_order_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $user->assignRole('produksi');

        $product = Product::create(['sku' => 'PRD-WO', 'name' => 'Produk WO', 'unit' => 'pcs', 'selling_price' => 0]);
        $bom = GreenBom::create(['product_id' => $product->id, 'version' => 'v1', 'output_qty' => 1]);
        WorkOrder::forceCreate([
            'wo_number' => 'WO-BOM-001',
            'product_name' => $product->name,
            'product_id' => $product->id,
            'bom_id' => $bom->id,
            'target_quantity' => 5,
        ]);

        $this->actingAs($user)
            ->delete("/produksi/bom/{$bom->id}")
            ->assertRedirect('/produksi/bom')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('green_boms', ['id' => $bom->id]);
    }
}
