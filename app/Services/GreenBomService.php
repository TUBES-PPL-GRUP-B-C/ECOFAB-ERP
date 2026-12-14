<?php

namespace App\Services;

use App\Models\EmissionFactor;
use App\Models\GreenBom;
use App\Models\Machine;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GreenBomService
{
    /**
     * Work Order yang sudah berjalan/selesai memakai resep ini sebagai dasar
     * produksi, jadi resepnya dibekukan; perubahan dibuat sebagai versi baru.
     */
    private const LOCKING_WORK_ORDER_STATUSES = ['in_progress', 'completed'];

    public function __construct(
        private readonly CarbonCalculatorService $calculator
    ) {
    }

    public function create(array $data): GreenBom
    {
        return DB::transaction(function () use ($data) {
            $bom = GreenBom::create([
                'product_id' => $data['product_id'],
                'version' => $data['version'],
                'output_qty' => $data['output_qty'],
                'notes' => $data['notes'] ?? null,
            ]);

            return $this->syncLines($bom, $data['materials'] ?? [], $data['machines'] ?? []);
        });
    }

    public function update(GreenBom $bom, array $data): GreenBom
    {
        return DB::transaction(function () use ($bom, $data) {
            $bom->update([
                'output_qty' => $data['output_qty'],
                'notes' => $data['notes'] ?? null,
            ]);

            return $this->syncLines($bom, $data['materials'] ?? [], $data['machines'] ?? []);
        });
    }

    /**
     * Salin resep ke versi baru untuk produk yang sama, dihitung ulang memakai
     * data master (faktor emisi, daya mesin) saat ini.
     */
    public function createVersion(GreenBom $source, string $version): GreenBom
    {
        $source->loadMissing(['materials', 'machines']);

        return $this->create([
            'product_id' => $source->product_id,
            'version' => $version,
            'output_qty' => $source->output_qty,
            'notes' => $source->notes,
            'materials' => $source->materials
                ->map(fn ($line) => $line->only(['material_name', 'emission_factor_id', 'quantity', 'unit', 'unit_cost']))
                ->all(),
            'machines' => $source->machines
                ->map(fn ($line) => $line->only(['machine_id', 'hours', 'rate_per_hour']))
                ->all(),
        ]);
    }

    public function isLocked(GreenBom $bom): bool
    {
        return WorkOrder::where('bom_id', $bom->id)
            ->whereIn('status', self::LOCKING_WORK_ORDER_STATUSES)
            ->exists();
    }

    public function isUsedByWorkOrder(GreenBom $bom): bool
    {
        return WorkOrder::where('bom_id', $bom->id)->exists();
    }

    /**
     * Hitung ulang resep dengan faktor emisi dan daya mesin terbaru, termasuk
     * subtotal setiap baris (bukan hanya total header).
     */
    public function recalculate(GreenBom $bom): GreenBom
    {
        $bom->loadMissing(['materials', 'machines']);

        return DB::transaction(fn () => $this->syncLines(
            $bom,
            $bom->materials->map(fn ($line) => $line->only(['material_name', 'emission_factor_id', 'quantity', 'unit', 'unit_cost']))->all(),
            $bom->machines->map(fn ($line) => $line->only(['machine_id', 'hours', 'rate_per_hour']))->all(),
        ));
    }

    /**
     * Ubah input form menjadi angka kalkulator, hitung lewat CarbonCalculatorService,
     * lalu simpan ulang baris detail dan total header.
     */
    private function syncLines(GreenBom $bom, array $materials, array $machines): GreenBom
    {
        $materials = array_values($materials);
        $machines = array_values($machines);

        $factorValues = EmissionFactor::whereIn('id', array_filter(array_column($materials, 'emission_factor_id')))
            ->pluck('value_kg_co2e', 'id');
        $machineModels = Machine::with('emissionFactor')
            ->whereIn('id', array_column($machines, 'machine_id'))
            ->get()
            ->keyBy('id');

        $calcMaterials = array_map(fn (array $material) => [
            'quantity' => (float) $material['quantity'],
            'factor' => (float) ($factorValues[$material['emission_factor_id'] ?? null] ?? 0),
            'cost' => (float) ($material['unit_cost'] ?? 0),
        ], $materials);

        $calcMachines = array_map(function (array $line) use ($machineModels) {
            $machine = $machineModels[$line['machine_id']];

            return [
                'hours' => (float) $line['hours'],
                'power_kw' => (float) $machine->power_kw,
                'factor' => (float) ($machine->emissionFactor?->value_kg_co2e ?? 0),
                'cost' => (float) ($line['rate_per_hour'] ?? 0),
            ];
        }, $machines);

        $result = $this->calculator->calculateBom($calcMaterials, $calcMachines, (float) $bom->output_qty);
        $this->assertFitsStorage($result);

        $materialRows = [];
        foreach ($materials as $i => $material) {
            $materialRows[] = [
                'material_name' => $material['material_name'],
                'emission_factor_id' => ($material['emission_factor_id'] ?? null) ?: null,
                'quantity' => $calcMaterials[$i]['quantity'],
                'unit' => trim($material['unit']),
                'unit_cost' => $calcMaterials[$i]['cost'],
                'subtotal_emission' => $result['materials'][$i]['emission'],
                'subtotal_cost' => $result['materials'][$i]['cost'],
            ];
        }

        $machineRows = [];
        foreach ($machines as $i => $line) {
            $machineRows[] = [
                'machine_id' => $line['machine_id'],
                'hours' => $calcMachines[$i]['hours'],
                'power_kw' => $calcMachines[$i]['power_kw'],
                'rate_per_hour' => $calcMachines[$i]['cost'],
                'subtotal_emission' => $result['machines'][$i]['emission'],
                'subtotal_cost' => $result['machines'][$i]['cost'],
            ];
        }

        $bom->materials()->delete();
        $bom->materials()->createMany($materialRows);
        $bom->machines()->delete();
        $bom->machines()->createMany($machineRows);
        $bom->update([
            'total_emission' => $result['total_emission'],
            'total_cost' => $result['total_cost'],
        ]);

        return $bom->fresh(['materials', 'machines']);
    }

    /**
     * Validasi hasil: kolom total emisi DECIMAL(15,4) dan biaya DECIMAL(15,2).
     * Hasil yang melampauinya ditolak dengan pesan, bukan error database.
     */
    private function assertFitsStorage(array $result): void
    {
        if ($result['total_emission'] >= 1e11) {
            throw ValidationException::withMessages([
                'materials' => 'Total emisi hasil kalkulasi terlalu besar untuk disimpan. Periksa kembali jumlah bahan, jam mesin, dan faktor emisi.',
            ]);
        }

        if ($result['total_cost'] >= 1e13) {
            throw ValidationException::withMessages([
                'materials' => 'Total biaya hasil kalkulasi terlalu besar untuk disimpan. Periksa kembali biaya bahan dan tarif mesin.',
            ]);
        }
    }
}
