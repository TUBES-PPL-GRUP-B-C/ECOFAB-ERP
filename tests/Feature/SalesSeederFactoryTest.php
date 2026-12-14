<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Invoice;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use Database\Seeders\CustomerSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DeliveryInvoiceSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SalesOrderSeeder;
use Database\Seeders\UserSeeder;
use Database\Seeders\WarehouseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesSeederFactoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_penjualan_factories_and_states_create_valid_records(): void
    {
        $customer = Customer::factory()->create();
        $this->assertDatabaseHas('customers', ['id' => $customer->id]);

        $draftSo = SalesOrder::factory()->create(['customer_id' => $customer->id]);
        $confirmedSo = SalesOrder::factory()->confirmed()->create(['customer_id' => $customer->id]);
        $cancelledSo = SalesOrder::factory()->cancelled()->create(['customer_id' => $customer->id]);

        $this->assertSame('draft', $draftSo->status);
        $this->assertSame('confirmed', $confirmedSo->status);
        $this->assertSame('cancelled', $cancelledSo->status);

        $item = SalesOrderItem::factory()->create(['sales_order_id' => $confirmedSo->id]);
        $this->assertEquals(
            round((float) $item->qty * (float) $item->unit_price, 2),
            (float) $item->subtotal
        );

        $draftDelivery = Delivery::factory()->create(['sales_order_id' => $confirmedSo->id]);
        $shippedDelivery = Delivery::factory()->shipped()->create();
        $deliveredDelivery = Delivery::factory()->delivered()->create();
        $cancelledDelivery = Delivery::factory()->cancelled()->create();

        $this->assertSame('draft', $draftDelivery->status);
        $this->assertSame('shipped', $shippedDelivery->status);
        $this->assertSame('delivered', $deliveredDelivery->status);
        $this->assertSame('cancelled', $cancelledDelivery->status);

        $unpaidInvoice = Invoice::factory()->create(['sales_order_id' => $confirmedSo->id]);
        $paidInvoice = Invoice::factory()->paid()->create();
        $cancelledInvoice = Invoice::factory()->cancelled()->create();

        $this->assertSame('unpaid', $unpaidInvoice->payment_status);
        $this->assertNull($unpaidInvoice->paid_at);
        $this->assertSame('paid', $paidInvoice->payment_status);
        $this->assertNotNull($paidInvoice->paid_at);
        $this->assertSame('cancelled', $cancelledInvoice->payment_status);
        $this->assertNull($cancelledInvoice->paid_at);
    }

    public function test_sales_seeders_create_consistent_totals_and_are_idempotent(): void
    {
        $seeders = [
            RolePermissionSeeder::class,
            UserSeeder::class,
            WarehouseSeeder::class,
            CustomerSeeder::class,
            ProductSeeder::class,
            SalesOrderSeeder::class,
            DeliveryInvoiceSeeder::class,
        ];

        $this->seed($seeders);
        $this->seed([
            SalesOrderSeeder::class,
            DeliveryInvoiceSeeder::class,
        ]);

        $this->assertSame(4, SalesOrder::count());
        $this->assertSame(8, SalesOrderItem::count());
        $this->assertSame(2, Delivery::count());
        $this->assertSame(2, Invoice::count());

        $orders = SalesOrder::with(['items', 'deliveries', 'invoice'])->get()->keyBy('so_number');

        foreach ($orders as $order) {
            $expectedTotal = round((float) $order->items->sum('subtotal'), 2);
            $this->assertEquals($expectedTotal, (float) $order->total_amount);
            $this->assertCount(2, $order->items);
        }

        $this->assertSame('delivered', $orders['SO-20261201-001']->deliveries->first()?->status);
        $this->assertSame('paid', $orders['SO-20261201-001']->invoice?->payment_status);
        $this->assertEquals((float) $orders['SO-20261201-001']->total_amount, (float) $orders['SO-20261201-001']->invoice?->total_amount);

        $this->assertSame('shipped', $orders['SO-20261203-002']->deliveries->first()?->status);
        $this->assertSame('unpaid', $orders['SO-20261203-002']->invoice?->payment_status);
        $this->assertEquals((float) $orders['SO-20261203-002']->total_amount, (float) $orders['SO-20261203-002']->invoice?->total_amount);

        $this->assertSame('confirmed', $orders['SO-20261205-003']->status);
        $this->assertCount(0, $orders['SO-20261205-003']->deliveries);
        $this->assertNull($orders['SO-20261205-003']->invoice);

        $this->assertSame('draft', $orders['SO-20261206-004']->status);
    }

    public function test_database_seeder_runs_penjualan_seeders(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, Customer::count());
        $this->assertSame(4, SalesOrder::count());
        $this->assertSame(8, SalesOrderItem::count());
        $this->assertSame(2, Delivery::count());
        $this->assertSame(2, Invoice::count());
    }
}
