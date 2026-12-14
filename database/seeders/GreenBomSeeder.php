<?php

namespace Database\Seeders;

use App\Models\EmissionFactor;
use App\Models\Machine;
use App\Models\Product;
use App\Services\GreenBomService;
use Illuminate\Database\Seeder;

/**
 * Data contoh Green BoM. Emisi dan biaya dihitung lewat GreenBomService
 * (CarbonCalculatorService), bukan diisi manual. Harga bahan dan tarif mesin
 * adalah nilai contoh karena tarif resmi belum ditetapkan.
 */
class GreenBomSeeder extends Seeder
{
    public function run(GreenBomService $greenBoms): void
    {
        $factor = fn (string $name): ?int => EmissionFactor::where('name', $name)->value('id');
        $machine = fn (string $code): ?int => Machine::where('code', $code)->value('id');

        $recipes = [
            'PRD-KRS-ROTAN' => [
                'output_qty' => 4,
                'notes' => 'Resep contoh untuk 4 kursi per batch.',
                'materials' => [
                    ['material_name' => 'Rotan Alam Terbarukan', 'emission_factor_id' => $factor('Rotan Alam Terbarukan'), 'quantity' => 6, 'unit' => 'kg', 'unit_cost' => 45000],
                    ['material_name' => 'Kayu Jati Bersertifikat FSC', 'emission_factor_id' => $factor('Kayu Jati Bersertifikat FSC'), 'quantity' => 8, 'unit' => 'kg', 'unit_cost' => 60000],
                    ['material_name' => 'Lem Berbasis Air', 'emission_factor_id' => $factor('Lem Berbasis Air Ramah Lingkungan (Waterbased)'), 'quantity' => 0.5, 'unit' => 'liter', 'unit_cost' => 80000],
                ],
                'machines' => [
                    ['machine_id' => $machine('MSN-SAW-01'), 'hours' => 2, 'rate_per_hour' => 25000],
                    ['machine_id' => $machine('MSN-SND-01'), 'hours' => 1.5, 'rate_per_hour' => 10000],
                ],
                'next_version' => 'v1.1',
            ],
            'PRD-MJA-JATI' => [
                'output_qty' => 2,
                'notes' => 'Resep contoh untuk 2 meja per batch.',
                'materials' => [
                    ['material_name' => 'Kayu Jati Bersertifikat FSC', 'emission_factor_id' => $factor('Kayu Jati Bersertifikat FSC'), 'quantity' => 20, 'unit' => 'kg', 'unit_cost' => 60000],
                    ['material_name' => 'Paku Baja Anti Karat', 'emission_factor_id' => $factor('Paku Baja Standar Anti Karat'), 'quantity' => 0.4, 'unit' => 'kg', 'unit_cost' => 35000],
                    ['material_name' => 'Lem Berbasis Air', 'emission_factor_id' => $factor('Lem Berbasis Air Ramah Lingkungan (Waterbased)'), 'quantity' => 0.3, 'unit' => 'liter', 'unit_cost' => 80000],
                ],
                'machines' => [
                    ['machine_id' => $machine('MSN-SAW-01'), 'hours' => 3, 'rate_per_hour' => 25000],
                    ['machine_id' => $machine('MSN-SND-01'), 'hours' => 2, 'rate_per_hour' => 10000],
                ],
            ],
            'PRD-RAK-BAMBU' => [
                'output_qty' => 5,
                'notes' => 'Resep contoh untuk 5 rak per batch.',
                'materials' => [
                    ['material_name' => 'Bambu Laminasi', 'emission_factor_id' => $factor('Bambu Laminasi'), 'quantity' => 30, 'unit' => 'kg', 'unit_cost' => 25000],
                    ['material_name' => 'Lem Berbasis Air', 'emission_factor_id' => $factor('Lem Berbasis Air Ramah Lingkungan (Waterbased)'), 'quantity' => 1, 'unit' => 'liter', 'unit_cost' => 80000],
                ],
                'machines' => [
                    ['machine_id' => $machine('MSN-SAW-01'), 'hours' => 2.5, 'rate_per_hour' => 25000],
                ],
            ],
        ];

        foreach ($recipes as $sku => $recipe) {
            $product = Product::where('sku', $sku)->first();

            if (! $product || $product->greenBoms()->where('version', 'v1.0')->exists()) {
                continue;
            }

            $recipe['materials'] = array_values(array_filter(
                $recipe['materials'],
                fn (array $line): bool => $line['emission_factor_id'] !== null
            ));
            $recipe['machines'] = array_values(array_filter(
                $recipe['machines'],
                fn (array $line): bool => $line['machine_id'] !== null
            ));

            if ($recipe['materials'] === []) {
                continue;
            }

            $bom = $greenBoms->create([
                'product_id' => $product->id,
                'version' => 'v1.0',
                'output_qty' => $recipe['output_qty'],
                'notes' => $recipe['notes'],
                'materials' => $recipe['materials'],
                'machines' => $recipe['machines'],
            ]);

            if (isset($recipe['next_version'])) {
                $greenBoms->createVersion($bom, $recipe['next_version']);
            }
        }
    }
}
