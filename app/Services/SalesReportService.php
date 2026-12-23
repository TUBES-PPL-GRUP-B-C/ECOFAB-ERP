<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Invoice;
use App\Models\SalesOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Service pelaporan ringkasan penjualan, filter transaksi, dan ekspor CSV (FR-19, FR-20, FR-21).
 */
class SalesReportService
{
    private const COL_CUSTOMER_NAME = 'Nama Customer';

    private const COL_SO_NUMBER = 'Nomor SO';

    private const CSV_CONTENT_TYPE = 'text/csv; charset=UTF-8';

    /**
     * Hitung ringkasan KPI modul penjualan secara keseluruhan.
     *
     * @return array{
     *     total_customers: int,
     *     total_sales_orders: int,
     *     confirmed_sales_orders: int,
     *     draft_sales_orders: int,
     *     total_sales_value: float,
     *     total_deliveries: int,
     *     unpaid_invoices: int,
     *     paid_invoice_value: float,
     *     unpaid_invoice_value: float
     * }
     */
    public function getSalesSummary(): array
    {
        return [
            'total_customers' => Customer::count(),
            'total_sales_orders' => SalesOrder::count(),
            'confirmed_sales_orders' => SalesOrder::where('status', 'confirmed')->count(),
            'draft_sales_orders' => SalesOrder::where('status', 'draft')->count(),
            'total_sales_value' => (float) SalesOrder::where('status', '!=', 'cancelled')->sum('total_amount'),
            'total_deliveries' => Delivery::count(),
            'unpaid_invoices' => Invoice::where('payment_status', 'unpaid')->count(),
            'paid_invoice_value' => (float) Invoice::where('payment_status', 'paid')->sum('total_amount'),
            'unpaid_invoice_value' => (float) Invoice::where('payment_status', 'unpaid')->sum('total_amount'),
        ];
    }

    /**
     * Hitung ringkasan transaksi dan tagihan untuk satu pelanggan.
     *
     * @return array{total_orders: int, confirmed_orders: int, total_spent: float, unpaid_invoices: int}
     */
    public function getCustomerSummary(Customer $customer): array
    {
        $unpaidInvoices = Invoice::query()
            ->whereHas('salesOrder', fn (Builder $query) => $query->where('customer_id', $customer->id))
            ->where('payment_status', 'unpaid')
            ->count();

        return [
            'total_orders' => $customer->salesOrders()->count(),
            'confirmed_orders' => $customer->salesOrders()->where('status', 'confirmed')->count(),
            'total_spent' => (float) $customer->salesOrders()->where('status', '!=', 'cancelled')->sum('total_amount'),
            'unpaid_invoices' => $unpaidInvoices,
        ];
    }

    /**
     * Susun query Customer sesuai pencarian beserta jumlah dan total belanja SO aktif.
     *
     * @return Builder<Customer>
     */
    public function buildCustomerQuery(Request $request): Builder
    {
        return Customer::search($request->cari, ['code', 'name', 'phone', 'email', 'address'])
            ->withCount('salesOrders')
            ->withSum(
                ['salesOrders as active_sales_sum' => fn (Builder $query) => $query->where('status', '!=', 'cancelled')],
                'total_amount'
            )
            ->orderBy('code');
    }

    /**
     * Susun query Sales Order sesuai pencarian, filter status/customer, dan rentang tanggal.
     *
     * @return Builder<SalesOrder>
     */
    public function buildSalesOrderQuery(Request $request): Builder
    {
        $query = SalesOrder::search($request->cari, ['so_number', 'notes', 'customer.name', 'customer.code'])
            ->filter($request->only(['status', 'customer_id']));

        return $this->applyDateRange($query, $request, 'order_date')
            ->with('customer')
            ->withCount('items')
            ->orderByDesc('order_date')
            ->orderByDesc('id');
    }

    /**
     * Susun query Pengiriman & Invoice sesuai pencarian, filter status kirim/bayar, dan rentang tanggal.
     *
     * @return Builder<Delivery>
     */
    public function buildDeliveryQuery(Request $request): Builder
    {
        $query = Delivery::query()
            ->when($request->filled('cari'), function (Builder $query) use ($request): void {
                $term = trim((string) $request->cari);

                $query->where(function (Builder $subQuery) use ($term): void {
                    $subQuery->where('delivery_number', 'LIKE', "%{$term}%")
                        ->orWhere('driver', 'LIKE', "%{$term}%")
                        ->orWhere('vehicle_no', 'LIKE', "%{$term}%")
                        ->orWhere('ship_address', 'LIKE', "%{$term}%")
                        ->orWhereHas('salesOrder', function (Builder $soQuery) use ($term): void {
                            $soQuery->where('so_number', 'LIKE', "%{$term}%")
                                ->orWhereHas('customer', function (Builder $custQuery) use ($term): void {
                                    $custQuery->where('name', 'LIKE', "%{$term}%")
                                        ->orWhere('code', 'LIKE', "%{$term}%");
                                });
                        })
                        ->orWhereHas('invoice', function (Builder $invQuery) use ($term): void {
                            $invQuery->where('invoice_number', 'LIKE', "%{$term}%");
                        });
                });
            })
            ->filter($request->only(['status']))
            ->when($request->filled('payment_status'), function (Builder $query) use ($request): void {
                $query->whereHas('invoice', function (Builder $invoiceQuery) use ($request): void {
                    $invoiceQuery->where('payment_status', $request->payment_status);
                });
            });

        return $this->applyDateRange($query, $request, 'delivery_date')
            ->with(['salesOrder.customer', 'warehouse', 'invoice'])
            ->orderByDesc('delivery_date')
            ->orderByDesc('id');
    }

    /**
     * Ekspor daftar Customer terfilter ke file CSV.
     */
    public function exportCustomersCsv(Request $request): StreamedResponse
    {
        $customers = $this->buildCustomerQuery($request)->get();
        $filename = 'laporan-customer-' . now()->format('Ymd-His') . '.csv';

        return $this->streamCsv(
            $filename,
            [
                'Kode Customer',
                self::COL_CUSTOMER_NAME,
                'Telepon',
                'Email',
                'Alamat',
                'Jumlah SO',
                'Total Belanja Aktif (Rp)',
            ],
            $customers,
            static fn (Customer $customer): array => [
                $customer->code,
                $customer->name,
                $customer->phone ?? '-',
                $customer->email ?? '-',
                $customer->address ?? '-',
                $customer->sales_orders_count ?? 0,
                (float) ($customer->active_sales_sum ?? 0),
            ]
        );
    }

    /**
     * Ekspor daftar Sales Order terfilter ke file CSV.
     */
    public function exportSalesOrdersCsv(Request $request): StreamedResponse
    {
        $salesOrders = $this->buildSalesOrderQuery($request)->get();
        $filename = 'laporan-sales-order-' . now()->format('Ymd-His') . '.csv';

        return $this->streamCsv(
            $filename,
            [
                self::COL_SO_NUMBER,
                'Tanggal Order',
                'Kode Customer',
                self::COL_CUSTOMER_NAME,
                'Jumlah Item',
                'Total Nilai (Rp)',
                'Status',
                'Catatan',
            ],
            $salesOrders,
            fn (SalesOrder $so): array => [
                $so->so_number,
                $this->formatDate($so->order_date),
                $so->customer?->code ?? '-',
                $so->customer?->name ?? '-',
                $so->items_count ?? 0,
                $so->total_amount,
                $so->status_label,
                $so->notes ?? '-',
            ]
        );
    }

    /**
     * Ekspor daftar Pengiriman & Invoice terfilter ke file CSV.
     */
    public function exportDeliveriesCsv(Request $request): StreamedResponse
    {
        $deliveries = $this->buildDeliveryQuery($request)->get();
        $filename = 'laporan-pengiriman-invoice-' . now()->format('Ymd-His') . '.csv';

        return $this->streamCsv(
            $filename,
            [
                'No. Surat Jalan',
                self::COL_SO_NUMBER,
                self::COL_CUSTOMER_NAME,
                'Gudang',
                'Tanggal Kirim',
                'Status Kirim',
                'Sopir',
                'No. Kendaraan',
                'No. Invoice',
                'Status Bayar',
                'Tanggal Bayar',
                'Total Tagihan (Rp)',
            ],
            $deliveries,
            fn (Delivery $delivery): array => [
                $delivery->delivery_number,
                $delivery->salesOrder?->so_number ?? '-',
                $delivery->salesOrder?->customer?->name ?? '-',
                $delivery->warehouse?->name ?? '-',
                $this->formatDate($delivery->delivery_date),
                $delivery->status_label,
                $delivery->driver ?? '-',
                $delivery->vehicle_no ?? '-',
                $delivery->invoice?->invoice_number ?? '-',
                $delivery->invoice?->payment_status_label ?? '-',
                $this->formatDate($delivery->invoice?->paid_at),
                $delivery->invoice?->total_amount ?? $delivery->salesOrder?->total_amount ?? 0,
            ]
        );
    }

    private function applyDateRange(Builder $query, Request $request, string $column): Builder
    {
        return $query
            ->when(
                $request->filled('tanggal_dari'),
                fn (Builder $q) => $q->whereDate($column, '>=', (string) $request->input('tanggal_dari'))
            )
            ->when(
                $request->filled('tanggal_sampai'),
                fn (Builder $q) => $q->whereDate($column, '<=', (string) $request->input('tanggal_sampai'))
            );
    }

    private function formatDate(mixed $date): string
    {
        return $date instanceof \DateTimeInterface ? $date->format('Y-m-d') : '-';
    }

    /**
     * @param array<int, string> $headers
     * @param iterable<int, mixed> $rows
     */
    private function streamCsv(string $filename, array $headers, iterable $rows, callable $mapper): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows, $mapper): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, $mapper($row));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => self::CSV_CONTENT_TYPE,
        ]);
    }
}
