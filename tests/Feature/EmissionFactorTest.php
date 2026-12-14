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

class EmissionFactorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_emission_factor_preserves_value_unit_and_reference(): void
    {
        $factor = EmissionFactor::create([
            'name' => 'Electricity test factor',
            'type' => 'electricity',
            'unit' => 'kg CO2e/kWh',
            'value_kg_co2e' => '0.81234',
            'source' => 'Isolated test reference for electricity',
            'year' => 2026,
        ])->fresh();

        $this->assertSame('Electricity test factor', $factor->name);
        $this->assertSame('electricity', $factor->type);
        $this->assertSame('0.81234', $factor->value_kg_co2e);
        $this->assertSame('kg CO2e/kWh', $factor->unit);
        $this->assertSame('Isolated test reference for electricity', $factor->source);
        $this->assertSame(2026, $factor->year);
        $this->assertNotNull($factor->created_at);
        $this->assertNotNull($factor->updated_at);
    }

    public function test_zero_emission_factor_can_be_stored_without_consumer_records(): void
    {
        $factor = EmissionFactor::create([
            'name' => 'Material test factor',
            'type' => 'material',
            'unit' => 'kg CO2e/kg',
            'value_kg_co2e' => '0.00000',
            'source' => 'Isolated test reference for material',
            'year' => 2025,
        ])->fresh();

        $this->assertSame('0.00000', $factor->value_kg_co2e);
        $this->assertSame('kg CO2e/kg', $factor->unit);
        $this->assertSame(2025, $factor->year);
        $this->assertDatabaseCount('emission_factors', 1);
    }

    public function test_source_and_year_are_nullable_as_defined_in_the_erd(): void
    {
        $factor = EmissionFactor::create([
            'name' => 'Test factor awaiting reference',
            'type' => 'material',
            'unit' => 'kg CO2e/kg',
            'value_kg_co2e' => '0.12345',
        ])->fresh();

        $this->assertSame('0.12345', $factor->value_kg_co2e);
        $this->assertNull($factor->source);
        $this->assertNull($factor->year);
    }

    public function test_admin_can_access_crud_endpoints(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $factor = EmissionFactor::create([
            'name' => 'Listrik PLN Jawa-Bali',
            'type' => 'electricity',
            'unit' => 'kg CO2e/kWh',
            'value_kg_co2e' => 0.87000,
        ]);

        $this->actingAs($admin)->get('/green/faktor-emisi')->assertStatus(200);
        $this->actingAs($admin)->get('/green/faktor-emisi/create')->assertStatus(200);
        $this->actingAs($admin)->get("/green/faktor-emisi/{$factor->id}")->assertStatus(200);
        $this->actingAs($admin)->get("/green/faktor-emisi/{$factor->id}/edit")->assertStatus(200);

        // Store
        $postRes = $this->actingAs($admin)->post('/green/faktor-emisi', [
            'name' => 'Kapas Organik',
            'type' => 'material',
            'unit' => 'kg CO2e/kg',
            'value_kg_co2e' => 1.25000,
            'source' => 'Ecoinvent 3.8',
            'year' => 2024,
        ]);
        $postRes->assertRedirect('/green/faktor-emisi');
        $this->assertDatabaseHas('emission_factors', ['name' => 'Kapas Organik']);

        // Update
        $putRes = $this->actingAs($admin)->put("/green/faktor-emisi/{$factor->id}", [
            'name' => 'Listrik PLN Jawa-Bali Rev',
            'type' => 'electricity',
            'unit' => 'kg CO2e/kWh',
            'value_kg_co2e' => 0.85000,
            'source' => 'ESDM 2024',
            'year' => 2024,
        ]);
        $putRes->assertRedirect('/green/faktor-emisi');
        $this->assertDatabaseHas('emission_factors', ['name' => 'Listrik PLN Jawa-Bali Rev']);

        // Delete
        $delRes = $this->actingAs($admin)->delete("/green/faktor-emisi/{$factor->id}");
        $delRes->assertRedirect('/green/faktor-emisi');
        $this->assertDatabaseMissing('emission_factors', ['id' => $factor->id]);
    }

    public function test_factor_value_is_displayed_in_indonesian_format(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $factor = EmissionFactor::create([
            'name' => 'Baja Daur Ulang',
            'type' => 'material',
            'unit' => 'kg CO2e/kg',
            'value_kg_co2e' => 1250.5,
        ]);

        $this->actingAs($admin)->get('/green/faktor-emisi')
            ->assertOk()
            ->assertSee('1.250,5')
            ->assertDontSee('1,250.50000');

        $this->actingAs($admin)->get("/green/faktor-emisi/{$factor->id}")
            ->assertOk()
            ->assertSee('1.250,5');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/green/faktor-emisi')->assertRedirect('/login');
        $this->post('/green/faktor-emisi', [])->assertRedirect('/login');
    }

    public function test_unauthorized_user_is_forbidden(): void
    {
        $user = User::factory()->create();
        $user->assignRole('gudang');

        $this->actingAs($user)->get('/green/faktor-emisi')->assertForbidden();
        $this->actingAs($user)->post('/green/faktor-emisi', [])->assertForbidden();
    }

    public function test_electricity_factor_must_use_per_kwh_unit(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/green/faktor-emisi', [
            'name' => 'Listrik salah satuan',
            'type' => 'electricity',
            'unit' => 'kg CO2e/kg',
            'value_kg_co2e' => 0.87,
        ])->assertSessionHasErrors('unit');

        $this->assertDatabaseMissing('emission_factors', ['name' => 'Listrik salah satuan']);

        $this->actingAs($admin)->post('/green/faktor-emisi', [
            'name' => 'Listrik benar',
            'type' => 'electricity',
            'unit' => 'kg CO2e/kWh',
            'value_kg_co2e' => 0.87,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('emission_factors', ['name' => 'Listrik benar']);
    }

    public function test_material_factor_is_not_forced_to_kwh_unit(): void
    {
        $this->actingAs($this->admin())->post('/green/faktor-emisi', [
            'name' => 'Kapas',
            'type' => 'material',
            'unit' => 'kg CO2e/kg',
            'value_kg_co2e' => 1.25,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('emission_factors', ['name' => 'Kapas']);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->actingAs($this->admin())->post('/green/faktor-emisi', [
            'name' => '',
            'type' => 'unknown',
            'unit' => '',
            'value_kg_co2e' => -1,
            'year' => 1800,
        ])->assertSessionHasErrors(['name', 'type', 'unit', 'value_kg_co2e', 'year']);

        $this->assertDatabaseCount('emission_factors', 0);
    }

    public function test_factor_used_by_machine_cannot_be_deleted(): void
    {
        $factor = $this->electricityFactor();
        Machine::create([
            'code' => 'MSN-EF',
            'name' => 'Mesin uji',
            'power_kw' => 2,
            'power_unit' => 'kW',
            'emission_factor_id' => $factor->id,
            'status' => 'active',
        ]);

        $this->actingAs($this->admin())
            ->delete("/green/faktor-emisi/{$factor->id}")
            ->assertRedirect('/green/faktor-emisi')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('emission_factors', ['id' => $factor->id]);
        $this->assertDatabaseHas('machines', ['code' => 'MSN-EF', 'emission_factor_id' => $factor->id]);
    }

    public function test_factor_used_by_green_bom_material_cannot_be_deleted(): void
    {
        $factor = EmissionFactor::create([
            'name' => 'Kapas',
            'type' => 'material',
            'unit' => 'kg CO2e/kg',
            'value_kg_co2e' => 1.25,
        ]);
        $product = Product::create(['sku' => 'PRD-EF', 'name' => 'Produk uji', 'unit' => 'pcs', 'selling_price' => 0]);
        $bom = GreenBom::create(['product_id' => $product->id, 'version' => 'v1', 'output_qty' => 1]);
        $bom->materials()->create([
            'material_name' => 'Kapas',
            'emission_factor_id' => $factor->id,
            'quantity' => 2,
            'unit' => 'kg',
        ]);

        $this->actingAs($this->admin())
            ->delete("/green/faktor-emisi/{$factor->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('emission_factors', ['id' => $factor->id]);
        $this->assertDatabaseHas('green_bom_materials', ['emission_factor_id' => $factor->id]);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    private function electricityFactor(): EmissionFactor
    {
        return EmissionFactor::create([
            'name' => 'Listrik PLN',
            'type' => 'electricity',
            'unit' => 'kg CO2e/kWh',
            'value_kg_co2e' => 0.87,
        ]);
    }
}
