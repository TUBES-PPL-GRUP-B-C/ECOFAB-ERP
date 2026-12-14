<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\EcoPassport;
use App\Models\EmissionFactor;
use App\Models\GreenBom;
use App\Models\Machine;
use App\Models\Material;
use App\Models\MaterialStock;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WasteListing;
use App\Models\WasteOrder;
use App\Models\WasteRecord;
use App\Models\WorkOrder;
use App\Services\CarbonCalculatorService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EndToEndCircularFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(UserSeeder::class);
    }

    public function test_full_circular_erp_flow_from_procurement_to_eco_passport_and_dashboard(): void
    {
        $admin = User::where('email', 'admin@ecofab.local')->firstOrFail();
        $pembelian = User::where('email', 'pembelian@ecofab.local')->firstOrFail();
        $gudang = User::where('email', 'gudang@ecofab.local')->firstOrFail();
        $produksi = User::where('email', 'produksi@ecofab.local')->firstOrFail();
        $penjualan = User::where('email', 'penjualan@ecofab.local')->firstOrFail();

        // 1. Master data: Gudang, Supplier, Faktor Emisi, Material, Mesin, Produk, Green BoM, Customer
        $warehouse = Warehouse::create([
            'code' => 'GDG-E2E-01',
            'name' => 'Gudang Utama E2E',
            'status' => 'active',
        ]);

        $supplier = Supplier::create([
            'code' => 'SUP-E2E-01',
            'name' => 'Koperasi Rotan Cirebon',
            'city' => 'Cirebon',
            'province' => 'Jawa Barat',
            'country' => 'Indonesia',
            'status' => 'active',
        ]);

        $materialFactor = EmissionFactor::create([
            'name' => 'Rotan Sega E2E',
            'type' => 'material',
            'unit' => 'kg',
            'value_kg_co2e' => 2.1,
        ]);

        $electricFactor = EmissionFactor::create([
            'name' => 'Listrik PLN Jawa-Bali',
            'type' => 'electricity',
            'unit' => 'kWh',
            'value_kg_co2e' => 0.844,
        ]);

        $material = Material::create([
            'sku' => 'MAT-E2E-01',
            'name' => 'Rotan Sega',
            'category' => 'Rotan',
            'unit' => 'kg',
            'min_stock' => 20,
            'unit_cost' => 50000,
            'emission_factor_id' => $materialFactor->id,
        ]);

        $machine = Machine::create([
            'code' => 'MSN-E2E-01',
            'name' => 'Mesin Anyam Presisi',
            'power_kwh' => 2.0,
            'emission_factor_id' => $electricFactor->id,
            'status' => 'active',
        ]);

        $product = Product::create([
            'sku' => 'PROD-E2E-01',
            'name' => 'Kursi Rotan Teras',
            'category' => 'Furnitur',
            'unit' => 'unit',
            'selling_price' => 450000,
        ]);

        $calc = app(CarbonCalculatorService::class)->calculateBomEmissions(
            [['quantity' => 5, 'factor' => 2.1, 'cost' => 50000]],
            [['hours' => 1, 'power_kwh' => 2.0, 'factor' => 0.844, 'cost' => 15000]],
            1.0
        );

        $bom = GreenBom::create([
            'product_id' => $product->id,
            'version' => '1.0',
            'output_qty' => 1.0,
            'total_emission' => $calc['total_emission'],
            'total_cost' => $calc['total_cost'],
        ]);

        $bom->materials()->create([
            'material_name' => $material->name,
            'emission_factor_id' => $materialFactor->id,
            'quantity' => 5.0,
            'unit' => 'kg',
            'unit_cost' => 50000,
            'subtotal_emission' => 10.5,
            'subtotal_cost' => 250000,
        ]);

        $bom->machines()->create([
            'machine_id' => $machine->id,
            'hours' => 1.0,
            'power_kw' => 2.0,
            'rate_per_hour' => 15000,
            'subtotal_emission' => 1.688,
            'subtotal_cost' => 15000,
        ]);

        $customer = Customer::create([
            'code' => 'CUST-E2E-01',
            'name' => 'PT Eco Living Nusantara',
            'address' => 'Jl. Kemang Raya No. 10, Jakarta',
            'phone' => '021-5551234',
            'email' => 'buyer@ecoliving.id',
        ]);

        // 2. Pembelian: PO Draft -> Ajukan -> Admin Approve
        $this->actingAs($pembelian)->post(route('pembelian.po.store'), [
            'po_number' => 'PO-E2E-001',
            'supplier_id' => $supplier->id,
            'order_date' => now()->toDateString(),
            'items' => [
                [
                    'material_id' => $material->id,
                    'qty' => 100,
                    'unit_price' => 50000,
                ],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $po = PurchaseOrder::where('po_number', 'PO-E2E-001')->firstOrFail();

        $this->actingAs($pembelian)->post(route('pembelian.po.submit', $po))->assertRedirect();
        $this->actingAs($admin)->post(route('pembelian.po.approve', $po), [
            'action' => 'approve',
        ])->assertRedirect();
        $this->assertSame(PurchaseOrder::STATUS_APPROVED, $po->fresh()->status);

        // 3. Gudang: Terima Barang (GRN) -> Saldo Stok Bertambah Otomatis
        $this->actingAs($gudang)->post(route('gudang.grn.store'), [
            'grn_number' => 'GRN-E2E-001',
            'purchase_order_id' => $po->id,
            'warehouse_id' => $warehouse->id,
            'received_date' => now()->toDateString(),
            'items' => [
                [
                    'material_id' => $material->id,
                    'qty_received' => 100,
                ],
            ],
        ])->assertRedirect(route('gudang.grn.index'));

        $this->assertSame(
            '100.000',
            (string) MaterialStock::where('material_id', $material->id)->where('warehouse_id', $warehouse->id)->value('qty')
        );

        // 4. Produksi: Buat WO -> Mulai -> Selesai (Otomatis catat emisi & limbah)
        $this->actingAs($produksi)->post(route('produksi.wo.store'), [
            'wo_number' => 'WO-E2E-001',
            'product_name' => $product->name,
            'bom_id' => $bom->id,
            'target_quantity' => 5,
            'start_date' => now()->toDateString(),
            'due_date' => now()->addDays(3)->toDateString(),
        ])->assertRedirect();

        $workOrder = WorkOrder::where('wo_number', 'WO-E2E-001')->firstOrFail();

        $this->actingAs($produksi)->post(route('produksi.wo.start', $workOrder))->assertRedirect();
        $this->assertSame('in_progress', $workOrder->fresh()->status);

        $this->actingAs($produksi)->post(route('produksi.wo.finish', $workOrder), [
            'actual_quantity' => 5,
            'actual_emission' => 60.94,
            'waste_type' => 'Potongan Rotan Sega',
            'waste_weight_kg' => 12.5,
            'waste_condition' => 'Bagus',
        ])->assertRedirect();

        $workOrder->refresh();
        $this->assertSame('completed', $workOrder->status);

        $wasteRecord = WasteRecord::where('work_order_id', $workOrder->id)->firstOrFail();
        $this->assertSame('available', $wasteRecord->status);

        // 5. Bursa Limbah: Listing Internal -> Katalog & Order Publik -> Approval Admin
        $this->actingAs($penjualan)->post(route('bursa.listing.store'), [
            'waste_record_id' => $wasteRecord->id,
            'category' => 'Serat Rotan',
            'price_per_kg' => 7500,
            'available_weight' => 12.5,
            'publication_status' => 'published',
        ])->assertRedirect();

        $listing = WasteListing::where('waste_record_id', $wasteRecord->id)->firstOrFail();

        $this->get(route('public.bursa.index'))
            ->assertOk()
            ->assertSee('Serat Rotan');

        $this->post(route('public.bursa.order.store'), [
            'waste_listing_id' => $listing->id,
            'buyer_name' => 'Pengrajin Plered',
            'buyer_contact' => '081234567890',
            'requested_weight' => 4.5,
        ])->assertRedirect(route('public.bursa.order.success'));

        $wasteOrder = WasteOrder::where('waste_listing_id', $listing->id)->firstOrFail();

        $this->actingAs($admin)->post(route('bursa.order.approve', $wasteOrder), [
            'action' => 'approve',
            'reason' => 'Stok siap diambil di gudang limbah.',
        ])->assertRedirect();

        $this->assertSame('approved', $wasteOrder->fresh()->status);
        $this->assertSame('8.000', (string) $listing->fresh()->available_weight);

        // 6. Penjualan: Sales Order -> Pengiriman & Invoice PDF
        $this->actingAs($penjualan)->post(route('penjualan.so.store'), [
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'status' => 'confirmed',
            'items' => [
                [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'qty' => 2,
                    'unit_price' => 450000,
                ],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $salesOrder = SalesOrder::latest('id')->firstOrFail();

        $this->actingAs($penjualan)->post(route('penjualan.pengiriman.store'), [
            'delivery_number' => 'SJ-E2E-001',
            'sales_order_id' => $salesOrder->id,
            'warehouse_id' => $warehouse->id,
            'delivery_date' => now()->toDateString(),
            'status' => 'delivered',
            'ship_address' => $customer->address,
            'driver' => 'Pak Joko',
            'vehicle_no' => 'E 1234 AB',
        ])->assertRedirect();

        // 7. Eco-Passport: Buat Draft -> Terbitkan -> Pindai Halaman Publik (NFR-11)
        $this->actingAs($produksi)->post(route('passport.store'), [
            'work_order_id' => $workOrder->id,
        ])->assertRedirect(route('passport.index'));

        $passport = EcoPassport::where('work_order_id', $workOrder->id)->firstOrFail();

        $this->actingAs($produksi)->post(route('passport.publish', $passport))->assertRedirect(route('passport.index'));

        $this->get(route('public.passport.show', ['kode' => $passport->unique_code]))
            ->assertOk()
            ->assertSee('Eco-Passport Resmi')
            ->assertSee('Kursi Rotan Teras')
            ->assertSee('WO-E2E-001')
            ->assertSee('Rotan Sega')
            ->assertDontSee('250000')
            ->assertDontSee('450000');

        // 8. Dashboard Ringkasan menampilkan data agregasi akhir
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('60,9 kg CO₂e')
            ->assertSee('8,0 kg')
            ->assertSee('WO-E2E-001');
    }
}
