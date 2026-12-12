<?php

namespace App\Services;

use App\Models\Material;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Service pelaporan dan ekspor data inventaris gudang (FR-08, FR-09, FR-10, FR-11).
 */
class WarehouseReportService
{
    /**
     * Hitung ringkasan valuasi dan status inventaris untuk sebuah gudang.
     *
     * @return array{total_items: int, total_qty: float, total_value: float, utilization_percent: ?float}
     */
    public function getWarehouseSummary(Warehouse $warehouse): array
    {
        $warehouse->loadMissing('materialStocks.material');

        $totalQty = 0.0;
        $totalValue = 0.0;

        foreach ($warehouse->materialStocks as $stock) {
            $qty = (float) $stock->qty;
            $unitCost = (float) ($stock->material?->unit_cost ?? 0);
            $totalQty += $qty;
            $totalValue += $qty * $unitCost;
        }

        $capacity = (float) ($warehouse->capacity ?? 0);
        $utilization = $capacity > 0 ? min(100.0, round(($totalQty / $capacity) * 100, 1)) : null;

        return [
            'total_items'         => $warehouse->materialStocks->count(),
            'total_qty'           => $totalQty,
            'total_value'         => $totalValue,
            'utilization_percent' => $utilization,
        ];
    }

    /**
     * Hitung estimasi nilai inventaris dan total jejak karbon tersimpan untuk satu material.
     *
     * @return array{total_stock: float, total_value: float, total_co2e: float}
     */
    public function getMaterialValuation(Material $material): array
    {
        $material->loadMissing(['stocks', 'emissionFactor']);
        $totalStock = (float) $material->stocks->sum('qty');
        $unitCost = (float) $material->unit_cost;
        $efValue = (float) ($material->emissionFactor?->value_kg_co2e ?? 0);

        return [
            'total_stock' => $totalStock,
            'total_value' => $totalStock * $unitCost,
            'total_co2e'  => $totalStock * $efValue,
        ];
    }

    /**
     * Ekspor katalog material & saldo stok ke file CSV.
     */
    public function exportMaterialsCsv(Request $request): StreamedResponse
    {
        $query = Material::search($request->cari, ['sku', 'name', 'category'])
            ->filter($request->only(['category']))
            ->with(['emissionFactor', 'stocks']);

        if ($request->input('status_stok') === 'kritis') {
            $query->whereRaw('COALESCE((SELECT SUM(qty) FROM material_stocks WHERE material_stocks.material_id = materials.id), 0) <= materials.min_stock');
        } elseif ($request->input('status_stok') === 'aman') {
            $query->whereRaw('COALESCE((SELECT SUM(qty) FROM material_stocks WHERE material_stocks.material_id = materials.id), 0) > materials.min_stock');
        }

        /** @var Collection<int, Material> $materials */
        $materials = $query->orderBy('name')->get();
        $filename = 'laporan-material-gudang-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($materials) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'SKU',
                'Nama Material',
                'Kategori',
                'Satuan',
                'Biaya Standar (Rp)',
                'Stok Minimum',
                'Total Saldo',
                'Nilai Inventaris (Rp)',
                'Faktor Emisi (kg CO2e)',
                'Status Stok',
            ]);

            foreach ($materials as $mat) {
                $totalStock = (float) $mat->stocks->sum('qty');
                fputcsv($handle, [
                    $mat->sku,
                    $mat->name,
                    $mat->category,
                    $mat->unit,
                    $mat->unit_cost,
                    $mat->min_stock,
                    $totalStock,
                    $totalStock * (float) $mat->unit_cost,
                    $mat->emissionFactor?->value_kg_co2e ?? 0,
                    $totalStock <= (float) $mat->min_stock ? 'Kritis' : 'Aman',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Ekspor riwayat mutasi stok ke file CSV mengikuti filter aktif.
     */
    public function exportMovementsCsv(Request $request): StreamedResponse
    {
        $query = StockMovement::search($request->cari, ['notes', 'reference_type'])
            ->filter($request->only(['type', 'material_id']))
            ->with(['material', 'fromWarehouse', 'toWarehouse', 'creator']);

        if ($warehouseId = $request->input('warehouse_id')) {
            $query->where(function ($q) use ($warehouseId) {
                $q->where('from_warehouse_id', $warehouseId)
                    ->orWhere('to_warehouse_id', $warehouseId);
            });
        }

        if ($tanggalDari = $request->input('tanggal_dari')) {
            $query->whereDate('movement_date', '>=', $tanggalDari);
        }

        if ($tanggalSampai = $request->input('tanggal_sampai')) {
            $query->whereDate('movement_date', '<=', $tanggalSampai);
        }

        $movements = $query->latest('movement_date')->get();
        $filename = 'riwayat-mutasi-stok-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($movements) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'ID Mutasi',
                'Waktu',
                'Tipe',
                'SKU Material',
                'Nama Material',
                'Dari Gudang',
                'Ke Gudang',
                'Kuantitas',
                'Satuan',
                'Referensi',
                'Dicatat Oleh',
                'Catatan',
            ]);

            foreach ($movements as $m) {
                fputcsv($handle, [
                    $m->id,
                    $m->movement_date?->format('Y-m-d H:i:s'),
                    strtoupper($m->type),
                    $m->material?->sku ?? '-',
                    $m->material?->name ?? '-',
                    $m->fromWarehouse?->name ?? '-',
                    $m->toWarehouse?->name ?? '-',
                    $m->qty,
                    $m->material?->unit ?? '-',
                    $m->reference_type ?? '-',
                    $m->creator?->name ?? 'Sistem',
                    $m->notes ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
