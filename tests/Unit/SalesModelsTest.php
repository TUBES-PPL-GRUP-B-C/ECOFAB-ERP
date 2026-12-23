<?php

namespace Tests\Unit;

use App\Models\Delivery;
use App\Models\Invoice;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_document_numbers_increment_sequentially_per_model(): void
    {
        $today = now()->format('Ymd');

        $this->assertSame("SO-{$today}-001", SalesOrder::generateNumber());
        $so = SalesOrder::factory()->confirmed()->create(['so_number' => "SO-{$today}-001"]);
        $this->assertSame("SO-{$today}-002", SalesOrder::generateNumber());

        $this->assertSame("SJ-{$today}-001", Delivery::generateNumber());
        $delivery = Delivery::factory()->create([
            'sales_order_id' => $so->id,
            'delivery_number' => "SJ-{$today}-001",
        ]);
        $this->assertSame("SJ-{$today}-002", Delivery::generateNumber());

        $this->assertSame("INV-{$today}-001", Invoice::generateNumber());
        Invoice::factory()->create([
            'sales_order_id' => $so->id,
            'delivery_id' => $delivery->id,
            'invoice_number' => "INV-{$today}-001",
        ]);
        $this->assertSame("INV-{$today}-002", Invoice::generateNumber());
    }

    public function test_status_labels_badges_and_creator_relationship_work_across_sales_models(): void
    {
        $user = User::factory()->create();

        $salesOrder = SalesOrder::factory()->confirmed()->create(['created_by' => $user->id]);
        $this->assertSame('Dikonfirmasi', $salesOrder->status_label);
        $this->assertSame('disetujui', $salesOrder->status_badge);
        $this->assertSame($user->id, $salesOrder->creator?->id);

        $delivery = Delivery::factory()->shipped()->create([
            'sales_order_id' => $salesOrder->id,
            'created_by' => $user->id,
        ]);
        $this->assertSame('Dikirim', $delivery->status_label);
        $this->assertSame('proses', $delivery->status_badge);
        $this->assertSame($user->id, $delivery->creator?->id);

        $invoice = Invoice::factory()->paid()->create([
            'sales_order_id' => $salesOrder->id,
            'delivery_id' => $delivery->id,
            'created_by' => $user->id,
        ]);
        $this->assertSame('Lunas', $invoice->payment_status_label);
        $this->assertSame('selesai', $invoice->payment_status_badge);
        $this->assertSame($user->id, $invoice->creator?->id);
    }

    public function test_editable_deletable_and_stock_deduction_helpers_enforce_state_rules(): void
    {
        $draftSo = SalesOrder::factory()->create(['status' => 'draft']);
        $this->assertTrue($draftSo->isEditable());
        $this->assertTrue($draftSo->isDeletable());

        $confirmedSo = SalesOrder::factory()->confirmed()->create();
        $this->assertTrue($confirmedSo->isEditable());
        $this->assertFalse($confirmedSo->isDeletable());

        $cancelledSo = SalesOrder::factory()->cancelled()->create();
        $this->assertFalse($cancelledSo->isEditable());
        $this->assertTrue($cancelledSo->isDeletable());

        $draftDelivery = Delivery::factory()->create([
            'sales_order_id' => $confirmedSo->id,
            'status' => 'draft',
            'stock_deducted_at' => null,
        ]);
        $this->assertTrue($draftDelivery->isEditable());
        $this->assertTrue($draftDelivery->isDeletable());
        $this->assertFalse($draftDelivery->requiresStockDeduction());
        $this->assertFalse($confirmedSo->fresh()->isEditable());

        $shippedDelivery = Delivery::factory()->shipped()->create([
            'stock_deducted_at' => now(),
        ]);
        $this->assertTrue($shippedDelivery->isEditable());
        $this->assertFalse($shippedDelivery->isDeletable());
        $this->assertTrue($shippedDelivery->requiresStockDeduction());

        $deliveredDelivery = Delivery::factory()->delivered()->create();
        $this->assertFalse($deliveredDelivery->isEditable());
        $this->assertFalse($deliveredDelivery->isDeletable());
        $this->assertTrue($deliveredDelivery->requiresStockDeduction());
    }

    public function test_sales_order_item_calculate_subtotal_rounds_accurately(): void
    {
        $this->assertSame(2125000.0, SalesOrderItem::calculateSubtotal(2.5, 850000));
        $this->assertSame(333.3, SalesOrderItem::calculateSubtotal(1.1114, 300.0));
        $this->assertSame(100.56, SalesOrderItem::calculateSubtotal(1.0, 100.556));

        $item = SalesOrderItem::factory()->make([
            'product_name' => 'Kursi Rotan Sirkular',
            'qty' => 2.5,
        ]);
        $this->assertStringContainsString('Kursi Rotan Sirkular', $item->formattedLabel());
    }
}
