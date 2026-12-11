<?php

namespace App\Http\Requests\Produksi;

use App\Models\EmissionFactor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GreenBomRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route middleware enforces produksi.create / produksi.update.
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'output_qty' => ['required', 'numeric', 'gt:0', 'decimal:0,3', 'max:999999999.999'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'materials' => ['required', 'array', 'min:1'],
            'materials.*' => ['array'],
            'materials.*.material_name' => ['required', 'string', 'max:150'],
            'materials.*.emission_factor_id' => [
                'nullable',
                'integer',
                Rule::exists('emission_factors', 'id')->where('type', 'material'),
            ],
            'materials.*.quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,4', 'max:99999999.9999'],
            'materials.*.unit' => ['required', 'string', 'max:30'],
            'materials.*.unit_cost' => ['nullable', 'numeric', 'min:0', 'decimal:0,2', 'max:9999999999999.99'],
            'machines' => ['nullable', 'array'],
            'machines.*' => ['array'],
            'machines.*.machine_id' => ['required', 'integer', 'exists:machines,id'],
            'machines.*.hours' => ['required', 'numeric', 'gt:0', 'decimal:0,3', 'max:9999999.999'],
            'machines.*.rate_per_hour' => ['nullable', 'numeric', 'min:0', 'decimal:0,2', 'max:9999999999999.99'],
        ];

        // Produk dan versi hanya ditetapkan saat membuat; versi terbit tidak diubah.
        if (! $this->route('bom')) {
            $rules['product_id'] = ['required', 'integer', 'exists:products,id'];
            $rules['version'] = [
                'required',
                'string',
                'max:30',
                Rule::unique('green_boms', 'version')->where('product_id', $this->input('product_id')),
            ];
        }

        return $rules;
    }

    /**
     * Faktor emisi bahan bersatuan "kg CO2e per <satuan>", sehingga jumlah bahan
     * wajib memakai <satuan> yang sama agar hasil perkaliannya bermakna kg CO2e.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $materials = array_filter((array) $this->input('materials', []), 'is_array');
                $factorIds = array_unique(array_filter(array_column($materials, 'emission_factor_id')));

                if ($factorIds === []) {
                    return;
                }

                $factorUnits = EmissionFactor::whereIn('id', $factorIds)->pluck('unit', 'id');

                foreach ($materials as $index => $material) {
                    $factorUnit = $factorUnits[$material['emission_factor_id'] ?? null] ?? null;

                    if ($factorUnit === null || ! is_string($material['unit'] ?? null)) {
                        continue;
                    }

                    $expected = self::factorDenominator($factorUnit);

                    if (mb_strtolower(trim($material['unit'])) !== $expected) {
                        $validator->errors()->add(
                            "materials.{$index}.unit",
                            "Satuan bahan \"{$material['material_name']}\" harus {$expected} agar sesuai faktor emisi ({$factorUnit})."
                        );
                    }
                }
            },
        ];
    }

    /**
     * "kg CO2e/kg" -> "kg", "kg CO2e/liter" -> "liter", "kg" -> "kg".
     */
    public static function factorDenominator(string $factorUnit): string
    {
        $parts = explode('/', $factorUnit);

        return mb_strtolower(trim(end($parts)));
    }

    public function messages(): array
    {
        return [
            'materials.required' => 'Green BoM minimal memiliki satu bahan baku.',
            'materials.min' => 'Green BoM minimal memiliki satu bahan baku.',
            'materials.*.emission_factor_id.exists' => 'Faktor emisi bahan harus berjenis Material.',
            'version.unique' => 'Versi ini sudah dipakai untuk produk yang sama.',
        ];
    }

    public function attributes(): array
    {
        return [
            'product_id' => 'produk',
            'version' => 'versi BoM',
            'output_qty' => 'jumlah output per batch',
            'notes' => 'catatan',
            'materials.*.material_name' => 'nama bahan',
            'materials.*.emission_factor_id' => 'faktor emisi bahan',
            'materials.*.quantity' => 'jumlah bahan',
            'materials.*.unit' => 'satuan bahan',
            'materials.*.unit_cost' => 'biaya per satuan',
            'machines.*.machine_id' => 'mesin',
            'machines.*.hours' => 'lama pakai mesin',
            'machines.*.rate_per_hour' => 'tarif mesin per jam',
        ];
    }
}
