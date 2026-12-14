<?php

namespace App\Services;

use App\Contracts\WorkOrderReadinessChecker;
use App\Models\GreenBom;
use App\Models\Material;
use App\Models\WorkOrder;
use Illuminate\Validation\ValidationException;

class BomStockWorkOrderReadinessChecker implements WorkOrderReadinessChecker
{
    public function assertCanStart(WorkOrder $workOrder): void
    {
        if (! $workOrder->bom_id) {
            throw ValidationException::withMessages([
                'readiness' => 'Work Order belum terhubung ke resep Green BoM. Pilih resep Green BoM terlebih dahulu sebelum memulai produksi.',
            ]);
        }

        $bom = GreenBom::with('materials')->find($workOrder->bom_id);

        if (! $bom) {
            throw ValidationException::withMessages([
                'readiness' => 'Resep Green BoM yang dipilih tidak ditemukan.',
            ]);
        }

        if ($bom->materials->isEmpty() || (float) $bom->output_qty <= 0) {
            throw ValidationException::withMessages([
                'readiness' => 'Resep Green BoM belum memiliki komposisi bahan baku yang valid.',
            ]);
        }

        $scale = (float) $workOrder->target_quantity / (float) $bom->output_qty;

        foreach ($bom->materials as $bomMaterial) {
            $requiredQty = round((float) $bomMaterial->quantity * $scale, 4);
            $normalizedName = mb_strtolower(trim($bomMaterial->material_name));

            $material = Material::query()
                ->whereRaw('LOWER(TRIM(name)) = ?', [$normalizedName])
                ->first();

            if (! $material) {
                throw ValidationException::withMessages([
                    'readiness' => "Bahan baku \"{$bomMaterial->material_name}\" pada Green BoM belum terdaftar di data Material Gudang.",
                ]);
            }

            $availableStock = $material->total_stock;

            if ($availableStock < $requiredQty) {
                $neededText = number_format($requiredQty, 2, ',', '.');
                $availableText = number_format($availableStock, 2, ',', '.');

                throw ValidationException::withMessages([
                    'readiness' => "Stok bahan baku \"{$material->name}\" tidak mencukupi (dibutuhkan {$neededText} {$material->unit}, tersedia {$availableText} {$material->unit}).",
                ]);
            }
        }
    }
}
