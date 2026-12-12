<?php

namespace App\Http\Requests\Gudang;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('gudang.update') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $materialId = $this->route('material');

        return [
            'sku'                => ['required', 'string', 'max:30', 'unique:materials,sku,' . $materialId],
            'name'               => ['required', 'string', 'max:150'],
            'category'           => ['required', 'string', 'max:50'],
            'unit'               => ['required', 'string', 'max:20'],
            'min_stock'          => ['required', 'numeric', 'min:0'],
            'unit_cost'          => ['required', 'numeric', 'min:0'],
            'emission_factor_id' => ['nullable', 'exists:emission_factors,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sku.required'              => 'SKU material wajib diisi.',
            'sku.unique'                => 'SKU material sudah digunakan oleh material lain.',
            'name.required'             => 'Nama material wajib diisi.',
            'category.required'         => 'Kategori material wajib diisi.',
            'unit.required'             => 'Satuan ukuran wajib diisi.',
            'min_stock.required'        => 'Batas stok minimum wajib diisi.',
            'min_stock.min'             => 'Batas stok minimum tidak boleh negatif.',
            'unit_cost.required'        => 'Biaya satuan standar wajib diisi.',
            'unit_cost.min'             => 'Biaya satuan standar tidak boleh negatif.',
            'emission_factor_id.exists' => 'Faktor emisi yang dipilih tidak ditemukan.',
        ];
    }
}
