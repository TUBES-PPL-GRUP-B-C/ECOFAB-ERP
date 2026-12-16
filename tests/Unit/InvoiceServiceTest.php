<?php

namespace Tests\Unit;

use App\Models\Delivery;
use App\Models\Invoice;
use App\Models\SalesOrder;
use App\Services\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceServiceTest extends TestCase
{
    use RefreshDatabase;

    private InvoiceService $invoiceService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->invoiceService = new InvoiceService();
    }

    public function test_create_invoice_is_idempotent_and_links_delivery(): void
    {
        $salesOrder = SalesOrder::factory()->confirmed()->create([
            'total_amount' => 4500000,
        ]);

        $delivery = Delivery::factory()->shipped()->create([
            'sales_order_id' => $salesOrder->id,
        ]);

        $first = $this->invoiceService->createInvoice($salesOrder, null, '2026-12-08', '2026-12-22');
        $second = $this->invoiceService->createInvoice($salesOrder, $delivery, '2026-12-09', '2026-12-23');

        $this->assertSame(1, Invoice::count());
        $this->assertSame($first->id, $second->id);
        $this->assertSame($delivery->id, $second->delivery_id);
        $this->assertSame('unpaid', $second->payment_status);
        $this->assertEquals(4500000.0, (float) $second->total_amount);
    }

    public function test_create_invoice_reactivates_cancelled_invoice(): void
    {
        $salesOrder = SalesOrder::factory()->confirmed()->create([
            'total_amount' => 2750000,
        ]);

        $delivery = Delivery::factory()->delivered()->create([
            'sales_order_id' => $salesOrder->id,
        ]);

        $invoice = Invoice::factory()->cancelled()->create([
            'sales_order_id' => $salesOrder->id,
            'delivery_id' => null,
            'total_amount' => 1000000,
        ]);

        $reactivated = $this->invoiceService->createInvoice($salesOrder, $delivery, '2026-12-10', '2026-12-24');

        $this->assertSame(1, Invoice::count());
        $this->assertSame($invoice->id, $reactivated->id);
        $this->assertSame($delivery->id, $reactivated->delivery_id);
        $this->assertSame('unpaid', $reactivated->payment_status);
        $this->assertNull($reactivated->paid_at);
        $this->assertEquals(2750000.0, (float) $reactivated->total_amount);
    }

    public function test_update_payment_status_sets_and_clears_paid_at(): void
    {
        $invoice = Invoice::factory()->create([
            'payment_status' => 'unpaid',
            'paid_at' => null,
        ]);

        $paid = $this->invoiceService->updatePaymentStatus($invoice, 'paid', '2026-12-10');
        $this->assertSame('paid', $paid->payment_status);
        $this->assertSame('2026-12-10', $paid->paid_at?->toDateString());

        $unpaid = $this->invoiceService->updatePaymentStatus($paid, 'unpaid');
        $this->assertSame('unpaid', $unpaid->payment_status);
        $this->assertNull($unpaid->paid_at);

        $cancelled = $this->invoiceService->updatePaymentStatus($unpaid, 'cancelled');
        $this->assertSame('cancelled', $cancelled->payment_status);
        $this->assertNull($cancelled->paid_at);
    }
}
