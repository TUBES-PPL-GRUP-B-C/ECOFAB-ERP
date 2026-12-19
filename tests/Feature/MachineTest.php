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

class MachineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_machine_crud_and_relationships(): void
    {
        $user = User::factory()->create();
        $user->assignRole('produksi');

        $factor = EmissionFactor::create([
            'name' => 'Listrik PLN',
            'type' => 'electricity',
            'unit' => 'kg CO2e/kWh',
            'value_kg_co2e' => 0.85,
        ]);

        // Index & Create
        $this->actingAs($user)->get('/produksi/mesin')->assertStatus(200);
        $this->actingAs($user)->get('/produksi/mesin/create')->assertStatus(200);

        // Store
        $postRes = $this->actingAs($user)->post('/produksi/mesin', [
            'code'               => 'MSN-001',
            'name'               => 'Mesin Tenun Shuttleless',
            'power_kw'           => 5.5,
            'power_unit'         => 'kW',
            'emission_factor_id' => $factor->id,
            'status'             => 'active',
            'maintenance_due'    => '2026-12-31',
            'notes'              => 'Kapasitas 100m/jam',
        ]);
        $postRes->assertRedirect('/produksi/mesin');
        $this->assertDatabaseHas('machines', ['code' => 'MSN-001', 'power_kw' => 5.5]);

        $machine = Machine::where('code', 'MSN-001')->first();
        $this->assertSame('Listrik PLN', $machine->emissionFactor->name);

        // Show & Edit
        $this->actingAs($user)->get("/produksi/mesin/{$machine->id}")->assertStatus(200);
        $this->actingAs($user)->get("/produksi/mesin/{$machine->id}/edit")->assertStatus(200);

        // Update
        $putRes = $this->actingAs($user)->put("/produksi/mesin/{$machine->id}", [
            'code'               => 'MSN-001',
            'name'               => 'Mesin Tenun Shuttleless Updated',
            'power_kw'           => 6.0,
            'power_unit'         => 'kW',
            'emission_factor_id' => $factor->id,
            'status'             => 'maintenance',
        ]);
        $putRes->assertRedirect('/produksi/mesin');
        $this->assertDatabaseHas('machines', ['name' => 'Mesin Tenun Shuttleless Updated', 'status' => 'maintenance']);

        // Destroy
        $delRes = $this->actingAs($user)->delete("/produksi/mesin/{$machine->id}");
        $delRes->assertRedirect('/produksi/mesin');
        $this->assertDatabaseMissing('machines', ['id' => $machine->id]);
    }

    public function test_machine_power_and_factor_are_displayed_in_indonesian_format(): void
    {
        $user = User::factory()->create();
        $user->assignRole('produksi');

        $factor = EmissionFactor::create([
            'name' => 'Listrik PLN',
            'type' => 'electricity',
            'unit' => 'kg CO2e/kWh',
            'value_kg_co2e' => 0.87,
        ]);
        $machine = Machine::create([
            'code' => 'MSN-FMT',
            'name' => 'Mesin Amplas',
            'power_kw' => 1250.75,
            'power_unit' => 'kW',
            'emission_factor_id' => $factor->id,
            'status' => 'active',
        ]);

        $this->actingAs($user)->get('/produksi/mesin')
            ->assertOk()
            ->assertSee('1.250,75 kW')
            ->assertSee('Listrik PLN (0,87 kg CO2e/kWh)', false)
            ->assertDontSee('1,250.75');

        $this->actingAs($user)->get("/produksi/mesin/{$machine->id}")
            ->assertOk()
            ->assertSee('1.250,75 kW');

        $this->actingAs($user)->get('/produksi/mesin/create')
            ->assertOk()
            ->assertSee('Listrik PLN (0,87 kg CO2e/kWh)', false);
    }

    public function test_guest_and_unauthorized_access(): void
    {
        $this->get('/produksi/mesin')->assertRedirect('/login');

        $user = User::factory()->create();
        $user->assignRole('penjualan');
        $this->actingAs($user)->get('/produksi/mesin')->assertForbidden();
    }

    public function test_machine_requires_electricity_factor_and_kw_unit(): void
    {
        $materialFactor = EmissionFactor::create([
            'name' => 'Kapas',
            'type' => 'material',
            'unit' => 'kg CO2e/kg',
            'value_kg_co2e' => 1.25,
        ]);

        $this->actingAs($this->produksiUser())->post('/produksi/mesin', [
            'code' => 'MSN-X',
            'name' => 'Mesin salah input',
            'power_kw' => 3,
            'power_unit' => 'W',
            'emission_factor_id' => $materialFactor->id,
            'status' => 'active',
        ])->assertSessionHasErrors(['power_unit', 'emission_factor_id']);

        $this->assertDatabaseMissing('machines', ['code' => 'MSN-X']);
    }

    public function test_invalid_machine_input_and_duplicate_code_are_rejected(): void
    {
        $user = $this->produksiUser();
        Machine::create(['code' => 'MSN-DUP', 'name' => 'Asli', 'power_kw' => 1, 'power_unit' => 'kW', 'status' => 'active']);

        $this->actingAs($user)->post('/produksi/mesin', [
            'code' => 'MSN-DUP',
            'name' => '',
            'power_kw' => -5,
            'power_unit' => 'kW',
            'status' => 'rusak',
        ])->assertSessionHasErrors(['code', 'name', 'power_kw', 'status']);

        $this->assertDatabaseCount('machines', 1);
    }

    public function test_machine_used_in_green_bom_cannot_be_deleted(): void
    {
        $machine = Machine::create(['code' => 'MSN-BOM', 'name' => 'Mesin BoM', 'power_kw' => 2, 'power_unit' => 'kW', 'status' => 'active']);
        $product = Product::create(['sku' => 'PRD-M', 'name' => 'Produk uji', 'unit' => 'pcs', 'selling_price' => 0]);
        $bom = GreenBom::create(['product_id' => $product->id, 'version' => 'v1', 'output_qty' => 1]);
        $bom->machines()->create(['machine_id' => $machine->id, 'hours' => 1.5, 'power_kw' => 2]);

        $this->actingAs($this->produksiUser())
            ->delete("/produksi/mesin/{$machine->id}")
            ->assertRedirect('/produksi/mesin')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('machines', ['id' => $machine->id]);
        $this->assertDatabaseHas('green_bom_machines', ['machine_id' => $machine->id]);
    }

    private function produksiUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('produksi');

        return $user;
    }

    public function test_decimal_step_is_rendered_on_the_number_input(): void
    {
        $this->withViewErrors([]);

        // Tanpa atribut step di <input>, browser menolak daya desimal seperti 3.5.
        $this->blade('<x-form-input name="power_kw" type="number" step="0.001" class="col-span-2" />')
            ->assertSee('<div class="space-y-1.5 col-span-2">', false);

        $html = (string) $this->blade('<x-form-input name="power_kw" type="number" step="0.001" />');
        $this->assertMatchesRegularExpression('/<input[^>]*step="0\.001"/', $html);
    }
}
