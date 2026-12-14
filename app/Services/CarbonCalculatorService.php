<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Service untuk seluruh kalkulasi jejak karbon (kg CO₂e) dan biaya produksi.
 *
 * Mengacu pada SDG 12 & GHG Protocol. Satu-satunya tempat rumus emisi sistem:
 * Emisi = Σ(jumlah bahan × faktor emisi) + Σ(jam mesin × kW × faktor listrik)
 *
 * Satuan: faktor bahan dalam kg CO₂e per satuan bahan, daya mesin dalam kW,
 * faktor listrik dalam kg CO₂e/kWh, sehingga seluruh hasil emisi dalam kg CO₂e.
 *
 * Pembulatan: subtotal tiap baris dibulatkan (emisi 4 desimal, biaya 2 desimal,
 * sesuai kolom database) lalu total = jumlah subtotal yang sudah dibulatkan,
 * agar total selalu sama persis dengan penjumlahan baris yang ditampilkan.
 *
 * Digunakan oleh GreenBoM, WorkOrder, dan EcoPassport.
 */
class CarbonCalculatorService
{
    public const EMISSION_SCALE = 4;

    public const COST_SCALE = 2;

    /**
     * Emisi & biaya satu baris bahan: jumlah × faktor, jumlah × biaya satuan.
     *
     * @return array{emission: float, cost: float}
     */
    public function materialLine(float $quantity, float $factor, float $unitCost): array
    {
        $this->assertNonNegative(['jumlah bahan' => $quantity, 'faktor emisi bahan' => $factor, 'biaya satuan bahan' => $unitCost]);

        return [
            'emission' => round($quantity * $factor, self::EMISSION_SCALE),
            'cost' => round($quantity * $unitCost, self::COST_SCALE),
        ];
    }

    /**
     * Emisi & biaya satu baris mesin: energi (kWh) = jam × kW, emisi = energi × faktor listrik.
     *
     * @return array{energy_kwh: float, emission: float, cost: float}
     */
    public function machineLine(float $hours, float $powerKw, float $factor, float $ratePerHour): array
    {
        $this->assertNonNegative(['jam mesin' => $hours, 'daya mesin' => $powerKw, 'faktor emisi listrik' => $factor, 'tarif mesin' => $ratePerHour]);

        $energyKwh = $hours * $powerKw;

        return [
            'energy_kwh' => round($energyKwh, self::EMISSION_SCALE),
            'emission' => round($energyKwh * $factor, self::EMISSION_SCALE),
            'cost' => round($hours * $ratePerHour, self::COST_SCALE),
        ];
    }

    /**
     * Nilai per unit output.
     */
    public function perUnit(float $total, float $outputQty, int $scale): float
    {
        if ($outputQty <= 0) {
            throw new InvalidArgumentException('Jumlah output harus lebih dari 0.');
        }

        return round($total / $outputQty, $scale);
    }

    /**
     * Hitung rincian per baris beserta total dan nilai per unit sebuah resep.
     *
     * @param array $materials [['quantity' => float, 'factor' => float, 'cost' => float]]
     * @param array $machines [['hours' => float, 'power_kw' => float, 'factor' => float, 'cost' => float]]
     *                        ('power_kwh' diterima sebagai nama lama untuk daya kW)
     * @return array{materials: array, machines: array, total_emission: float, total_cost: float, emission_per_unit: float, cost_per_unit: float}
     */
    public function calculateBom(array $materials, array $machines, float $outputQty): array
    {
        $materialLines = array_map(fn (array $item) => $this->materialLine(
            (float) ($item['quantity'] ?? 0),
            (float) ($item['factor'] ?? 0),
            (float) ($item['cost'] ?? 0),
        ), $materials);

        $machineLines = array_map(fn (array $item) => $this->machineLine(
            (float) ($item['hours'] ?? 0),
            (float) ($item['power_kw'] ?? $item['power_kwh'] ?? 0),
            (float) ($item['factor'] ?? 0),
            (float) ($item['cost'] ?? 0),
        ), $machines);

        $totalEmission = round(
            array_sum(array_column($materialLines, 'emission')) + array_sum(array_column($machineLines, 'emission')),
            self::EMISSION_SCALE
        );
        $totalCost = round(
            array_sum(array_column($materialLines, 'cost')) + array_sum(array_column($machineLines, 'cost')),
            self::COST_SCALE
        );

        return [
            'materials' => $materialLines,
            'machines' => $machineLines,
            'total_emission' => $totalEmission,
            'total_cost' => $totalCost,
            'emission_per_unit' => $this->perUnit($totalEmission, $outputQty, self::EMISSION_SCALE),
            'cost_per_unit' => $this->perUnit($totalCost, $outputQty, self::COST_SCALE),
        ];
    }

    /**
     * Hitung total emisi dan biaya untuk resep Green BoM per unit.
     *
     * @param array $materials Daftar bahan: [['quantity' => float, 'factor' => float, 'cost' => float]]
     * @param array $machines Daftar mesin: [['hours' => float, 'power_kwh' => float, 'factor' => float, 'cost' => float]]
     * @param float $outputQty Jumlah output unit (harus > 0)
     * @return array ['emission_per_unit' => float, 'cost_per_unit' => float, 'total_emission' => float, 'total_cost' => float]
     */
    public function calculateBomEmissions(array $materials, array $machines, float $outputQty = 1.0): array
    {
        $result = $this->calculateBom($materials, $machines, $outputQty);

        return [
            'emission_per_unit' => $result['emission_per_unit'],
            'cost_per_unit' => $result['cost_per_unit'],
            'total_emission' => $result['total_emission'],
            'total_cost' => $result['total_cost'],
        ];
    }

    /**
     * Hitung emisi aktual untuk Work Order yang selesai.
     *
     * @param array $actualMaterials
     * @param array $actualMachines
     * @param float $actualOutput
     * @return array
     */
    public function calculateWorkOrderActual(array $actualMaterials, array $actualMachines, float $actualOutput): array
    {
        return $this->calculateBomEmissions($actualMaterials, $actualMachines, $actualOutput);
    }

    private function assertNonNegative(array $values): void
    {
        foreach ($values as $label => $value) {
            if ($value < 0 || ! is_finite($value)) {
                throw new InvalidArgumentException("Nilai {$label} harus berupa angka dan tidak boleh negatif.");
            }
        }
    }
}
