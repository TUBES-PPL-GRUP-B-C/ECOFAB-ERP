<?php

namespace Tests\Feature;

use App\Models\EmissionFactor;
use App\Models\GreenBom;
use App\Models\Material;
use App\Models\MaterialStock;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WasteListing;
use App\Models\WasteOrder;
use App\Models\WasteRecord;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(UserSeeder::class);
    }

    public function test_dashboard_renders_empty_state_metrics_safely(): void
    {
        $admin = User::where('email', 'admin@ecofab.local')->firstOrFail();

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Total Emisi Bulan Ini');
        $response->assertSee('Work Order Aktif');
        $response->assertSee('Limbah Sirkular Tersedia');
        $response->assertSee('Order Limbah Menunggu');
        $response->assertSee('Seluruh stok material aman');
        $response->assertSee('Belum ada Work Order');
    }

    public function test_dashboard_displays_aggregated_operational_and_sustainability_metrics(): void
    {
        $admin = User::where('email', 'admin@ecofab.local')->firstOrFail();

        $warehouse = Warehouse::create([
            'code' => 'GDG-TEST-01',
            'name' => 'Gudang Uji',
            'status' => 'active',
        ]);

        $factor = EmissionFactor::create([
            'name' => 'Rotan Test',
            'type' => 'material',
            'unit' => 'kg',
            'value_kg_co2e' => 2.1,
        ]);

        $lowMaterial = Material::create([
            'sku' => 'MAT-KRITIS-01',
            'name' => 'Paku Anti Karat Uji',
            'category' => 'Aksesoris',
            'unit' => 'kg',
            'min_stock' => 50,
            'unit_cost' => 20000,
            'emission_factor_id' => $factor->id,
        ]);

        MaterialStock::create([
            'material_id' => $lowMaterial->id,
            'warehouse_id' => $warehouse->id,
            'qty' => 10,
        ]);

        $product = Product::create([
            'sku' => 'PROD-001',
            'name' => 'Kursi Rotan Teras',
            'category' => 'Kursi',
            'unit' => 'unit',
            'selling_price' => 450000,
        ]);

        GreenBom::create([
            'product_id' => $product->id,
            'version' => '1.0',
            'output_qty' => 10,
            'total_emission' => 42.4,
            'total_cost' => 1640000,
        ]);

        WorkOrder::create([
            'wo_number' => 'WO-AKTIF-01',
            'product_name' => 'Kursi Rotan Teras',
            'target_quantity' => 10,
            'status' => 'in_progress',
            'created_by' => $admin->id,
        ]);

        WorkOrder::create([
            'wo_number' => 'WO-SELESAI-01',
            'product_name' => 'Meja Bambu Lipat',
            'target_quantity' => 5,
            'actual_quantity' => 5,
            'actual_emission' => 125.5,
            'status' => 'completed',
            'completed_at' => now(),
            'created_by' => $admin->id,
        ]);

        $wasteRecord = WasteRecord::create([
            'waste_type' => 'Serbuk Kayu Jati',
            'weight_kg' => 80.5,
            'condition' => 'Bagus',
            'status' => 'listed',
            'created_by' => $admin->id,
        ]);

        $listing = new WasteListing([
            'waste_record_id' => $wasteRecord->id,
            'category' => 'Serbuk Kayu',
            'price_per_kg' => 5000,
            'available_weight' => 45.5,
        ]);
        $listing->status = 'published';
        $listing->save();

        WasteOrder::create([
            'waste_listing_id' => $listing->id,
            'buyer_name' => 'Pengrajin Lokal',
            'buyer_contact' => '08123456789',
            'requested_weight' => 15.0,
            'price_per_kg' => 5000,
        ]);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('125,5 kg CO₂e');
        $response->assertSee('1 Berjalan');
        $response->assertSee('45,5 kg');
        $response->assertSee('Perlu Approval');
        $response->assertSee('Paku Anti Karat Uji');
        $response->assertSee('Kursi Rotan Teras');
        $response->assertSee('4,24 kg CO₂e');
        $response->assertSee('WO-AKTIF-01');
        $response->assertSee('WO-SELESAI-01');
    }

    public function test_dashboard_hides_restricted_action_links_for_hr_role(): void
    {
        $hrUser = User::where('email', 'hr@ecofab.local')->firstOrFail();

        $response = $this->actingAs($hrUser)->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee('Buat Purchase Order (PO) Cepat');
        $response->assertDontSee('Lihat Semua WO');
    }
}
