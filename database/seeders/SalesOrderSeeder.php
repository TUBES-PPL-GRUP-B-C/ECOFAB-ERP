<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SalesOrderSeeder extends Seeder
{
    public function run(): void
    {
        if (! $this->requiredTablesExist()) {
            return;
        }

        $userId = User::query()->where('email', 'penjualan@ecofab.local')->value('id');
        $customers = Customer::query()
            ->whereIn('code', ['CUST-001', 'CUST-002', 'CUST-003', 'CUST-004'])
            ->get()
            ->keyBy('code');

        $products = Schema::hasTable('products')
            ? Product::query()
                ->whereIn('sku', ['PRD-KRS-ROTAN', 'PRD-MJA-JATI', 'PRD-RAK-BAMBU'])
                ->get()
                ->keyBy('sku')
            : collect();

        $orders = [
            [
                'so_number' => 'SO-20261201-001',
                'customer_code' => 'CUST-001',
                'order_date' => '2026-12-01',
                'status' => 'confirmed',
                'notes' => 'Pesanan set ruang tamu rotan & meja jati untuk showroom Kemang.',
                'items' => [
                    ['sku' => 'PRD-KRS-ROTAN', 'product_name' => 'Kursi Rotan Ramah Lingkungan', 'qty' => 4, 'unit_price' => 850000],
                    ['sku' => 'PRD-MJA-JATI', 'product_name' => 'Meja Kopi Jati FSC', 'qty' => 2, 'unit_price' => 1250000],
                ],
            ],
            [
                'so_number' => 'SO-20261203-002',
                'customer_code' => 'CUST-002',
                'order_date' => '2026-12-03',
                'status' => 'confirmed',
                'notes' => 'Pengadaan rak bambu dan kursi rotan untuk galeri Bandung.',
                'items' => [
                    ['sku' => 'PRD-RAK-BAMBU', 'product_name' => 'Rak Buku Bambu Laminasi', 'qty' => 6, 'unit_price' => 650000],
                    ['sku' => 'PRD-KRS-ROTAN', 'product_name' => 'Kursi Rotan Ramah Lingkungan', 'qty' => 2, 'unit_price' => 850000],
                ],
            ],
            [
                'so_number' => 'SO-20261205-003',
                'customer_code' => 'CUST-003',
                'order_date' => '2026-12-05',
                'status' => 'confirmed',
                'notes' => 'Pesanan siap kirim untuk perluasan vila Ubud.',
                'items' => [
                    ['sku' => 'PRD-MJA-JATI', 'product_name' => 'Meja Kopi Jati FSC', 'qty' => 3, 'unit_price' => 1250000],
                    ['sku' => 'PRD-RAK-BAMBU', 'product_name' => 'Rak Buku Bambu Laminasi', 'qty' => 4, 'unit_price' => 650000],
                ],
            ],
            [
                'so_number' => 'SO-20261206-004',
                'customer_code' => 'CUST-004',
                'order_date' => '2026-12-06',
                'status' => 'draft',
                'notes' => 'Draft penawaran paket furnitur display Cirebon.',
                'items' => [
                    ['sku' => 'PRD-KRS-ROTAN', 'product_name' => 'Kursi Rotan Ramah Lingkungan', 'qty' => 3, 'unit_price' => 850000],
                    ['sku' => 'PRD-RAK-BAMBU', 'product_name' => 'Rak Buku Bambu Laminasi', 'qty' => 2, 'unit_price' => 650000],
                ],
            ],
        ];

        DB::transaction(function () use ($orders, $customers, $products, $userId): void {
            foreach ($orders as $orderData) {
                $customer = $customers->get($orderData['customer_code']);
                if (! $customer) {
                    continue;
                }

                $items = collect($orderData['items'])->map(function (array $item) use ($products): array {
                    $product = $products->get($item['sku']);
                    $qty = (float) $item['qty'];
                    $unitPrice = (float) ($product?->selling_price ?? $item['unit_price']);

                    return [
                        'product_id' => $product?->id,
                        'product_name' => $product?->name ?? $item['product_name'],
                        'qty' => $qty,
                        'unit_price' => $unitPrice,
                        'subtotal' => round($qty * $unitPrice, 2),
                    ];
                });

                $totalAmount = round((float) $items->sum('subtotal'), 2);

                $salesOrder = SalesOrder::updateOrCreate(
                    ['so_number' => $orderData['so_number']],
                    [
                        'customer_id' => $customer->id,
                        'order_date' => $orderData['order_date'],
                        'status' => $orderData['status'],
                        'total_amount' => $totalAmount,
                        'notes' => $orderData['notes'],
                        'created_by' => $userId,
                    ]
                );

                $salesOrder->items()->delete();
                foreach ($items as $itemData) {
                    SalesOrderItem::create([
                        'sales_order_id' => $salesOrder->id,
                        ...$itemData,
                    ]);
                }
            }
        });
    }

    private function requiredTablesExist(): bool
    {
        return Schema::hasTable('customers')
            && Schema::hasTable('sales_orders')
            && Schema::hasTable('sales_order_items');
    }
}
