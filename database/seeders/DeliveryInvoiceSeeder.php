<?php

namespace Database\Seeders;

use App\Models\Delivery;
use App\Models\SalesOrder;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InvoiceService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DeliveryInvoiceSeeder extends Seeder
{
    public function run(): void
    {
        if (! $this->requiredTablesExist()) {
            return;
        }

        $userId = User::query()->where('email', 'penjualan@ecofab.local')->value('id');
        $warehouseId = Schema::hasTable('warehouses')
            ? Warehouse::query()->where('code', 'GDG-UTM-01')->value('id')
            : null;

        $invoiceService = app(InvoiceService::class);

        $schedules = [
            [
                'so_number' => 'SO-20261201-001',
                'delivery_number' => 'SJ-20261202-001',
                'delivery_date' => '2026-12-02',
                'status' => 'delivered',
                'driver' => 'Budi Santoso',
                'vehicle_no' => 'B 9124 ECF',
                'issue_date' => '2026-12-02',
                'due_date' => '2026-12-16',
                'payment_status' => 'paid',
                'paid_at' => '2026-12-04',
            ],
            [
                'so_number' => 'SO-20261203-002',
                'delivery_number' => 'SJ-20261204-002',
                'delivery_date' => '2026-12-04',
                'status' => 'shipped',
                'driver' => 'Ahmad Fauzi',
                'vehicle_no' => 'D 8412 ECF',
                'issue_date' => '2026-12-04',
                'due_date' => '2026-12-18',
                'payment_status' => 'unpaid',
                'paid_at' => null,
            ],
        ];

        DB::transaction(function () use ($schedules, $warehouseId, $userId, $invoiceService): void {
            foreach ($schedules as $entry) {
                $salesOrder = SalesOrder::with('customer')
                    ->where('so_number', $entry['so_number'])
                    ->first();

                if (! $salesOrder) {
                    continue;
                }

                $delivery = Delivery::updateOrCreate(
                    ['delivery_number' => $entry['delivery_number']],
                    [
                        'sales_order_id' => $salesOrder->id,
                        'warehouse_id' => $warehouseId,
                        'delivery_date' => $entry['delivery_date'],
                        'status' => $entry['status'],
                        'ship_address' => $salesOrder->customer?->address,
                        'driver' => $entry['driver'],
                        'vehicle_no' => $entry['vehicle_no'],
                        'created_by' => $userId,
                    ]
                );

                $invoice = $invoiceService->createInvoice(
                    $salesOrder,
                    $delivery,
                    $entry['issue_date'],
                    $entry['due_date']
                );

                if ($entry['payment_status'] === 'paid') {
                    $invoiceService->updatePaymentStatus($invoice, 'paid', $entry['paid_at']);
                }
            }
        });
    }

    private function requiredTablesExist(): bool
    {
        return Schema::hasTable('sales_orders')
            && Schema::hasTable('deliveries')
            && Schema::hasTable('invoices');
    }
}
