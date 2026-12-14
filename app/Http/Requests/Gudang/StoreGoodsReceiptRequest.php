<?php

namespace App\Http\Requests\Gudang;

use Illuminate\Foundation\Http\FormRequest;

class StoreGoodsReceiptRequest extends FormRequest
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
            'grn_number'           => ['required', 'string', 'max:30', 'unique:goods_receipts,grn_number'],
            'warehouse_id'         => ['required', 'exists:warehouses,id'],
            'received_date'        => ['required', 'date'],
            'purchase_order_id'    => ['nullable', 'integer', 'min:1'],
            'notes'                => ['nullable', 'string', 'max:500'],
            'items'                => ['required', 'array', 'min:1'],
            'items.*.material_id'  => ['required', 'exists:materials,id'],
            'items.*.qty_received' => ['required', 'numeric', 'min:0.01'],
            'items.*.notes'        => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'grn_number.required'          => 'Nomor dokumen GRN wajib diisi.',
            'grn_number.unique'            => 'Nomor dokumen GRN sudah terdaftar.',
            'warehouse_id.required'        => 'Gudang penerima wajib dipilih.',
            'warehouse_id.exists'          => 'Gudang penerima tidak valid.',
            'received_date.required'       => 'Tanggal penerimaan wajib diisi.',
            'items.required'               => 'Minimal satu item bahan baku wajib ditambahkan.',
            'items.*.material_id.required' => 'Bahan baku pada setiap baris wajib dipilih.',
            'items.*.qty_received.required' => 'Kuantitas diterima pada setiap baris wajib diisi.',
            'items.*.qty_received.min'     => 'Kuantitas diterima harus lebih besar dari 0.',
        ];
    }
}
