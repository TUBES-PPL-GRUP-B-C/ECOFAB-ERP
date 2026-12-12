<?php

namespace App\Http\Requests\Gudang;

use Illuminate\Foundation\Http\FormRequest;

class StoreStockMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('gudang.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type'              => ['required', 'in:transfer,adjustment'],
            'material_id'       => ['required', 'exists:materials,id'],
            'notes'             => ['nullable', 'string', 'max:500'],
            'from_warehouse_id' => ['required_if:type,transfer', 'nullable', 'exists:warehouses,id', 'different:to_warehouse_id'],
            'to_warehouse_id'   => ['required_if:type,transfer', 'nullable', 'exists:warehouses,id'],
            'qty'               => ['required_if:type,transfer', 'nullable', 'numeric', 'min:0.01'],
            'warehouse_id'      => ['required_if:type,adjustment', 'nullable', 'exists:warehouses,id'],
            'actual_qty'        => ['required_if:type,adjustment', 'nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required'                 => 'Jenis mutasi stok wajib dipilih.',
            'type.in'                       => 'Jenis mutasi harus berupa transfer atau penyesuaian opname.',
            'material_id.required'          => 'Material wajib dipilih.',
            'material_id.exists'            => 'Material yang dipilih tidak ditemukan.',
            'from_warehouse_id.required_if' => 'Gudang asal wajib dipilih untuk mutasi transfer.',
            'from_warehouse_id.different'   => 'Gudang asal dan gudang tujuan tidak boleh sama.',
            'to_warehouse_id.required_if'   => 'Gudang tujuan wajib dipilih untuk mutasi transfer.',
            'qty.required_if'               => 'Kuantitas transfer wajib diisi.',
            'qty.min'                       => 'Kuantitas transfer minimal 0,01.',
            'warehouse_id.required_if'      => 'Lokasi gudang opname wajib dipilih.',
            'actual_qty.required_if'        => 'Jumlah fisik aktual wajib diisi.',
            'actual_qty.min'                => 'Jumlah fisik aktual tidak boleh negatif.',
        ];
    }
}
