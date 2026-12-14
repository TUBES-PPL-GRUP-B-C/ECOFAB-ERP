<?php

namespace App\Http\Requests\Gudang;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWarehouseRequest extends FormRequest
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
        $warehouseId = $this->route('gudang');

        return [
            'code'     => ['required', 'string', 'max:20', 'unique:warehouses,code,' . $warehouseId],
            'name'     => ['required', 'string', 'max:100'],
            'address'  => ['nullable', 'string', 'max:500'],
            'capacity' => ['nullable', 'numeric', 'min:0'],
            'status'   => ['required', 'in:active,inactive'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required'    => 'Kode gudang wajib diisi.',
            'code.unique'      => 'Kode gudang sudah digunakan oleh fasilitas lain.',
            'name.required'    => 'Nama gudang wajib diisi.',
            'capacity.numeric' => 'Kapasitas gudang harus berupa angka.',
            'capacity.min'     => 'Kapasitas gudang tidak boleh bernilai negatif.',
            'status.required'  => 'Status operasional gudang wajib dipilih.',
            'status.in'        => 'Status operasional harus aktif atau nonaktif.',
        ];
    }
}
