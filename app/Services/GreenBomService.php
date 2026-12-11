<?php

namespace App\Services;

use App\Models\EmissionFactor;
use App\Models\GreenBom;
use App\Models\Machine;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;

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

    private function syncLines(GreenBom $bom, array $materials, array $machines): GreenBom
    {
        $factorValues = EmissionFactor::whereIn('id', array_filter(array_column($materials, 'emission_factor_id')))
            ->pluck('value_kg_co2e', 'id');
        $machineModels = Machine::with('emissionFactor')
            ->whereIn('id', array_column($machines, 'machine_id'))
            ->get()
            ->keyBy('id');

        $materialRows = [];
        $calcMaterials = [];
        foreach ($materials as $material) {
            $factorId = $material['emission_factor_id'] ?? null;
            $quantity = (float) $material['quantity'];
            $factor = $factorId ? (float) ($factorValues[$factorId] ?? 0) : 0.0;
            $unitCost = (float) ($material['unit_cost'] ?? 0);

            $calcMaterials[] = ['quantity' => $quantity, 'factor' => $factor, 'cost' => $unitCost];
            $materialRows[] = [
                'material_name' => $material['material_name'],
                'emission_factor_id' => $factorId ?: null,
                'quantity' => $quantity,
                'unit' => trim($material['unit']),
                'unit_cost' => $unitCost,
                'subtotal_emission' => round($quantity * $factor, 4),
                'subtotal_cost' => round($quantity * $unitCost, 2),
            ];
        }

        $machineRows = [];
        $calcMachines = [];
        foreach ($machines as $line) {
            $machine = $machineModels[$line['machine_id']];
            $hours = (float) $line['hours'];
            $powerKw = (float) $machine->power_kw;
            $factor = (float) ($machine->emissionFactor?->value_kg_co2e ?? 0);
            $rate = (float) ($line['rate_per_hour'] ?? 0);

            $calcMachines[] = ['hours' => $hours, 'power_kwh' => $powerKw, 'factor' => $factor, 'cost' => $rate];
            $machineRows[] = [
                'machine_id' => $machine->id,
                'hours' => $hours,
                'power_kw' => $powerKw,
                'rate_per_hour' => $rate,
                'subtotal_emission' => round($hours * $powerKw * $factor, 4),
                'subtotal_cost' => round($hours * $rate, 2),
            ];
        }

        $result = $this->calculator->calculateBomEmissions($calcMaterials, $calcMachines, (float) $bom->output_qty);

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
}
