<?php

namespace Tests\Feature;

use App\Models\Delivery;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SalesQuickActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:' . base64_encode(random_bytes(32))]);
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('product_stocks');
        parent::tearDown();
    }

    private function salesUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('penjualan');

        return $user;
    }

    public function test_sales_order_confirm_and_cancel_quick_actions_enforce_rules_and_rbac(): void
    {
        $draftSo = SalesOrder::factory()->create(['status' => 'draft']);

        $this->patch(route('penjualan.so.confirm', $draftSo))->assertRedirect('/login');
        $this->patch(route('penjualan.so.cancel', $draftSo))->assertRedirect('/login');

        $hrUser = User::factory()->create();
        $hrUser->assignRole('hr');
        $this->actingAs($hrUser)
            ->patch(route('penjualan.so.confirm', $draftSo))
            ->assertForbidden();
        $this->actingAs($hrUser)
            ->patch(route('penjualan.so.cancel', $draftSo))
            ->assertForbidden();

        $viewer = User::factory()->create();
        $viewer->givePermissionTo('penjualan.view');
        $this->actingAs($viewer)
            ->patch(route('penjualan.so.confirm', $draftSo))
            ->assertForbidden();
        $this->actingAs($viewer)
            ->patch(route('penjualan.so.cancel', $draftSo))
            ->assertForbidden();

        $this->actingAs($this->salesUser());

        $this->get(route('penjualan.so.show', $draftSo))
            ->assertOk()
            ->assertSee('Konfirmasi SO')
            ->assertSee('Batalkan SO');

        $this->patch(route('penjualan.so.confirm', $draftSo))
            ->assertRedirect(route('penjualan.so.show', $draftSo))
            ->assertSessionHas('success');
        $this->assertSame('confirmed', $draftSo->fresh()?->status);

        $this->patch(route('penjualan.so.confirm', $draftSo))
            ->assertRedirect(route('penjualan.so.show', $draftSo))
            ->assertSessionHas('error');

        $this->patch(route('penjualan.so.cancel', $draftSo))
            ->assertRedirect(route('penjualan.so.show', $draftSo))
            ->assertSessionHas('success');
        $this->assertSame('cancelled', $draftSo->fresh()?->status);

        $this->patch(route('penjualan.so.cancel', $draftSo))
            ->assertRedirect(route('penjualan.so.show', $draftSo))
            ->assertSessionHas('error');

        $soWithDelivery = SalesOrder::factory()->confirmed()->create();
        Delivery::factory()->create(['sales_order_id' => $soWithDelivery->id]);

        $this->patch(route('penjualan.so.cancel', $soWithDelivery))
            ->assertRedirect(route('penjualan.so.show', $soWithDelivery))
            ->assertSessionHas('error');
        $this->assertSame('confirmed', $soWithDelivery->fresh()?->status);
    }

    public function test_sales_order_confirm_enforces_product_stock_availability_when_integrated(): void
    {
        Schema::create('product_stocks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->decimal('qty', 15, 3)->default(0);
        });

        $product = Product::create([
            'sku' => 'PRD-QA-01',
            'name' => 'Kursi Rotan Quick Action',
            'category' => 'Furnitur',
            'unit' => 'pcs',
            'selling_price' => 850000,
        ]);
        $warehouse = Warehouse::factory()->create();

        DB::table('product_stocks')->insert([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'qty' => 2.000,
        ]);

        $so = SalesOrder::factory()->create(['status' => 'draft']);
        SalesOrderItem::factory()->create([
            'sales_order_id' => $so->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'qty' => 5,
            'unit_price' => 850000,
            'subtotal' => 4250000,
        ]);

        $this->actingAs($this->salesUser());

        $this->from(route('penjualan.so.show', $so))
            ->patch(route('penjualan.so.confirm', $so))
            ->assertRedirect(route('penjualan.so.show', $so))
            ->assertSessionHasErrors(['items.0.qty']);
        $this->assertSame('draft', $so->fresh()?->status);

        DB::table('product_stocks')
            ->where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)
            ->update(['qty' => 10.000]);

        $this->patch(route('penjualan.so.confirm', $so))
            ->assertRedirect(route('penjualan.so.show', $so))
            ->assertSessionHas('success');
        $this->assertSame('confirmed', $so->fresh()?->status);
    }

    public function test_delivery_ship_deliver_and_invoice_pay_quick_actions_work_end_to_end(): void
    {
        $this->actingAs($this->salesUser());

        $so = SalesOrder::factory()->confirmed()->create(['total_amount' => 3200000]);
        $delivery = Delivery::factory()->create([
            'sales_order_id' => $so->id,
            'status' => 'draft',
        ]);
        $invoice = Invoice::factory()->create([
            'sales_order_id' => $so->id,
            'delivery_id' => $delivery->id,
            'payment_status' => 'unpaid',
            'paid_at' => null,
            'total_amount' => 3200000,
        ]);

        $this->get(route('penjualan.pengiriman.show', $delivery))
            ->assertOk()
            ->assertSee('Tandai Dikirim')
            ->assertSee('Tandai Terkirim')
            ->assertSee('Tandai Lunas');

        $this->patch(route('penjualan.pengiriman.ship', $delivery))
            ->assertRedirect(route('penjualan.pengiriman.show', $delivery))
            ->assertSessionHas('success');
        $this->assertSame('shipped', $delivery->fresh()?->status);

        $this->patch(route('penjualan.pengiriman.deliver', $delivery))
            ->assertRedirect(route('penjualan.pengiriman.show', $delivery))
            ->assertSessionHas('success');
        $this->assertSame('delivered', $delivery->fresh()?->status);

        $this->patch(route('penjualan.pengiriman.ship', $delivery))
            ->assertRedirect(route('penjualan.pengiriman.show', $delivery))
            ->assertSessionHas('error');
        $this->assertSame('delivered', $delivery->fresh()?->status);

        $this->patch(route('penjualan.invoice.pay', $invoice), ['paid_at' => '2026-12-19'])
            ->assertRedirect(route('penjualan.pengiriman.show', $delivery))
            ->assertSessionHas('success');
        $this->assertSame('paid', $invoice->fresh()?->payment_status);
        $this->assertSame('2026-12-19', $invoice->fresh()?->paid_at?->toDateString());

        $this->patch(route('penjualan.invoice.pay', $invoice))
            ->assertRedirect(route('penjualan.pengiriman.show', $delivery))
            ->assertSessionHas('error');

        $cancelledDelivery = Delivery::factory()->cancelled()->create();
        $cancelledInvoice = Invoice::factory()->cancelled()->create([
            'sales_order_id' => $cancelledDelivery->sales_order_id,
            'delivery_id' => $cancelledDelivery->id,
        ]);

        $this->patch(route('penjualan.invoice.pay', $cancelledInvoice))
            ->assertRedirect(route('penjualan.pengiriman.show', $cancelledDelivery))
            ->assertSessionHas('error');
        $this->assertSame('cancelled', $cancelledInvoice->fresh()?->payment_status);
    }

    public function test_delivery_and_invoice_quick_actions_enforce_penjualan_update_permission(): void
    {
        $delivery = Delivery::factory()->create(['status' => 'draft']);
        $invoice = Invoice::factory()->create([
            'sales_order_id' => $delivery->sales_order_id,
            'delivery_id' => $delivery->id,
            'payment_status' => 'unpaid',
        ]);

        $this->patch(route('penjualan.pengiriman.ship', $delivery))->assertRedirect('/login');
        $this->patch(route('penjualan.pengiriman.deliver', $delivery))->assertRedirect('/login');
        $this->patch(route('penjualan.invoice.pay', $invoice))->assertRedirect('/login');

        $viewer = User::factory()->create();
        $viewer->givePermissionTo('penjualan.view');
        $this->actingAs($viewer);

        $this->patch(route('penjualan.pengiriman.ship', $delivery))->assertForbidden();
        $this->patch(route('penjualan.pengiriman.deliver', $delivery))->assertForbidden();
        $this->patch(route('penjualan.invoice.pay', $invoice))->assertForbidden();
    }
}
