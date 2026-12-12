<?php

namespace Database\Seeders;

use App\Models\GoodsReceipt;
use App\Models\Material;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Database\Seeder;

class GoodsReceiptSeeder extends Seeder
{
    /**
     * Seed contoh dokumen GRN dan transfer mutasi awal untuk demo Sprint 2 (FR-08 & FR-11).
     */
    public function run(): void
    {
        $stockService = app(StockService::class);

        $mainWarehouse = Warehouse::where('code', 'GDG-UTM-01')->first();
        $prodWarehouse = Warehouse::where('code', 'GDG-PROD-02')->first();
        $rotan = Material::where('sku', 'MAT-ROT-001')->first();
        $kayu = Material::where('sku', 'MAT-KAY-002')->first();
        $gudangUser = User::where('email', 'gudang@ecofab.local')->first();

        if (! $mainWarehouse || ! $rotan) {
            return;
        }

        if (GoodsReceipt::where('grn_number', 'GRN-20261201-001')->doesntExist()) {
            $grn = GoodsReceipt::create([
                'grn_number'        => 'GRN-20261201-001',
                'purchase_order_id' => 1,
                'warehouse_id'      => $mainWarehouse->id,
                'received_date'     => now()->subDays(3)->toDateString(),
                'status'            => 'received',
                'notes'             => 'Penerimaan parsial tahap 1 - SJ-CV-Rotan-01',
                'received_by'       => $gudangUser?->id,
            ]);

            $grn->items()->create([
                'material_id'  => $rotan->id,
                'qty_received' => 50.00,
                'notes'        => 'Kadar air <12%, kualitas grade A',
            ]);

            $stockService->addStock(
                materialId: $rotan->id,
                warehouseId: $mainWarehouse->id,
                qty: 50.00,
                referenceType: 'GRN',
                referenceId: $grn->id,
                notes: "Penerimaan Barang via GRN #{$grn->grn_number}",
                userId: $gudangUser?->id
            );

            if ($kayu) {
                $grn->items()->create([
                    'material_id'  => $kayu->id,
                    'qty_received' => 25.00,
                    'notes'        => 'Kayu jati FSC kering oven',
                ]);

                $stockService->addStock(
                    materialId: $kayu->id,
                    warehouseId: $mainWarehouse->id,
                    qty: 25.00,
                    referenceType: 'GRN',
                    referenceId: $grn->id,
                    notes: "Penerimaan Barang via GRN #{$grn->grn_number}",
                    userId: $gudangUser?->id
                );
            }

            if ($prodWarehouse) {
                $stockService->transferStock(
                    materialId: $rotan->id,
                    fromWarehouseId: $mainWarehouse->id,
                    toWarehouseId: $prodWarehouse->id,
                    qty: 20.00,
                    notes: 'Suplai awal lini produksi Cirebon',
                    userId: $gudangUser?->id
                );
            }
        }
    }
}
