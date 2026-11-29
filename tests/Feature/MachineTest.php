<?php

namespace Tests\Feature;

use App\Models\EmissionFactor;
use App\Models\Machine;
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

    public function test_guest_and_unauthorized_access(): void
    {
        $this->get('/produksi/mesin')->assertRedirect('/login');

        $user = User::factory()->create();
        $user->assignRole('penjualan');
        $this->actingAs($user)->get('/produksi/mesin')->assertForbidden();
    }
}
