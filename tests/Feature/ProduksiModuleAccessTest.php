<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProduksiModuleAccessTest extends TestCase
{
    use RefreshDatabase;

    private const PRODUKSI_ROUTES = [
        '/produksi',
        '/produksi/mesin',
        '/produksi/produk',
        '/produksi/bom',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_is_redirected_to_login_from_produksi_routes(): void
    {
        foreach (self::PRODUKSI_ROUTES as $route) {
            $this->get($route)->assertRedirect('/login');
        }
    }

    public function test_unauthorized_roles_receive_forbidden_on_produksi_routes(): void
    {
        foreach (['hr', 'pembelian', 'gudang', 'penjualan'] as $role) {
            $user = User::factory()->create();
            $user->assignRole($role);
            $this->actingAs($user);

            foreach (self::PRODUKSI_ROUTES as $route) {
                $this->get($route)->assertForbidden();
            }
        }
    }

    public function test_produksi_and_admin_roles_can_access_produksi_routes(): void
    {
        foreach (['produksi', 'admin'] as $role) {
            $user = User::factory()->create();
            $user->assignRole($role);
            $this->actingAs($user);

            foreach (self::PRODUKSI_ROUTES as $route) {
                $this->get($route)->assertOk();
            }
        }
    }
}
