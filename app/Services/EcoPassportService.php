<?php

namespace App\Services;

use App\Models\EcoPassport;
use App\Models\GreenBom;
use App\Models\Product;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class EcoPassportService
{
    /** Buat draft untuk batch WO selesai; data produk dan emisi tetap dibaca dari WO. */
    public function createDraft(WorkOrder $workOrder): EcoPassport
    {
        return DB::transaction(function () use ($workOrder) {
            $locked = $this->lockCompletedWorkOrder($workOrder);

            $passport = new EcoPassport();
            $passport->work_order_id = $locked->id;
            $passport->unique_code = 'ECO-PASS-' . strtoupper(Str::uuid()->toString());
            $passport->save();

            return $passport;
        }, 3);
    }

    public function updateDraft(EcoPassport $passport, WorkOrder $workOrder): void
    {
        DB::transaction(function () use ($passport, $workOrder) {
            $locked = EcoPassport::query()->lockForUpdate()->findOrFail($passport->id);
            abort_unless($locked->isDraft(), 409, 'Hanya draft Eco-Passport yang dapat diubah.');

            $locked->workOrder()->associate($this->lockCompletedWorkOrder($workOrder));
            $locked->save();
        }, 3);
    }

    public function deleteDraft(EcoPassport $passport): void
    {
        $deleted = EcoPassport::query()
            ->whereKey($passport->getKey())
            ->where('publication_status', EcoPassport::STATUS_DRAFT)
            ->delete();

        abort_unless($deleted === 1, 409, 'Hanya draft Eco-Passport yang dapat dihapus.');
    }

    private function lockCompletedWorkOrder(WorkOrder $workOrder): WorkOrder
    {
        $locked = WorkOrder::query()->lockForUpdate()->findOrFail($workOrder->id);
        abort_unless($locked->isCompleted(), 409, 'Work Order harus sudah selesai untuk Eco-Passport.');

        return $locked;
    }

    public function publish(EcoPassport $passport): void
    {
        $this->transition($passport, EcoPassport::STATUS_DRAFT, EcoPassport::STATUS_PUBLISHED);
    }

    public function withdraw(EcoPassport $passport): void
    {
        $this->transition($passport, EcoPassport::STATUS_PUBLISHED, EcoPassport::STATUS_WITHDRAWN);
    }

    private function transition(EcoPassport $passport, string $from, string $to): void
    {
        $updated = EcoPassport::query()
            ->whereKey($passport->getKey())
            ->where('publication_status', $from)
            ->update(['publication_status' => $to]);

        abort_unless($updated === 1, 409, 'Status Eco-Passport sudah berubah atau tidak sesuai dengan tindakan ini.');
    }

    /**
     * Hasilkan QR Code SVG/PNG untuk kode paspor.
     */
    public function generateQrCode(string $passportCode): string
    {
        $url = url('/passport/' . $passportCode);

        return QrCode::size(250)->generate($url);
    }

    /**
     * Ambil data publik untuk ditampilkan di halaman hasil pindai QR (tanpa harga/biaya internal).
     *
     * @return array<string, mixed>|null
     */
    public function getPublicPassportData(string $passportCode): ?array
    {
        $resolution = $this->resolvePublicPassport($passportCode);

        return $resolution['data'];
    }

    /**
     * Resolusi status publikasi dan payload publik Eco-Passport secara aman (NFR-11).
     *
     * @return array{status: string, data: array<string, mixed>|null}
     */
    public function resolvePublicPassport(string $passportCode): array
    {
        $normalizedCode = trim($passportCode);
        if ($normalizedCode === '' || ! Schema::hasTable('eco_passports')) {
            return ['status' => 'not_found', 'data' => null];
        }

        $passport = EcoPassport::query()
            ->where('unique_code', $normalizedCode)
            ->first();

        if (! $passport) {
            return ['status' => 'not_found', 'data' => null];
        }

        if ($passport->publication_status !== EcoPassport::STATUS_PUBLISHED) {
            return [
                'status' => $passport->publication_status === EcoPassport::STATUS_WITHDRAWN ? 'withdrawn' : 'unavailable',
                'data' => null,
            ];
        }

        $workOrder = $passport->workOrder()
            ->with(['materials.supplier'])
            ->first();

        if (! $workOrder) {
            return ['status' => 'unavailable', 'data' => null];
        }

        $product = ($workOrder->product_id && Schema::hasTable('products'))
            ? Product::query()->select(['id', 'sku', 'name', 'category', 'unit'])->find($workOrder->product_id)
            : null;

        $bom = ($workOrder->bom_id && Schema::hasTable('green_boms'))
            ? GreenBom::query()->with(['materials:id,green_bom_id,material_name,quantity,unit,subtotal_emission'])->find($workOrder->bom_id)
            : null;

        $outputQuantity = (float) ($workOrder->actual_quantity ?: $workOrder->target_quantity ?: 1);
        $totalEmission = (float) ($workOrder->actual_emission ?? 0);

        if ($totalEmission <= 0 && $bom !== null) {
            $totalEmission = round($bom->emission_per_unit * $outputQuantity, 4);
        }

        $emissionPerUnit = $outputQuantity > 0
            ? round($totalEmission / $outputQuantity, 2)
            : round($totalEmission, 2);

        $industryBaselineKg = 12.0;
        $savingPercent = ($emissionPerUnit > 0 && $emissionPerUnit < $industryBaselineKg)
            ? (int) round((($industryBaselineKg - $emissionPerUnit) / $industryBaselineKg) * 100)
            : null;

        $materials = $this->extractPublicMaterials($workOrder, $bom);

        return [
            'status' => 'published',
            'data' => [
                'unique_code' => $passport->unique_code,
                'product_name' => $product?->name ?? $workOrder->product_name,
                'product_sku' => $product?->sku,
                'product_category' => $product?->category,
                'product_unit' => $product?->unit ?? 'unit',
                'batch_number' => $workOrder->wo_number,
                'produced_at' => $workOrder->completed_at ?? $workOrder->updated_at ?? $passport->updated_at,
                'emission_per_unit' => $emissionPerUnit,
                'total_emission' => round($totalEmission, 2),
                'industry_baseline_kg' => $industryBaselineKg,
                'saving_percent' => $savingPercent,
                'materials' => $materials,
                'qr_svg' => $this->generateQrCode($passport->unique_code),
            ],
        ];
    }

    /**
     * Ekstrak daftar asal bahan baku tanpa menyertakan informasi biaya atau harga internal (NFR-11).
     *
     * @return array<int, array<string, mixed>>
     */
    private function extractPublicMaterials(WorkOrder $workOrder, ?GreenBom $bom): array
    {
        if ($workOrder->materials->isNotEmpty()) {
            return $workOrder->materials->map(function ($item): array {
                $qty = (float) ($item->actual_quantity ?? $item->required_quantity ?? 0);
                $emission = round($qty * (float) $item->emission_factor, 2);

                return [
                    'name' => $item->material_name,
                    'quantity' => round($qty, 2),
                    'unit' => $item->unit ?: 'kg',
                    'supplier_name' => $item->supplier?->name,
                    'origin_location' => $item->supplier?->origin_location ?: null,
                    'emission_kg' => $emission,
                ];
            })->values()->all();
        }

        if ($bom && $bom->materials->isNotEmpty()) {
            return $bom->materials->map(function ($item): array {
                return [
                    'name' => $item->material_name,
                    'quantity' => round((float) $item->quantity, 2),
                    'unit' => $item->unit ?: 'kg',
                    'supplier_name' => null,
                    'origin_location' => null,
                    'emission_kg' => round((float) $item->subtotal_emission, 2),
                ];
            })->values()->all();
        }

        return [];
    }
}
