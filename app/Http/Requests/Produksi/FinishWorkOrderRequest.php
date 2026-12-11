<?php

namespace App\Http\Requests\Produksi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinishWorkOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route middleware enforces produksi.view and wo.finish permissions.
        return true;
    }

    public function rules(): array
    {
        return [
            'actual_quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:999999999.99'],
            'actual_emission' => ['nullable', 'numeric', 'min:0', 'decimal:0,4', 'max:999999999.9999'],
            'waste_type' => ['nullable', 'string', 'max:100'],
            'waste_weight_kg' => ['nullable', 'required_with:waste_type', 'numeric', 'gt:0', 'decimal:0,3', 'max:999999999.999'],
            'waste_condition' => ['nullable', 'string', Rule::in(['Bagus', 'Kering', 'Campur'])],
        ];
    }

    public function attributes(): array
    {
        return [
            'actual_quantity' => 'kuantitas aktual',
            'actual_emission' => 'estimasi emisi aktual',
            'waste_type' => 'jenis limbah',
            'waste_weight_kg' => 'berat limbah',
            'waste_condition' => 'kondisi limbah',
        ];
    }
}
