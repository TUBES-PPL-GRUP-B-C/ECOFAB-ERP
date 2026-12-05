<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PurchaseOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:' . base64_encode(random_bytes(32))]);
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_purchase_orders_and_items_schema_master_detail_persistence_and_relations(): void
    {
        $this->assertTrue(Schema::hasTable('purchase_orders'));
        $this->assertTrue(Schema::hasColumns('purchase_orders', [
            'id',
            'po_number',
            'supplier_id',
            'order_date',
            'status',
            'total_amount',
            'notes',
            'created_by',
            'approved_by',
            'approved_at',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasTable('purchase_order_items'));
        $this->assertTrue(Schema::hasColumns('purchase_order_items', [
            'id',
            'purchase_order_id',
            'material_id',
            'qty',
            'unit_price',
            'subtotal',
            'received_qty',
            'created_at',
            'updated_at',
        ]));

        $creator = $this->pembelianUser();
        $this->actingAs($creator);

        $supplier = $this->createSupplier('SUP-PO-01', 'CV Kayu Lestari Jepara');
        $wood = $this->createMaterial('MAT-KYU-001', 'Kayu Jati FSC', 'kayu', 'kg', 50000);
        $rattan = $this->createMaterial('MAT-RTN-001', 'Rotan Alam Grade A', 'rotan', 'kg', 30000);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-20261116-001',
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-16',
            'notes' => 'Pengadaan bahan baku batch November.',
        ]);

        $firstItem = $po->items()->create([
            'material_id' => $wood->id,
            'qty' => 10.5,
            'unit_price' => 50000,
        ]);

        $secondItem = $po->items()->create([
            'material_id' => $rattan->id,
            'qty' => 5,
            'unit_price' => 30000,
        ]);

        $total = $po->recalculateTotal();
        $po->refresh();
        $firstItem->refresh();
        $secondItem->refresh();

        $this->assertSame('675000.00', $total);
        $this->assertSame('675000.00', $po->total_amount);
        $this->assertSame('draft', $po->status);
        $this->assertTrue($po->isDraft());
        $this->assertSame('Draft', $po->status_label);
        $this->assertSame('draft', $po->badge_status);
        $this->assertSame('2026-11-16', $po->order_date->format('Y-m-d'));
        $this->assertSame($creator->id, $po->created_by);
        $this->assertSame($creator->id, $po->creator->id);
        $this->assertSame($supplier->id, $po->supplier->id);
        $this->assertCount(1, $supplier->purchaseOrders);
        $this->assertCount(2, $po->items);

        $this->assertSame('525000.00', $firstItem->subtotal);
        $this->assertSame('0.000', $firstItem->received_qty);
        $this->assertSame($po->id, $firstItem->purchaseOrder->id);
        $this->assertSame($wood->id, $firstItem->material->id);
        $this->assertSame('150000.00', $secondItem->subtotal);
        $this->assertSame($rattan->id, $secondItem->material->id);
    }

    public function test_po_number_must_be_unique_at_database_level(): void
    {
        $supplier = $this->createSupplier('SUP-UNQ-01', 'PT Serat Bambu Nusantara');

        PurchaseOrder::create([
            'po_number' => 'PO-20261116-001',
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-16',
        ]);

        $this->expectException(QueryException::class);

        PurchaseOrder::create([
            'po_number' => 'PO-20261116-001',
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-16',
        ]);
    }

    public function test_deleting_purchase_order_cascades_to_purchase_order_items(): void
    {
        $supplier = $this->createSupplier('SUP-DEL-01', 'UD Rotan Cirebon');
        $material = $this->createMaterial('MAT-RTN-002', 'Rotan Manau', 'rotan', 'kg', 45000);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-20261116-002',
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-16',
        ]);

        $item = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'material_id' => $material->id,
            'qty' => 8,
            'unit_price' => 45000,
        ]);

        $this->assertDatabaseHas('purchase_order_items', [
            'id' => $item->id,
            'purchase_order_id' => $po->id,
        ]);

        $po->delete();

        $this->assertDatabaseMissing('purchase_orders', ['id' => $po->id]);
        $this->assertDatabaseMissing('purchase_order_items', ['id' => $item->id]);
    }

    public function test_purchase_order_searchable_filter_approver_and_number_generation(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $firstSupplier = $this->createSupplier('SUP-SRC-01', 'CV Kayu Lestari Jepara');
        $secondSupplier = $this->createSupplier('SUP-SRC-02', 'UD Bambu Hijau Tasikmalaya');

        $firstNumber = PurchaseOrder::generateNumber();
        $this->assertStringStartsWith('PO-' . now()->format('Ymd') . '-', $firstNumber);
        $this->assertStringEndsWith('-001', $firstNumber);

        $firstPo = PurchaseOrder::create([
            'po_number' => $firstNumber,
            'supplier_id' => $firstSupplier->id,
            'order_date' => '2026-11-16',
            'status' => PurchaseOrder::STATUS_APPROVED,
            'total_amount' => 250000,
            'notes' => 'Prioritas produksi minggu pertama.',
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);

        $secondNumber = PurchaseOrder::generateNumber();
        $this->assertStringEndsWith('-002', $secondNumber);

        PurchaseOrder::create([
            'po_number' => $secondNumber,
            'supplier_id' => $secondSupplier->id,
            'order_date' => '2026-11-16',
            'status' => PurchaseOrder::STATUS_DRAFT,
            'total_amount' => 100000,
            'notes' => 'Draft pesanan rotan tambahan.',
        ]);

        $searchColumns = ['po_number', 'notes', 'supplier.name'];
        $searchResults = PurchaseOrder::search('Tasikmalaya', $searchColumns)->get();
        $this->assertCount(1, $searchResults);
        $this->assertSame($secondNumber, $searchResults->first()->po_number);

        $approvedResults = PurchaseOrder::filter(['status' => PurchaseOrder::STATUS_APPROVED])->get();
        $this->assertCount(1, $approvedResults);
        $this->assertSame($firstPo->id, $approvedResults->first()->id);
        $this->assertSame($admin->id, $firstPo->approver->id);
        $this->assertNotNull($firstPo->approved_at);
        $this->assertSame('Disetujui', $firstPo->status_label);
        $this->assertSame('disetujui', $firstPo->badge_status);
    }

    private function createSupplier(string $code, string $name): Supplier
    {
        return Supplier::create([
            'code' => $code,
            'name' => $name,
            'city' => 'Jepara',
            'province' => 'Jawa Tengah',
            'country' => 'Indonesia',
            'status' => 'active',
        ]);
    }

    private function createMaterial(
        string $sku,
        string $name,
        string $category,
        string $unit,
        float $unitCost
    ): Material {
        return Material::create([
            'sku' => $sku,
            'name' => $name,
            'category' => $category,
            'unit' => $unit,
            'min_stock' => 10,
            'unit_cost' => $unitCost,
        ]);
    }

    private function pembelianUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('pembelian');

        return $user;
    }
}
