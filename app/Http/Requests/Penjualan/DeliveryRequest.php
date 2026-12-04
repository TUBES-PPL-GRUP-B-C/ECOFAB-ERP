<?php

namespace App\Http\Requests\Penjualan;

use App\Models\Delivery;
use App\Models\Invoice;
use App\Models\SalesOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        if ($this->isMethod('POST')) {
            $dueRule = $this->filled('issue_date')
                ? 'after_or_equal:issue_date'
                : 'after_or_equal:delivery_date';

            return [
                'sales_order_id' => ['required', 'integer', 'exists:sales_orders,id'],
                'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
                'delivery_date' => ['required', 'date'],
                'status' => ['required', 'string', Rule::in(['draft', 'shipped', 'delivered'])],
                'ship_address' => ['required', 'string', 'max:1000'],
                'driver' => ['nullable', 'string', 'max:100'],
                'vehicle_no' => ['nullable', 'string', 'max:20'],
                'issue_date' => ['nullable', 'date'],
                'due_date' => ['nullable', 'date', $dueRule],
            ];
        }

        return [
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'delivery_date' => ['required', 'date'],
            'status' => ['required', 'string', Rule::in(array_keys(Delivery::STATUSES))],
            'ship_address' => ['required', 'string', 'max:1000'],
            'driver' => ['nullable', 'string', 'max:100'],
            'vehicle_no' => ['nullable', 'string', 'max:20'],
            'due_date' => ['nullable', 'date'],
            'payment_status' => ['nullable', 'string', Rule::in(array_keys(Invoice::PAYMENT_STATUSES))],
            'paid_at' => ['nullable', 'date'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        if (! $this->isMethod('POST')) {
            return;
        }

        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('sales_order_id')) {
                return;
            }

            $salesOrder = SalesOrder::find($this->input('sales_order_id'));

            if (! $salesOrder) {
                return;
            }

            if ($salesOrder->status !== 'confirmed') {
                $validator->errors()->add(
                    'sales_order_id',
                    'Hanya Sales Order berstatus Dikonfirmasi yang dapat dibuatkan pengiriman.'
                );

                return;
            }

            if ($salesOrder->hasActiveDelivery()) {
                $validator->errors()->add(
                    'sales_order_id',
                    'Sales Order ini sudah memiliki pengiriman aktif.'
                );
            }
        });
    }

    public function attributes(): array
    {
        return [
            'sales_order_id' => 'Sales Order',
            'warehouse_id' => 'gudang asal',
            'delivery_date' => 'tanggal kirim',
            'status' => 'status pengiriman',
            'ship_address' => 'alamat pengiriman',
            'driver' => 'nama sopir',
            'vehicle_no' => 'nomor kendaraan',
            'issue_date' => 'tanggal terbit invoice',
            'due_date' => 'jatuh tempo invoice',
            'payment_status' => 'status pembayaran',
            'paid_at' => 'tanggal bayar',
        ];
    }
}
