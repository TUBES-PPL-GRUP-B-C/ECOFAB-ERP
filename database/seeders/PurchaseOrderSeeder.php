<?php

namespace Database\Seeders;

use App\Models\Material;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PurchaseOrderSeeder extends Seeder
{
    public function run(): void
    {
        if (
            ! Schema::hasTable('purchase_orders')
            || ! Schema::hasTable('purchase_order_items')
            || ! Schema::hasTable('suppliers')
            || ! Schema::hasTable('materials')
        ) {
            return;
        }

        $suppliersByCode = Supplier::pluck('id', 'code');
        $materialsBySku = Material::pluck('id', 'sku');

        if ($suppliersByCode->isEmpty() || $materialsBySku->isEmpty()) {
            return;
        }

        $creatorId = Schema::hasTable('users')
            ? User::where('email', 'pembelian@ecofab.local')->value('id')
            : null;
        $approverId = Schema::hasTable('users')
            ? User::where('email', 'admin@ecofab.local')->value('id')
            : null;

        $orders = [
            [
                'po_number' => 'PO-202611-001',
                'supplier_code' => 'SUP-CRB-001',
                'order_date' => '2026-11-08',
                'status' => PurchaseOrder::STATUS_APPROVED,
                'notes' => "Pengadaan rotan dan bambu batch produksi utama.\n[Catatan Persetujuan]: Disetujui sesuai rencana produksi November.",
                'approved_by' => $approverId,
                'approved_at' => '2026-11-08 10:30:00',
                'items' => [
                    ['sku' => 'MAT-ROT-001', 'qty' => '120.000', 'unit_price' => '50000.00'],
                    ['sku' => 'MAT-BAM-005', 'qty' => '60.000', 'unit_price' => '35000.00'],
                ],
            ],
            [
                'po_number' => 'PO-202611-002',
                'supplier_code' => 'SUP-JPR-002',
                'order_date' => '2026-11-12',
                'status' => PurchaseOrder::STATUS_SUBMITTED,
                'notes' => 'Pengadaan kayu jati bersertifikat FSC untuk lini ekspor.',
                'approved_by' => null,
                'approved_at' => null,
                'items' => [
                    ['sku' => 'MAT-KAY-002', 'qty' => '45.000', 'unit_price' => '120000.00'],
                ],
            ],
            [
                'po_number' => 'PO-202611-003',
                'supplier_code' => 'SUP-BKS-003',
                'order_date' => '2026-11-16',
                'status' => PurchaseOrder::STATUS_DRAFT,
                'notes' => 'Pengisian ulang stok kritis lem waterbased dan paku anti karat.',
                'approved_by' => null,
                'approved_at' => null,
                'items' => [
                    ['sku' => 'MAT-LEM-003', 'qty' => '30.000', 'unit_price' => '80000.00'],
                    ['sku' => 'MAT-PAKU-004', 'qty' => '40.000', 'unit_price' => '25000.00'],
                ],
            ],
            [
                'po_number' => 'PO-202611-004',
                'supplier_code' => 'SUP-TSM-004',
                'order_date' => '2026-11-18',
                'status' => PurchaseOrder::STATUS_REJECTED,
                'notes' => "Usulan stok cadangan bambu laminasi.\n[Alasan Penolakan]: Kuota bambu bulan ini sudah terpenuhi.",
                'approved_by' => $approverId,
                'approved_at' => '2026-11-18 14:15:00',
                'items' => [
                    ['sku' => 'MAT-BAM-005', 'qty' => '100.000', 'unit_price' => '38000.00'],
                ],
            ],
        ];

        foreach ($orders as $orderData) {
            $supplierId = $suppliersByCode->get($orderData['supplier_code']);
            if ($supplierId === null) {
                continue;
            }

            $resolvedItems = [];
            foreach ($orderData['items'] as $itemData) {
                $materialId = $materialsBySku->get($itemData['sku']);
                if ($materialId === null) {
                    continue;
                }

                $qty = round((float) $itemData['qty'], 3);
                $unitPrice = round((float) $itemData['unit_price'], 2);
                $subtotal = round($qty * $unitPrice, 2);

                $resolvedItems[] = [
                    'material_id' => $materialId,
                    'qty' => number_format($qty, 3, '.', ''),
                    'unit_price' => number_format($unitPrice, 2, '.', ''),
                    'subtotal' => number_format($subtotal, 2, '.', ''),
                    'received_qty' => '0.000',
                ];
            }

            if ($resolvedItems === []) {
                continue;
            }

            DB::transaction(function () use ($orderData, $supplierId, $creatorId, $resolvedItems): void {
                $po = PurchaseOrder::updateOrCreate(
                    ['po_number' => $orderData['po_number']],
                    [
                        'supplier_id' => $supplierId,
                        'order_date' => $orderData['order_date'],
                        'status' => $orderData['status'],
                        'notes' => $orderData['notes'],
                        'created_by' => $creatorId,
                        'approved_by' => $orderData['approved_by'],
                        'approved_at' => $orderData['approved_at'],
                    ]
                );

                $po->items()->delete();
                foreach ($resolvedItems as $item) {
                    $po->items()->create($item);
                }

                $po->recalculateTotal();
            });
        }
    }
}
