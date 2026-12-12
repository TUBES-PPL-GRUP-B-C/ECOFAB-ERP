<?php

namespace Tests\Feature;

use App\Models\EmissionFactor;
use App\Models\GreenBom;
use App\Models\Machine;
use App\Models\Product;
use App\Models\User;
use App\Services\GreenBomService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GreenBomDisplayTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private GreenBom $bom;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->user = User::factory()->create();
        $this->user->assignRole('produksi');

        $product = Product::create(['sku' => 'PRD-FMT', 'name' => 'Kursi Rotan', 'unit' => 'pcs', 'selling_price' => 0]);
        $rotan = EmissionFactor::create(['name' => 'Rotan', 'type' => 'material', 'unit' => 'kg CO2e/kg', 'value_kg_co2e' => 2.1]);
        $grid = EmissionFactor::create(['name' => 'PLN', 'type' => 'electricity', 'unit' => 'kg CO2e/kWh', 'value_kg_co2e' => 0.87]);
        $machine = Machine::create([
            'code' => 'MSN-FMT',
            'name' => 'Gergaji',
            'power_kw' => 3.5,
            'power_unit' => 'kW',
            'emission_factor_id' => $grid->id,
            'status' => 'active',
        ]);

        $this->bom = app(GreenBomService::class)->create([
            'product_id' => $product->id,
            'version' => 'v1.0',
            'output_qty' => 4,
            'materials' => [
                ['material_name' => 'Rotan', 'emission_factor_id' => $rotan->id, 'quantity' => 2.5, 'unit' => 'kg', 'unit_cost' => 45000],
            ],
            'machines' => [
                ['machine_id' => $machine->id, 'hours' => 1.5, 'rate_per_hour' => 25000],
            ],
        ]);
    }

    public function test_quantities_use_indonesian_format_without_trailing_zeros(): void
    {
        $this->actingAs($this->user)
            ->get(route('produksi.bom.index'))
            ->assertOk()
            ->assertSee('4 pcs')
            ->assertDontSee('4.000 pcs');

        $this->actingAs($this->user)
            ->get(route('produksi.bom.show', $this->bom))
            ->assertOk()
            ->assertSee('4 pcs')
            ->assertSee('2,5 kg')
            ->assertSee('1,5 Jam')
            ->assertSee('3,5 kW')
            ->assertDontSee('4.000 pcs');
    }
}
