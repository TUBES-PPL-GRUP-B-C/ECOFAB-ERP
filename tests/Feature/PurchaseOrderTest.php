<?php

namespace Tests\Feature;

use App\Models\GoodsReceipt;
use App\Models\Material;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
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

    public function test_purchase_order_routes_require_authentication_and_pembelian_permissions(): void
    {
        $supplier = $this->createSupplier('SUP-AUTH-01', 'CV Rotan Hijau');
        $material = $this->createMaterial('MAT-AUTH-01', 'Rotan Grade A', 'rotan', 'kg', 35000);
        $po = PurchaseOrder::create([
            'po_number' => 'PO-AUTH-001',
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-18',
            'status' => PurchaseOrder::STATUS_DRAFT,
        ]);

        $this->get('/pembelian/po')->assertRedirect('/login');
        $this->get('/pembelian/po/create')->assertRedirect('/login');
        $this->post('/pembelian/po', [])->assertRedirect('/login');

        $unauthorizedUser = User::factory()->create();
        $unauthorizedUser->assignRole('penjualan');
        $this->actingAs($unauthorizedUser)->get('/pembelian/po')->assertForbidden();
        $this->get('/pembelian/po/create')->assertForbidden();
        $this->post('/pembelian/po', [])->assertForbidden();

        $viewer = User::factory()->create();
        $viewer->givePermissionTo('pembelian.view');
        $this->actingAs($viewer)->get('/pembelian/po')->assertOk();
        $this->get("/pembelian/po/{$po->id}")->assertOk();
        $this->get('/pembelian/po/create')->assertForbidden();
        $this->post('/pembelian/po', [
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-18',
            'items' => [
                ['material_id' => $material->id, 'qty' => 5, 'unit_price' => 35000],
            ],
        ])->assertForbidden();
        $this->get("/pembelian/po/{$po->id}/edit")->assertForbidden();
        $this->put("/pembelian/po/{$po->id}", [
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-18',
            'items' => [
                ['material_id' => $material->id, 'qty' => 5, 'unit_price' => 35000],
            ],
        ])->assertForbidden();
        $this->delete("/pembelian/po/{$po->id}")->assertForbidden();
    }

    public function test_authorized_user_can_create_view_search_filter_update_and_delete_master_detail_po(): void
    {
        $pembelianUser = $this->pembelianUser();
        $this->actingAs($pembelianUser);

        $firstSupplier = $this->createSupplier('SUP-CRUD-01', 'CV Kayu Lestari Jepara');
        $secondSupplier = $this->createSupplier('SUP-CRUD-02', 'PT Bambu Sirkular Bandung');
        $wood = $this->createMaterial('MAT-CRUD-01', 'Kayu Jati FSC', 'kayu', 'kg', 50000);
        $rattan = $this->createMaterial('MAT-CRUD-02', 'Rotan Alam', 'rotan', 'kg', 25000);

        $this->get('/pembelian/po/create')->assertOk()
            ->assertSee('Buat Purchase Order')
            ->assertSee('CV Kayu Lestari Jepara')
            ->assertSee('Kayu Jati FSC');

        $this->post('/pembelian/po', [
            'po_number' => 'PO-20261118-001',
            'supplier_id' => $firstSupplier->id,
            'order_date' => '2026-11-18',
            'status' => PurchaseOrder::STATUS_APPROVED,
            'notes' => 'Pengadaan kayu dan rotan batch 1.',
            'items' => [
                [
                    'material_id' => $wood->id,
                    'qty' => 10.5,
                    'unit_price' => 50000,
                ],
                [
                    'material_id' => $rattan->id,
                    'qty' => 4,
                    'unit_price' => 25000,
                ],
            ],
        ])->assertRedirect();

        $po = PurchaseOrder::where('po_number', 'PO-20261118-001')->firstOrFail();

        $this->assertSame(PurchaseOrder::STATUS_DRAFT, $po->status);
        $this->assertSame('625000.00', $po->total_amount);
        $this->assertSame($pembelianUser->id, $po->created_by);
        $this->assertCount(2, $po->items);

        $this->assertDatabaseHas('purchase_order_items', [
            'purchase_order_id' => $po->id,
            'material_id' => $wood->id,
            'subtotal' => 525000,
        ]);
        $this->assertDatabaseHas('purchase_order_items', [
            'purchase_order_id' => $po->id,
            'material_id' => $rattan->id,
            'subtotal' => 100000,
        ]);

        $this->get("/pembelian/po?cari=PO-20261118-001&supplier_id={$firstSupplier->id}&status=draft")
            ->assertOk()
            ->assertSee('PO-20261118-001')
            ->assertSee('CV Kayu Lestari Jepara')
            ->assertSee('Rp 625.000');

        $this->get("/pembelian/po/{$po->id}")
            ->assertOk()
            ->assertSee('PO-20261118-001')
            ->assertSee('Kayu Jati FSC')
            ->assertSee('Rotan Alam')
            ->assertSee('Rp 525.000')
            ->assertSee('Rp 100.000')
            ->assertSee('Rp 625.000');

        $this->get("/pembelian/po/{$po->id}/edit")
            ->assertOk()
            ->assertSee('Ubah Purchase Order')
            ->assertSee('value="PO-20261118-001"', false);

        $this->put("/pembelian/po/{$po->id}", [
            'po_number' => 'PO-20261118-001',
            'supplier_id' => $secondSupplier->id,
            'order_date' => '2026-11-19',
            'notes' => 'Diubah menjadi pengadaan kayu saja.',
            'items' => [
                [
                    'material_id' => $wood->id,
                    'qty' => 20,
                    'unit_price' => 40000,
                ],
            ],
        ])->assertRedirect("/pembelian/po/{$po->id}");

        $po->refresh();
        $this->assertSame($secondSupplier->id, $po->supplier_id);
        $this->assertSame('800000.00', $po->total_amount);
        $this->assertSame(PurchaseOrder::STATUS_DRAFT, $po->status);
        $this->assertCount(1, $po->items);
        $this->assertDatabaseMissing('purchase_order_items', [
            'purchase_order_id' => $po->id,
            'material_id' => $rattan->id,
        ]);

        $this->delete("/pembelian/po/{$po->id}")
            ->assertRedirect('/pembelian/po');

        $this->assertDatabaseMissing('purchase_orders', ['id' => $po->id]);
        $this->assertDatabaseMissing('purchase_order_items', ['purchase_order_id' => $po->id]);
    }

    public function test_store_and_update_validate_header_and_detail_item_fields(): void
    {
        $this->actingAs($this->pembelianUser());

        $supplier = $this->createSupplier('SUP-VAL-01', 'CV Validasi Supplier');
        $material = $this->createMaterial('MAT-VAL-01', 'Perekat Ramah Lingkungan', 'perekat', 'liter', 60000);

        PurchaseOrder::create([
            'po_number' => 'PO-EXISTING-001',
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-18',
        ]);

        $this->from('/pembelian/po/create')
            ->post('/pembelian/po', [])
            ->assertRedirect('/pembelian/po/create')
            ->assertSessionHasErrors(['supplier_id', 'order_date', 'items']);

        $this->from('/pembelian/po/create')
            ->post('/pembelian/po', [
                'po_number' => 'PO-EXISTING-001',
                'supplier_id' => $supplier->id,
                'order_date' => '2026-11-18',
                'items' => [
                    [
                        'material_id' => 99999,
                        'qty' => 0,
                        'unit_price' => -500,
                    ],
                ],
            ])
            ->assertRedirect('/pembelian/po/create')
            ->assertSessionHasErrors([
                'po_number',
                'items.0.material_id',
                'items.0.qty',
                'items.0.unit_price',
            ]);

        $this->post('/pembelian/po', [
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-18',
            'items' => [
                [
                    'material_id' => $material->id,
                    'qty' => 2.5,
                    'unit_price' => 60000,
                ],
            ],
        ])->assertRedirect();

        $this->assertDatabaseCount('purchase_orders', 2);
    }

    public function test_non_draft_or_grn_referenced_purchase_order_cannot_be_edited_or_deleted(): void
    {
        $this->actingAs($this->pembelianUser());

        $supplier = $this->createSupplier('SUP-LOCK-01', 'PT Kayu Terkunci');
        $material = $this->createMaterial('MAT-LOCK-01', 'Bambu Petung', 'bambu', 'kg', 20000);

        $submittedPo = PurchaseOrder::create([
            'po_number' => 'PO-LOCK-001',
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-18',
            'status' => PurchaseOrder::STATUS_SUBMITTED,
            'total_amount' => 200000,
        ]);

        $payload = [
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-18',
            'items' => [
                ['material_id' => $material->id, 'qty' => 10, 'unit_price' => 20000],
            ],
        ];

        $this->get("/pembelian/po/{$submittedPo->id}/edit")->assertStatus(409);
        $this->put("/pembelian/po/{$submittedPo->id}", $payload)->assertStatus(409);
        $this->delete("/pembelian/po/{$submittedPo->id}")->assertStatus(409);
        $this->assertDatabaseHas('purchase_orders', ['id' => $submittedPo->id]);

        $grnLinkedPo = PurchaseOrder::create([
            'po_number' => 'PO-GRN-001',
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-18',
            'status' => PurchaseOrder::STATUS_DRAFT,
            'total_amount' => 200000,
        ]);

        $warehouse = Warehouse::create([
            'code' => 'WH-PO-01',
            'name' => 'Gudang Bahan Baku Utama',
            'status' => 'active',
        ]);

        GoodsReceipt::create([
            'grn_number' => 'GRN-PO-001',
            'purchase_order_id' => $grnLinkedPo->id,
            'warehouse_id' => $warehouse->id,
            'received_date' => '2026-11-18',
            'status' => 'received',
        ]);

        $this->get("/pembelian/po/{$grnLinkedPo->id}")
            ->assertOk()
            ->assertSee('GRN-PO-001');
        $this->get("/pembelian/po/{$grnLinkedPo->id}/edit")->assertStatus(409);
        $this->put("/pembelian/po/{$grnLinkedPo->id}", $payload)->assertStatus(409);
        $this->delete("/pembelian/po/{$grnLinkedPo->id}")->assertStatus(409);
        $this->assertDatabaseHas('purchase_orders', ['id' => $grnLinkedPo->id]);
    }

    public function test_pembelian_staff_can_submit_draft_po_but_cannot_approve_it(): void
    {
        $pembelianUser = $this->pembelianUser();
        $supplier = $this->createSupplier('SUP-SUB-01', 'CV Rotan Lestari');
        $material = $this->createMaterial('MAT-SUB-01', 'Rotan Pitrit', 'rotan', 'kg', 40000);

        $emptyDraftPo = PurchaseOrder::create([
            'po_number' => 'PO-EMPTY-001',
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-20',
            'status' => PurchaseOrder::STATUS_DRAFT,
        ]);

        $draftPo = PurchaseOrder::create([
            'po_number' => 'PO-SUB-001',
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-20',
            'status' => PurchaseOrder::STATUS_DRAFT,
        ]);
        $draftPo->items()->create([
            'material_id' => $material->id,
            'qty' => 10,
            'unit_price' => 40000,
        ]);
        $draftPo->recalculateTotal();

        $viewer = User::factory()->create();
        $viewer->givePermissionTo('pembelian.view');
        $this->actingAs($viewer)->post("/pembelian/po/{$draftPo->id}/ajukan")->assertForbidden();
        $this->post("/pembelian/po/{$draftPo->id}/approve")->assertForbidden();

        $this->actingAs($pembelianUser);
        $this->post("/pembelian/po/{$emptyDraftPo->id}/ajukan")->assertStatus(409);

        $this->get("/pembelian/po/{$draftPo->id}")
            ->assertOk()
            ->assertSee('Ajukan PO')
            ->assertDontSee('Setujui PO');

        $this->post("/pembelian/po/{$draftPo->id}/ajukan")
            ->assertRedirect("/pembelian/po/{$draftPo->id}");

        $draftPo->refresh();
        $this->assertSame(PurchaseOrder::STATUS_SUBMITTED, $draftPo->status);
        $this->assertTrue($draftPo->isSubmitted());

        // Pengajuan ulang harus ditolak (409)
        $this->post("/pembelian/po/{$draftPo->id}/ajukan")->assertStatus(409);

        // Staf pembelian tidak memiliki izin po.approve (403)
        $this->post("/pembelian/po/{$draftPo->id}/approve", [
            'decision' => PurchaseOrder::STATUS_APPROVED,
        ])->assertForbidden();

        $this->assertSame(PurchaseOrder::STATUS_SUBMITTED, $draftPo->fresh()->status);
    }

    public function test_admin_can_approve_or_reject_submitted_po_and_blocks_invalid_transitions(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $supplier = $this->createSupplier('SUP-APR-01', 'PT Kayu Sirkular');
        $material = $this->createMaterial('MAT-APR-01', 'Kayu Mahoni FSC', 'kayu', 'kg', 55000);

        $draftPo = PurchaseOrder::create([
            'po_number' => 'PO-DRAFT-APR-001',
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-20',
            'status' => PurchaseOrder::STATUS_DRAFT,
        ]);
        $draftPo->items()->create([
            'material_id' => $material->id,
            'qty' => 5,
            'unit_price' => 55000,
        ]);

        // Admin tidak boleh langsung menyetujui PO yang masih Draft (harus Diajukan terlebih dahulu)
        $this->post("/pembelian/po/{$draftPo->id}/approve")->assertStatus(409);

        $submittedForApprove = PurchaseOrder::create([
            'po_number' => 'PO-APR-001',
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-20',
            'status' => PurchaseOrder::STATUS_SUBMITTED,
            'total_amount' => 550000,
        ]);
        $submittedForApprove->items()->create([
            'material_id' => $material->id,
            'qty' => 10,
            'unit_price' => 55000,
        ]);

        $this->get("/pembelian/po/{$submittedForApprove->id}")
            ->assertOk()
            ->assertSee('Setujui PO')
            ->assertSee('Tolak PO');

        $this->post("/pembelian/po/{$submittedForApprove->id}/approve", [
            'decision' => PurchaseOrder::STATUS_APPROVED,
            'approval_notes' => 'Disetujui sesuai anggaran November.',
        ])->assertRedirect("/pembelian/po/{$submittedForApprove->id}");

        $submittedForApprove->refresh();
        $this->assertSame(PurchaseOrder::STATUS_APPROVED, $submittedForApprove->status);
        $this->assertSame($admin->id, $submittedForApprove->approved_by);
        $this->assertNotNull($submittedForApprove->approved_at);
        $this->assertStringContainsString('Disetujui sesuai anggaran November.', (string) $submittedForApprove->notes);

        // Setelah disetujui, PO tidak boleh diubah, dihapus, diajukan ulang, atau diproses ulang
        $this->get("/pembelian/po/{$submittedForApprove->id}/edit")->assertStatus(409);
        $this->delete("/pembelian/po/{$submittedForApprove->id}")->assertStatus(409);
        $this->post("/pembelian/po/{$submittedForApprove->id}/ajukan")->assertStatus(409);
        $this->post("/pembelian/po/{$submittedForApprove->id}/approve")->assertStatus(409);

        // Skenario penolakan PO oleh Admin
        $submittedForReject = PurchaseOrder::create([
            'po_number' => 'PO-REJ-001',
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-20',
            'status' => PurchaseOrder::STATUS_SUBMITTED,
            'total_amount' => 1100000,
            'notes' => 'Pesanan darurat.',
        ]);

        $this->post("/pembelian/po/{$submittedForReject->id}/approve", [
            'decision' => PurchaseOrder::STATUS_REJECTED,
            'approval_notes' => 'Harga satuan melebihi standar.',
        ])->assertRedirect("/pembelian/po/{$submittedForReject->id}");

        $submittedForReject->refresh();
        $this->assertSame(PurchaseOrder::STATUS_REJECTED, $submittedForReject->status);
        $this->assertSame($admin->id, $submittedForReject->approved_by);
        $this->assertNotNull($submittedForReject->approved_at);
        $this->assertStringContainsString('Harga satuan melebihi standar.', (string) $submittedForReject->notes);
        $this->post("/pembelian/po/{$submittedForReject->id}/approve")->assertStatus(409);

        // PO yang sudah memiliki GRN tidak boleh diproses persetujuannya
        $grnBlockedPo = PurchaseOrder::create([
            'po_number' => 'PO-GRN-APR-001',
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-20',
            'status' => PurchaseOrder::STATUS_SUBMITTED,
            'total_amount' => 275000,
        ]);

        $warehouse = Warehouse::create([
            'code' => 'WH-APR-01',
            'name' => 'Gudang Bahan Baku',
            'status' => 'active',
        ]);

        GoodsReceipt::create([
            'grn_number' => 'GRN-APR-001',
            'purchase_order_id' => $grnBlockedPo->id,
            'warehouse_id' => $warehouse->id,
            'received_date' => '2026-11-20',
            'status' => 'received',
        ]);

        $this->post("/pembelian/po/{$grnBlockedPo->id}/approve")->assertStatus(409);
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
