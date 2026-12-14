<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\WorkOrder;
use App\Models\WorkOrderMaterial;
use App\Services\EcoPassportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicEcoPassportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:' . base64_encode(random_bytes(32))]);
        $this->withoutVite();
    }

    public function test_published_passport_renders_product_batch_emissions_and_origins_without_costs(): void
    {
        $product = Product::create([
            'sku' => 'PROD-ECO-01',
            'name' => 'Kursi Rotan Teras Sirkular',
            'category' => 'Furnitur',
            'unit' => 'unit',
            'selling_price' => 875000,
        ]);

        $supplier = Supplier::create([
            'code' => 'SUP-CRB-01',
            'name' => 'Koperasi Anyam Cirebon',
            'city' => 'Cirebon',
            'province' => 'Jawa Barat',
            'country' => 'Indonesia',
            'status' => 'active',
        ]);

        $workOrder = WorkOrder::create([
            'wo_number' => 'WO-PUB-001',
            'product_name' => 'Kursi Rotan Teras Sirkular',
            'product_id' => $product->id,
            'target_quantity' => '10.00',
            'actual_quantity' => '10.00',
            'actual_emission' => '42.0000',
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        WorkOrderMaterial::create([
            'work_order_id' => $workOrder->id,
            'material_name' => 'Rotan Sega Cirebon',
            'supplier_id' => $supplier->id,
            'required_quantity' => '25.00',
            'actual_quantity' => '25.00',
            'unit' => 'kg',
            'unit_cost' => '999500.00',
            'emission_factor' => '1.6800',
        ]);

        $service = app(EcoPassportService::class);
        $passport = $service->createDraft($workOrder);
        $service->publish($passport);

        $response = $this->get(route('public.passport.show', ['kode' => $passport->unique_code]));

        $response->assertOk();
        $response->assertViewIs('public.passport_scan');
        $response->assertSee('Eco-Passport Resmi');
        $response->assertSee('Kursi Rotan Teras Sirkular');
        $response->assertSee('WO-PUB-001');
        $response->assertSee($passport->unique_code);
        $response->assertSee('4,20');
        $response->assertSee('42,00 kg CO₂e');
        $response->assertSee('Rotan Sega Cirebon');
        $response->assertSee('Koperasi Anyam Cirebon');
        $response->assertSee('Cirebon, Jawa Barat, Indonesia');
        $response->assertSee('<svg', false);

        // NFR-11: data harga jual dan biaya bahan internal tidak boleh bocor ke halaman publik.
        $response->assertDontSee('875000');
        $response->assertDontSee('875.000');
        $response->assertDontSee('999500');
        $response->assertDontSee('999.500');
    }

    public function test_withdrawn_and_unknown_passports_show_unavailable_state_without_leaking_data(): void
    {
        $workOrder = WorkOrder::create([
            'wo_number' => 'WO-RAHASIA-09',
            'product_name' => 'Produk Rahasia Ditarik',
            'target_quantity' => '5.00',
            'actual_quantity' => '5.00',
            'actual_emission' => '15.0000',
            'status' => 'completed',
        ]);

        $service = app(EcoPassportService::class);
        $passport = $service->createDraft($workOrder);
        $service->publish($passport);
        $service->withdraw($passport);

        $withdrawnResponse = $this->get(route('public.passport.show', ['kode' => $passport->unique_code]));
        $withdrawnResponse->assertOk();
        $withdrawnResponse->assertSee('Eco-Passport Tidak Tersedia');
        $withdrawnResponse->assertSee('Paspor Ditarik');
        $withdrawnResponse->assertDontSee('Produk Rahasia Ditarik');
        $withdrawnResponse->assertDontSee('WO-RAHASIA-09');

        $missingResponse = $this->get(route('public.passport.show', ['kode' => 'ECO-PASS-TIDAK-ADA']));
        $missingResponse->assertOk();
        $missingResponse->assertSee('Eco-Passport Tidak Tersedia');
        $missingResponse->assertSee('ECO-PASS-TIDAK-ADA');
        $missingResponse->assertDontSee('Produk Rahasia Ditarik');
    }

    public function test_sample_code_renders_demo_preview_when_no_published_sample_exists(): void
    {
        $response = $this->get(route('public.passport.show', ['kode' => 'sample']));

        $response->assertOk();
        $response->assertSee('Contoh Demo Eco-Passport');
        $response->assertSee('Kursi Rotan Teras Alami');
        $response->assertSee('<svg', false);
    }
}
