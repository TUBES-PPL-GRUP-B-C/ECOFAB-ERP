<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DeliveryInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;
    private Warehouse $warehouse;
    private User $salesUser;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:' . base64_encode(random_bytes(32))]);
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->salesUser = User::factory()->create();
        $this->salesUser->assignRole('penjualan');

        $this->customer = Customer::create([
            'code' => 'CUST-001',
            'name' => 'PT Mebel Hijau Nusantara',
            'address' => 'Jl. Kemang Raya No. 48, Jakarta',
            'phone' => '021-7890123',
            'email' => 'order@mebelhijau.co.id',
        ]);

        $this->warehouse = Warehouse::create([
            'code' => 'GDG-01',
            'name' => 'Gudang Produk Jadi Cirebon',
            'capacity' => 1000,
            'status' => 'active',
        ]);
    }

    public function test_guest_and_unauthorized_users_cannot_access_deliveries_or_invoice_pdf(): void
    {
        $so = $this->createSalesOrder('confirmed');
        $delivery = Delivery::create([
            'delivery_number' => 'SJ-AUTH-001',
            'sales_order_id' => $so->id,
            'warehouse_id' => $this->warehouse->id,
            'delivery_date' => '2026-12-04',
            'status' => 'draft',
            'ship_address' => 'Jakarta',
            'created_by' => $this->salesUser->id,
        ]);
        $invoice = Invoice::create([
            'invoice_number' => 'INV-AUTH-001',
            'sales_order_id' => $so->id,
            'delivery_id' => $delivery->id,
            'issue_date' => '2026-12-04',
            'total_amount' => $so->total_amount,
            'payment_status' => 'unpaid',
            'created_by' => $this->salesUser->id,
        ]);

        $this->get('/penjualan/pengiriman')->assertRedirect('/login');
        $this->post('/penjualan/pengiriman', [])->assertRedirect('/login');
        $this->get("/penjualan/pengiriman/{$delivery->id}/pdf")->assertRedirect('/login');
        $this->get("/penjualan/invoice/{$invoice->id}/pdf")->assertRedirect('/login');

        $gudang = User::factory()->create();
        $gudang->assignRole('gudang');
        $this->actingAs($gudang);

        $this->get('/penjualan/pengiriman')->assertForbidden();
        $this->get('/penjualan/pengiriman/create')->assertForbidden();
        $this->post('/penjualan/pengiriman', [])->assertForbidden();
        $this->get("/penjualan/pengiriman/{$delivery->id}")->assertForbidden();
        $this->get("/penjualan/pengiriman/{$delivery->id}/pdf")->assertForbidden();
        $this->get("/penjualan/invoice/{$invoice->id}/pdf")->assertForbidden();

        $viewer = User::factory()->create();
        $viewer->givePermissionTo('penjualan.view');
        $this->actingAs($viewer);

        $this->get('/penjualan/pengiriman')->assertOk()->assertSee('SJ-AUTH-001');
        $this->get("/penjualan/pengiriman/{$delivery->id}")->assertOk();
        $this->get("/penjualan/pengiriman/{$delivery->id}/pdf")->assertOk();
        $this->get("/penjualan/invoice/{$invoice->id}/pdf")->assertOk();
        $this->get('/penjualan/pengiriman/create')->assertForbidden();
        $this->post('/penjualan/pengiriman', [])->assertForbidden();
        $this->get("/penjualan/pengiriman/{$delivery->id}/edit")->assertForbidden();
        $this->put("/penjualan/pengiriman/{$delivery->id}", [])->assertForbidden();
        $this->delete("/penjualan/pengiriman/{$delivery->id}")->assertForbidden();
    }

    public function test_sales_staff_can_create_view_search_filter_update_and_delete_delivery_and_invoice(): void
    {
        $this->actingAs($this->salesUser);

        $so1 = $this->createSalesOrder('confirmed', 'SO-DLV-001');
        $so2 = $this->createSalesOrder('confirmed', 'SO-DLV-002');

        $this->get('/penjualan/pengiriman/create')->assertOk()
            ->assertSee('Buat Pengiriman & Invoice')
            ->assertSee('SO-DLV-001');

        $response = $this->post('/penjualan/pengiriman', [
            'sales_order_id' => $so1->id,
            'warehouse_id' => $this->warehouse->id,
            'delivery_date' => '2026-12-04',
            'status' => 'draft',
            'ship_address' => 'Jl. Kemang Raya No. 48, Jakarta',
            'driver' => 'Agus Supriatna',
            'vehicle_no' => 'E 1234 AB',
            'issue_date' => '2026-12-04',
            'due_date' => '2026-12-18',
        ]);

        $delivery = Delivery::with('invoice')->firstOrFail();
        $invoice = $delivery->invoice;

        $response->assertRedirect("/penjualan/pengiriman/{$delivery->id}");
        $this->assertNotNull($invoice);
        $this->assertMatchesRegularExpression('/^SJ-\d{8}-001$/', $delivery->delivery_number);
        $this->assertMatchesRegularExpression('/^INV-\d{8}-001$/', $invoice->invoice_number);
        $this->assertSame('1800000.00', $invoice->total_amount);
        $this->assertSame('unpaid', $invoice->payment_status);

        $this->get("/penjualan/pengiriman/{$delivery->id}")->assertOk()
            ->assertSee($delivery->delivery_number)
            ->assertSee($invoice->invoice_number)
            ->assertSee('Rp 1.800.000');

        $this->get('/penjualan/pengiriman?cari=' . $invoice->invoice_number . '&status=draft&payment_status=unpaid')
            ->assertOk()
            ->assertSee($delivery->delivery_number);

        $this->get('/penjualan/pengiriman?status=delivered')
            ->assertOk()
            ->assertDontSee($delivery->delivery_number);

        $this->get("/penjualan/pengiriman/{$delivery->id}/edit")->assertOk()
            ->assertSee('Ubah Pengiriman');

        $this->put("/penjualan/pengiriman/{$delivery->id}", [
            'warehouse_id' => $this->warehouse->id,
            'delivery_date' => '2026-12-05',
            'status' => 'shipped',
            'ship_address' => 'Jl. Sudirman Kav. 10, Jakarta',
            'driver' => 'Budi Santoso',
            'vehicle_no' => 'B 9999 ZZ',
            'due_date' => '2026-12-20',
            'payment_status' => 'paid',
            'paid_at' => '2026-12-05',
        ])->assertRedirect("/penjualan/pengiriman/{$delivery->id}");

        $delivery->refresh();
        $invoice->refresh();
        $this->assertSame('shipped', $delivery->status);
        $this->assertSame('Budi Santoso', $delivery->driver);
        $this->assertSame('paid', $invoice->payment_status);
        $this->assertSame('2026-12-05', $invoice->paid_at?->format('Y-m-d'));

        // Buat draft kedua lalu hapus
        $this->post('/penjualan/pengiriman', [
            'sales_order_id' => $so2->id,
            'warehouse_id' => $this->warehouse->id,
            'delivery_date' => '2026-12-04',
            'status' => 'draft',
            'ship_address' => 'Bandung',
        ]);
        $secondDelivery = Delivery::where('sales_order_id', $so2->id)->firstOrFail();

        $this->delete("/penjualan/pengiriman/{$secondDelivery->id}")
            ->assertRedirect('/penjualan/pengiriman');

        $this->assertDatabaseMissing('deliveries', ['id' => $secondDelivery->id]);
        $this->assertDatabaseMissing('invoices', ['sales_order_id' => $so2->id]);
    }

    public function test_only_confirmed_sales_order_without_active_delivery_can_create_delivery(): void
    {
        $this->actingAs($this->salesUser);

        $draftSo = $this->createSalesOrder('draft', 'SO-DRAFT-01');
        $cancelledSo = $this->createSalesOrder('cancelled', 'SO-CANC-01');
        $confirmedSo = $this->createSalesOrder('confirmed', 'SO-CONF-01');

        $this->post('/penjualan/pengiriman', [
            'sales_order_id' => $draftSo->id,
            'delivery_date' => '2026-12-04',
            'status' => 'draft',
            'ship_address' => 'Jakarta',
        ])->assertSessionHasErrors(['sales_order_id']);

        $this->post('/penjualan/pengiriman', [
            'sales_order_id' => $cancelledSo->id,
            'delivery_date' => '2026-12-04',
            'status' => 'draft',
            'ship_address' => 'Jakarta',
        ])->assertSessionHasErrors(['sales_order_id']);

        $this->post('/penjualan/pengiriman', [
            'sales_order_id' => $confirmedSo->id,
            'delivery_date' => '2026-12-04',
            'status' => 'draft',
            'ship_address' => 'Jakarta',
        ])->assertRedirect();

        $firstDelivery = Delivery::where('sales_order_id', $confirmedSo->id)->firstOrFail();

        // Duplikat pengiriman untuk SO yang sama ditolak selagi masih aktif
        $this->post('/penjualan/pengiriman', [
            'sales_order_id' => $confirmedSo->id,
            'delivery_date' => '2026-12-04',
            'status' => 'draft',
            'ship_address' => 'Jakarta',
        ])->assertSessionHasErrors(['sales_order_id']);

        // Setelah pengiriman pertama dibatalkan, pengiriman baru bisa dibuat dan mengaktifkan ulang invoice
        $this->put("/penjualan/pengiriman/{$firstDelivery->id}", [
            'delivery_date' => '2026-12-04',
            'status' => 'cancelled',
            'ship_address' => 'Jakarta',
        ])->assertRedirect();

        $this->assertSame('cancelled', $firstDelivery->invoice()->firstOrFail()->payment_status);

        $this->post('/penjualan/pengiriman', [
            'sales_order_id' => $confirmedSo->id,
            'delivery_date' => '2026-12-05',
            'status' => 'draft',
            'ship_address' => 'Jakarta Baru',
        ])->assertRedirect();

        $this->assertSame(2, Delivery::where('sales_order_id', $confirmedSo->id)->count());
        $this->assertSame(1, Invoice::where('sales_order_id', $confirmedSo->id)->count());
        $this->assertSame('unpaid', Invoice::where('sales_order_id', $confirmedSo->id)->value('payment_status'));
    }

    public function test_delivery_validation_rejects_invalid_payloads(): void
    {
        $this->actingAs($this->salesUser);
        $so = $this->createSalesOrder('confirmed', 'SO-VAL-01');

        $this->from('/penjualan/pengiriman/create')
            ->post('/penjualan/pengiriman', [
                'sales_order_id' => 99999,
                'delivery_date' => 'bukan-tanggal',
                'status' => 'cancelled',
                'ship_address' => '',
                'issue_date' => '2026-12-10',
                'due_date' => '2026-12-05',
            ])
            ->assertRedirect('/penjualan/pengiriman/create')
            ->assertSessionHasErrors(['sales_order_id', 'delivery_date', 'status', 'ship_address', 'due_date']);

        $this->assertDatabaseCount('deliveries', 0);

        $this->post('/penjualan/pengiriman', [
            'sales_order_id' => $so->id,
            'delivery_date' => '2026-12-04',
            'status' => 'shipped',
            'ship_address' => 'Jakarta',
        ])->assertRedirect();

        $delivery = Delivery::firstOrFail();

        $this->from("/penjualan/pengiriman/{$delivery->id}/edit")
            ->put("/penjualan/pengiriman/{$delivery->id}", [
                'delivery_date' => '2026-12-04',
                'status' => 'draft',
                'ship_address' => 'Jakarta',
            ])
            ->assertRedirect("/penjualan/pengiriman/{$delivery->id}/edit")
            ->assertSessionHasErrors(['status']);

        $this->assertSame('shipped', $delivery->fresh()->status);
    }

    public function test_shipped_delivery_deducts_product_stock_once_and_blocks_negative_stock(): void
    {
        $this->actingAs($this->salesUser);

        $product = Product::create([
            'sku' => 'PRD-KRT-01',
            'name' => 'Kursi Rotan Teras',
            'unit' => 'pcs',
            'selling_price' => 450000,
        ]);

        Schema::create('product_stocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->decimal('qty', 15, 3)->default(0);
        });

        DB::table('product_stocks')->insert([
            'product_id' => $product->id,
            'warehouse_id' => $this->warehouse->id,
            'qty' => 5.000,
        ]);

        $so = $this->createSalesOrder('confirmed', 'SO-STK-01', $product->id, 'Kursi Rotan Teras', 4, 450000);

        // Kurangi stok menjadi 3 agar gagal saat pengiriman coba potong 4
        DB::table('product_stocks')->where('product_id', $product->id)->update(['qty' => 3.000]);

        $this->from('/penjualan/pengiriman/create')
            ->post('/penjualan/pengiriman', [
                'sales_order_id' => $so->id,
                'warehouse_id' => $this->warehouse->id,
                'delivery_date' => '2026-12-04',
                'status' => 'shipped',
                'ship_address' => 'Jakarta',
            ])
            ->assertRedirect('/penjualan/pengiriman/create')
            ->assertSessionHasErrors(['status']);

        $this->assertDatabaseCount('deliveries', 0);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertSame(3.0, (float) DB::table('product_stocks')->where('product_id', $product->id)->sum('qty'));

        // Pulihkan stok menjadi 5 lalu kirim
        DB::table('product_stocks')->where('product_id', $product->id)->update(['qty' => 5.000]);

        $this->post('/penjualan/pengiriman', [
            'sales_order_id' => $so->id,
            'warehouse_id' => $this->warehouse->id,
            'delivery_date' => '2026-12-04',
            'status' => 'shipped',
            'ship_address' => 'Jakarta',
        ])->assertRedirect();

        $delivery = Delivery::firstOrFail();
        $this->assertNotNull($delivery->stock_deducted_at);
        $this->assertSame(1.0, (float) DB::table('product_stocks')->where('product_id', $product->id)->sum('qty'));
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'from_warehouse_id' => $this->warehouse->id,
            'type' => 'out',
            'qty' => 4.0,
            'reference_type' => 'DO',
            'reference_id' => $delivery->id,
        ]);

        // Update dari shipped ke delivered tidak boleh memotong stok dua kali
        $this->put("/penjualan/pengiriman/{$delivery->id}", [
            'warehouse_id' => $this->warehouse->id,
            'delivery_date' => '2026-12-04',
            'status' => 'delivered',
            'ship_address' => 'Jakarta',
        ])->assertRedirect("/penjualan/pengiriman/{$delivery->id}");

        $this->assertSame(1.0, (float) DB::table('product_stocks')->where('product_id', $product->id)->sum('qty'));
        $this->assertSame(1, StockMovement::where('reference_type', 'DO')->where('reference_id', $delivery->id)->count());

        // Sudah delivered tidak boleh diubah lagi
        $this->get("/penjualan/pengiriman/{$delivery->id}/edit")
            ->assertRedirect("/penjualan/pengiriman/{$delivery->id}")
            ->assertSessionHas('error');

        $this->put("/penjualan/pengiriman/{$delivery->id}", [
            'delivery_date' => '2026-12-04',
            'status' => 'cancelled',
            'ship_address' => 'Jakarta',
        ])->assertRedirect("/penjualan/pengiriman/{$delivery->id}")->assertSessionHas('error');
    }

    public function test_cancelling_shipped_delivery_restores_product_stock_and_cancels_unpaid_invoice(): void
    {
        $this->actingAs($this->salesUser);

        $product = Product::create([
            'sku' => 'PRD-MJ-01',
            'name' => 'Meja Jati Sirkular',
            'unit' => 'pcs',
            'selling_price' => 1000000,
        ]);

        Schema::create('product_stocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->decimal('qty', 15, 3)->default(0);
        });

        DB::table('product_stocks')->insert([
            'product_id' => $product->id,
            'warehouse_id' => $this->warehouse->id,
            'qty' => 5.000,
        ]);

        $so = $this->createSalesOrder('confirmed', 'SO-RST-01', $product->id, 'Meja Jati Sirkular', 4, 1000000);

        $this->post('/penjualan/pengiriman', [
            'sales_order_id' => $so->id,
            'warehouse_id' => $this->warehouse->id,
            'delivery_date' => '2026-12-04',
            'status' => 'shipped',
            'ship_address' => 'Jakarta',
        ])->assertRedirect();

        $delivery = Delivery::firstOrFail();
        $this->assertSame(1.0, (float) DB::table('product_stocks')->where('product_id', $product->id)->sum('qty'));

        $this->put("/penjualan/pengiriman/{$delivery->id}", [
            'delivery_date' => '2026-12-04',
            'status' => 'cancelled',
            'ship_address' => 'Jakarta',
        ])->assertRedirect("/penjualan/pengiriman/{$delivery->id}");

        $delivery->refresh();
        $this->assertSame('cancelled', $delivery->status);
        $this->assertNull($delivery->stock_deducted_at);
        $this->assertSame(5.0, (float) DB::table('product_stocks')->where('product_id', $product->id)->sum('qty'));
        $this->assertSame('cancelled', $delivery->invoice()->firstOrFail()->payment_status);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'to_warehouse_id' => $this->warehouse->id,
            'type' => 'in',
            'qty' => 4.0,
            'reference_type' => 'DO_CANCEL',
            'reference_id' => $delivery->id,
        ]);
    }

    public function test_shipped_delivered_or_paid_invoice_delivery_cannot_be_deleted(): void
    {
        $this->actingAs($this->salesUser);

        $so1 = $this->createSalesOrder('confirmed', 'SO-DEL-01');
        $shipped = Delivery::create([
            'delivery_number' => 'SJ-DEL-01',
            'sales_order_id' => $so1->id,
            'delivery_date' => '2026-12-04',
            'status' => 'shipped',
            'ship_address' => 'Jakarta',
            'created_by' => $this->salesUser->id,
        ]);
        $this->delete("/penjualan/pengiriman/{$shipped->id}")
            ->assertRedirect('/penjualan/pengiriman')
            ->assertSessionHas('error');
        $this->assertDatabaseHas('deliveries', ['id' => $shipped->id]);

        $so2 = $this->createSalesOrder('confirmed', 'SO-DEL-02');
        $delivered = Delivery::create([
            'delivery_number' => 'SJ-DEL-02',
            'sales_order_id' => $so2->id,
            'delivery_date' => '2026-12-04',
            'status' => 'delivered',
            'ship_address' => 'Jakarta',
            'created_by' => $this->salesUser->id,
        ]);
        $this->delete("/penjualan/pengiriman/{$delivered->id}")
            ->assertRedirect('/penjualan/pengiriman')
            ->assertSessionHas('error');
        $this->assertDatabaseHas('deliveries', ['id' => $delivered->id]);

        $so3 = $this->createSalesOrder('confirmed', 'SO-DEL-03');
        $paidDraft = Delivery::create([
            'delivery_number' => 'SJ-DEL-03',
            'sales_order_id' => $so3->id,
            'delivery_date' => '2026-12-04',
            'status' => 'draft',
            'ship_address' => 'Jakarta',
            'created_by' => $this->salesUser->id,
        ]);
        Invoice::create([
            'invoice_number' => 'INV-DEL-03',
            'sales_order_id' => $so3->id,
            'delivery_id' => $paidDraft->id,
            'issue_date' => '2026-12-04',
            'total_amount' => $so3->total_amount,
            'payment_status' => 'paid',
            'paid_at' => '2026-12-04',
            'created_by' => $this->salesUser->id,
        ]);
        $this->delete("/penjualan/pengiriman/{$paidDraft->id}")
            ->assertRedirect('/penjualan/pengiriman')
            ->assertSessionHas('error');
        $this->assertDatabaseHas('deliveries', ['id' => $paidDraft->id]);
    }

    public function test_invoice_pdf_and_delivery_note_pdf_return_valid_pdf_and_handle_404(): void
    {
        $this->actingAs($this->salesUser);

        $so = $this->createSalesOrder('confirmed', 'SO-PDF-01');
        $this->post('/penjualan/pengiriman', [
            'sales_order_id' => $so->id,
            'warehouse_id' => $this->warehouse->id,
            'delivery_date' => '2026-12-04',
            'status' => 'draft',
            'ship_address' => 'Jl. Kemang Raya No. 48, Jakarta',
            'driver' => 'Agus Supriatna',
            'vehicle_no' => 'E 1234 AB',
        ])->assertRedirect();

        $delivery = Delivery::with('invoice')->firstOrFail();
        $invoice = $delivery->invoice;

        $invoicePdfResponse = $this->get("/penjualan/invoice/{$invoice->id}/pdf");
        $invoicePdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $invoicePdfResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $invoicePdfResponse->getContent());

        $deliveryPdfResponse = $this->get("/penjualan/pengiriman/{$delivery->id}/pdf");
        $deliveryPdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $deliveryPdfResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $deliveryPdfResponse->getContent());

        $html = view('penjualan.invoice_pdf', [
            'invoice' => $invoice->fresh(['salesOrder.customer', 'salesOrder.items', 'delivery']),
            'title' => 'Faktur Penjualan ' . $invoice->invoice_number,
        ])->render();

        $this->assertStringContainsString('PT Mebel Hijau Nusantara', $html);
        $this->assertStringContainsString($invoice->invoice_number, $html);
        $this->assertStringContainsString($so->so_number, $html);
        $this->assertStringContainsString($delivery->delivery_number, $html);
        $this->assertStringContainsString('Kursi Rotan', $html);
        $this->assertStringContainsString('Rp 1.800.000', $html);
        $this->assertStringNotContainsString('PPN', $html);
        $this->assertStringNotContainsString('Pajak', $html);
        $this->assertStringNotContainsString('Diskon', $html);
        $this->assertStringNotContainsString('Ongkir', $html);

        $this->get('/penjualan/invoice/99999/pdf')->assertNotFound();
        $this->get('/penjualan/pengiriman/99999')->assertNotFound();
        $this->get('/penjualan/pengiriman/99999/pdf')->assertNotFound();
    }

    private function createSalesOrder(
        string $status = 'confirmed',
        ?string $soNumber = null,
        ?int $productId = null,
        string $productName = 'Kursi Rotan',
        float $qty = 2,
        float $unitPrice = 900000
    ): SalesOrder {
        $subtotal = round($qty * $unitPrice, 2);

        $so = SalesOrder::create([
            'so_number' => $soNumber ?? ('SO-' . now()->format('Ymd') . '-' . str_pad((string) (SalesOrder::count() + 1), 3, '0', STR_PAD_LEFT)),
            'customer_id' => $this->customer->id,
            'order_date' => '2026-12-04',
            'status' => $status,
            'total_amount' => $subtotal,
            'notes' => 'SO untuk pengujian pengiriman',
            'created_by' => $this->salesUser->id,
        ]);

        $so->items()->create([
            'product_id' => $productId,
            'product_name' => $productName,
            'qty' => $qty,
            'unit_price' => $unitPrice,
            'subtotal' => $subtotal,
        ]);

        return $so;
    }
}
