<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Invoice;
use App\Models\SalesOrder;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesEndToEndFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:' . base64_encode(random_bytes(32))]);
        $this->withoutVite();
        $this->seed([
            RolePermissionSeeder::class,
            UserSeeder::class,
        ]);
    }

    public function test_complete_sales_lifecycle_from_customer_to_so_delivery_paid_invoice_and_pdfs(): void
    {
        $salesUser = User::where('email', 'penjualan@ecofab.local')->firstOrFail();
        $this->actingAs($salesUser);

        $this->post(route('penjualan.customer.store'), [
            'code' => 'CUST-E2E-01',
            'name' => 'PT E2E Sirkular',
            'address' => 'Jl. Sirkular No. 99, Cirebon',
            'phone' => '081234567890',
            'email' => 'e2e@sirkular.id',
        ])->assertRedirect(route('penjualan.customer.index'));

        $customer = Customer::where('code', 'CUST-E2E-01')->firstOrFail();

        $this->post(route('penjualan.so.store'), [
            'customer_id' => $customer->id,
            'order_date' => '2026-12-21',
            'status' => 'draft',
            'notes' => 'Pesanan uji integrasi akhir',
            'items' => [
                ['product_id' => null, 'product_name' => 'Kursi Rotan Sirkular', 'qty' => 2, 'unit_price' => 850000],
                ['product_id' => null, 'product_name' => 'Rak Bambu Laminasi', 'qty' => 3, 'unit_price' => 650000],
            ],
        ])->assertSessionHasNoErrors();

        $salesOrder = SalesOrder::where('customer_id', $customer->id)->firstOrFail();
        $this->assertSame('draft', $salesOrder->status);
        $this->assertEquals(3650000.0, (float) $salesOrder->total_amount);

        $this->patch(route('penjualan.so.confirm', $salesOrder))
            ->assertRedirect(route('penjualan.so.show', $salesOrder));
        $this->assertSame('confirmed', $salesOrder->fresh()?->status);

        $this->post(route('penjualan.pengiriman.store'), [
            'sales_order_id' => $salesOrder->id,
            'warehouse_id' => null,
            'delivery_date' => '2026-12-22',
            'status' => 'draft',
            'ship_address' => 'Jl. Sirkular No. 99, Cirebon',
            'driver' => 'Rudi Hartono',
            'vehicle_no' => 'E 1234 AB',
            'issue_date' => '2026-12-22',
            'due_date' => '2027-01-05',
        ])->assertSessionHasNoErrors();

        $delivery = Delivery::where('sales_order_id', $salesOrder->id)->firstOrFail();
        $invoice = Invoice::where('sales_order_id', $salesOrder->id)->firstOrFail();

        $this->patch(route('penjualan.pengiriman.ship', $delivery))
            ->assertRedirect(route('penjualan.pengiriman.show', $delivery));
        $this->assertSame('shipped', $delivery->fresh()?->status);

        $this->patch(route('penjualan.pengiriman.deliver', $delivery))
            ->assertRedirect(route('penjualan.pengiriman.show', $delivery));
        $this->assertSame('delivered', $delivery->fresh()?->status);

        $this->patch(route('penjualan.invoice.pay', $invoice), ['paid_at' => '2026-12-23'])
            ->assertRedirect(route('penjualan.pengiriman.show', $delivery));

        $invoice->refresh();
        $delivery->refresh();
        $this->assertSame('paid', $invoice->payment_status);
        $this->assertSame('2026-12-23', $invoice->paid_at?->toDateString());

        $deliveryPdf = $this->get(route('penjualan.pengiriman.pdf', $delivery));
        $deliveryPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $deliveryPdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $deliveryPdf->getContent());

        $invoicePdf = $this->get(route('penjualan.invoice.pdf', $invoice));
        $invoicePdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $invoicePdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $invoicePdf->getContent());

        $invoice->load(['salesOrder.customer', 'salesOrder.items', 'delivery']);
        $invoiceHtml = view('penjualan.invoice_pdf', [
            'invoice' => $invoice,
            'title' => 'Faktur Penjualan ' . $invoice->invoice_number,
        ])->render();
        $this->assertStringContainsString('Tanggal Bayar', $invoiceHtml);
        $this->assertStringContainsString(format_tanggal($invoice->paid_at), $invoiceHtml);
        $this->assertStringContainsString('Lunas', $invoiceHtml);
        $this->assertStringContainsString($invoice->invoice_number, $invoiceHtml);
        $this->assertStringContainsString($delivery->delivery_number, $invoiceHtml);

        $delivery->load(['salesOrder.customer', 'salesOrder.items', 'warehouse', 'invoice']);
        $deliveryHtml = view('penjualan.surat_jalan_pdf', [
            'delivery' => $delivery,
            'title' => 'Surat Jalan ' . $delivery->delivery_number,
        ])->render();
        $this->assertStringContainsString($delivery->delivery_number, $deliveryHtml);
        $this->assertStringContainsString($invoice->invoice_number, $deliveryHtml);
        $this->assertStringContainsString('2 jenis produk', $deliveryHtml);
        $this->assertStringContainsString(format_angka(5, 3), $deliveryHtml);

        $this->get(route('penjualan.index'))
            ->assertOk()
            ->assertSee('3.650.000');

        $this->get(route('penjualan.customer.show', $customer))
            ->assertOk()
            ->assertSee('3.650.000');
    }

    public function test_all_penjualan_csv_exports_include_completed_transaction(): void
    {
        $salesUser = User::where('email', 'penjualan@ecofab.local')->firstOrFail();
        $this->actingAs($salesUser);

        $customer = Customer::factory()->create(['code' => 'CUST-EXP-01', 'name' => 'PT Ekspor Sirkular']);
        $salesOrder = SalesOrder::factory()->confirmed()->create([
            'customer_id' => $customer->id,
            'so_number' => 'SO-20261221-777',
            'total_amount' => 4500000,
        ]);
        $delivery = Delivery::factory()->delivered()->create([
            'sales_order_id' => $salesOrder->id,
            'delivery_number' => 'SJ-20261222-777',
        ]);
        $invoice = Invoice::factory()->paid()->create([
            'sales_order_id' => $salesOrder->id,
            'delivery_id' => $delivery->id,
            'invoice_number' => 'INV-20261222-777',
            'paid_at' => '2026-12-23',
            'total_amount' => 4500000,
        ]);

        $customerCsv = $this->get(route('penjualan.customer.export'));
        $customerCsv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $customerCsv->headers->get('content-type'));
        $this->assertStringContainsString($customer->code, $customerCsv->streamedContent());

        $soCsv = $this->get(route('penjualan.so.export'));
        $soCsv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $soCsv->headers->get('content-type'));
        $this->assertStringContainsString($salesOrder->so_number, $soCsv->streamedContent());

        $deliveryCsv = $this->get(route('penjualan.pengiriman.export'));
        $deliveryCsv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $deliveryCsv->headers->get('content-type'));
        $deliveryBody = $deliveryCsv->streamedContent();
        $this->assertStringContainsString($delivery->delivery_number, $deliveryBody);
        $this->assertStringContainsString($invoice->invoice_number, $deliveryBody);
        $this->assertStringContainsString('2026-12-23', $deliveryBody);
    }
}
