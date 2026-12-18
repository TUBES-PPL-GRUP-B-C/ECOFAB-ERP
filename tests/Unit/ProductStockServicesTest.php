<?php

namespace Tests\Unit;

use App\Models\Delivery;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\ProductStockAvailabilityService;
use App\Services\ProductStockDispatchService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductStockServicesTest extends TestCase
{
    use RefreshDatabase;

    private ProductStockAvailabilityService $availabilityService;

    private ProductStockDispatchService $dispatchService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->availabilityService = new ProductStockAvailabilityService();
        $this->dispatchService = new ProductStockDispatchService();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('product_stocks');
        parent::tearDown();
    }

    private function createProductStocksTable(): void
    {
        if (! Schema::hasTable('product_stocks')) {
            Schema::create('product_stocks', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('warehouse_id');
                $table->decimal('qty', 15, 3)->default(0);
            });
        }
    }

    private function createProduct(string $sku = 'PRD-TEST-01', string $name = 'Kursi Rotan Test'): Product
    {
        return Product::create([
            'sku' => $sku,
            'name' => $name,
            'category' => 'Furnitur',
            'unit' => 'pcs',
            'selling_price' => 850000,
        ]);
    }

    public function test_availability_and_dispatch_are_noops_when_product_stocks_table_absent(): void
    {
        $this->assertFalse(Schema::hasTable('product_stocks'));
        $this->assertFalse($this->availabilityService->isIntegrated());
        $this->assertFalse($this->dispatchService->isIntegrated());

        $product = $this->createProduct();
        $delivery = Delivery::factory()->shipped()->create();

        $this->availabilityService->assertAvailable([
            ['product_id' => $product->id, 'product_name' => $product->name, 'qty' => 99],
        ]);

        $this->assertFalse($this->dispatchService->deductForDelivery($delivery));
        $this->assertFalse($this->dispatchService->restoreForDelivery($delivery));
    }

    public function test_availability_aggregates_duplicate_lines_and_multiple_warehouses(): void
    {
        $this->createProductStocksTable();
        $product = $this->createProduct();
        $wh1 = Warehouse::factory()->create();
        $wh2 = Warehouse::factory()->create();

        DB::table('product_stocks')->insert([
            ['product_id' => $product->id, 'warehouse_id' => $wh1->id, 'qty' => 3.000],
            ['product_id' => $product->id, 'warehouse_id' => $wh2->id, 'qty' => 4.000],
        ]);

        $this->availabilityService->assertAvailable([
            ['product_id' => null, 'product_name' => 'Jasa Pengemasan Khusus', 'qty' => 999],
            ['product_id' => $product->id, 'product_name' => $product->name, 'qty' => 3],
            ['product_id' => $product->id, 'product_name' => $product->name, 'qty' => 4],
        ]);

        try {
            $this->availabilityService->assertAvailable([
                ['product_id' => $product->id, 'product_name' => $product->name, 'qty' => 4],
                ['product_id' => $product->id, 'product_name' => $product->name, 'qty' => 4],
            ]);
            $this->fail('Expected ValidationException when aggregated demand exceeds available stock.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.1.qty', $exception->errors());
        }
    }

    public function test_dispatch_deducts_across_warehouses_idempotently_and_restores_on_cancel(): void
    {
        $this->createProductStocksTable();
        $product = $this->createProduct();
        $wh1 = Warehouse::factory()->create();
        $wh2 = Warehouse::factory()->create();

        DB::table('product_stocks')->insert([
            ['product_id' => $product->id, 'warehouse_id' => $wh1->id, 'qty' => 3.000],
            ['product_id' => $product->id, 'warehouse_id' => $wh2->id, 'qty' => 4.000],
        ]);

        $salesOrder = SalesOrder::factory()->confirmed()->create();
        SalesOrderItem::factory()->create([
            'sales_order_id' => $salesOrder->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'qty' => 5,
            'unit_price' => 850000,
            'subtotal' => 4250000,
        ]);

        $delivery = Delivery::factory()->shipped()->create([
            'sales_order_id' => $salesOrder->id,
            'warehouse_id' => null,
        ]);

        $deducted = DB::transaction(fn () => $this->dispatchService->deductForDelivery($delivery));

        $this->assertTrue($deducted);
        $this->assertNotNull($delivery->fresh()?->stock_deducted_at);
        $this->assertSame(0.0, (float) DB::table('product_stocks')->where('warehouse_id', $wh1->id)->value('qty'));
        $this->assertSame(2.0, (float) DB::table('product_stocks')->where('warehouse_id', $wh2->id)->value('qty'));
        $this->assertSame(2, StockMovement::where('reference_type', 'DO')->where('reference_id', $delivery->id)->where('type', 'out')->count());

        $secondDeduct = DB::transaction(fn () => $this->dispatchService->deductForDelivery($delivery->fresh()));
        $this->assertFalse($secondDeduct);
        $this->assertSame(0.0, (float) DB::table('product_stocks')->where('warehouse_id', $wh1->id)->value('qty'));
        $this->assertSame(2.0, (float) DB::table('product_stocks')->where('warehouse_id', $wh2->id)->value('qty'));

        $restored = DB::transaction(fn () => $this->dispatchService->restoreForDelivery($delivery->fresh()));
        $this->assertTrue($restored);
        $this->assertNull($delivery->fresh()?->stock_deducted_at);
        $this->assertSame(3.0, (float) DB::table('product_stocks')->where('warehouse_id', $wh1->id)->value('qty'));
        $this->assertSame(4.0, (float) DB::table('product_stocks')->where('warehouse_id', $wh2->id)->value('qty'));
        $this->assertSame(2, StockMovement::where('reference_type', 'DO_CANCEL')->where('reference_id', $delivery->id)->where('type', 'in')->count());

        $secondRestore = DB::transaction(fn () => $this->dispatchService->restoreForDelivery($delivery->fresh()));
        $this->assertFalse($secondRestore);
    }

    public function test_dispatch_respects_warehouse_scope_and_rejects_insufficient_stock(): void
    {
        $this->createProductStocksTable();
        $product = $this->createProduct();
        $wh1 = Warehouse::factory()->create();
        $wh2 = Warehouse::factory()->create();

        DB::table('product_stocks')->insert([
            ['product_id' => $product->id, 'warehouse_id' => $wh1->id, 'qty' => 2.000],
            ['product_id' => $product->id, 'warehouse_id' => $wh2->id, 'qty' => 10.000],
        ]);

        $salesOrder = SalesOrder::factory()->confirmed()->create();
        SalesOrderItem::factory()->create([
            'sales_order_id' => $salesOrder->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'qty' => 5,
            'unit_price' => 850000,
            'subtotal' => 4250000,
        ]);

        $delivery = Delivery::factory()->shipped()->create([
            'sales_order_id' => $salesOrder->id,
            'warehouse_id' => $wh1->id,
        ]);

        try {
            DB::transaction(fn () => $this->dispatchService->deductForDelivery($delivery));
            $this->fail('Expected ValidationException when warehouse-scoped stock is insufficient.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertSame(2.0, (float) DB::table('product_stocks')->where('warehouse_id', $wh1->id)->value('qty'));
        $this->assertSame(10.0, (float) DB::table('product_stocks')->where('warehouse_id', $wh2->id)->value('qty'));
        $this->assertNull($delivery->fresh()?->stock_deducted_at);
    }
}
