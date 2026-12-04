<?php

namespace App\Http\Controllers\Penjualan;

use App\Contracts\ProductStockDispatcher;
use App\Http\Controllers\Controller;
use App\Http\Requests\Penjualan\DeliveryRequest;
use App\Models\Delivery;
use App\Models\Invoice;
use App\Models\SalesOrder;
use App\Models\Warehouse;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    public function __construct(
        private readonly ProductStockDispatcher $stockDispatcher,
        private readonly InvoiceService $invoiceService,
    ) {
    }

    public function index(Request $request): View
    {
        $deliveries = Delivery::query()
            ->when($request->filled('cari'), function ($query) use ($request) {
                $term = trim((string) $request->cari);

                $query->where(function ($subQuery) use ($term) {
                    $subQuery->where('delivery_number', 'LIKE', "%{$term}%")
                        ->orWhere('driver', 'LIKE', "%{$term}%")
                        ->orWhere('vehicle_no', 'LIKE', "%{$term}%")
                        ->orWhere('ship_address', 'LIKE', "%{$term}%")
                        ->orWhereHas('salesOrder', function ($soQuery) use ($term) {
                            $soQuery->where('so_number', 'LIKE', "%{$term}%")
                                ->orWhereHas('customer', function ($custQuery) use ($term) {
                                    $custQuery->where('name', 'LIKE', "%{$term}%")
                                        ->orWhere('code', 'LIKE', "%{$term}%");
                                });
                        })
                        ->orWhereHas('invoice', function ($invQuery) use ($term) {
                            $invQuery->where('invoice_number', 'LIKE', "%{$term}%");
                        });
                });
            })
            ->filter($request->only(['status']))
            ->when($request->filled('payment_status'), function ($query) use ($request) {
                $query->whereHas('invoice', function ($invoiceQuery) use ($request) {
                    $invoiceQuery->where('payment_status', $request->payment_status);
                });
            })
            ->with(['salesOrder.customer', 'warehouse', 'invoice'])
            ->orderByDesc('delivery_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('penjualan.pengiriman.index', compact('deliveries'));
    }

    public function create(Request $request): View
    {
        $salesOrders = SalesOrder::query()
            ->with('customer')
            ->where('status', 'confirmed')
            ->whereDoesntHave('deliveries', function ($query) {
                $query->where('status', '!=', 'cancelled');
            })
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->get();

        $warehouses = Warehouse::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return view('penjualan.pengiriman.create', [
            'salesOrders' => $salesOrders,
            'warehouses' => $warehouses,
            'deliveryNumber' => Delivery::generateNumber(),
            'selectedSalesOrderId' => $request->integer('sales_order_id') ?: null,
            'stockIntegrated' => $this->stockDispatcher->isIntegrated(),
        ]);
    }

    public function store(DeliveryRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $delivery = DB::transaction(function () use ($validated) {
            $salesOrder = SalesOrder::query()
                ->lockForUpdate()
                ->findOrFail($validated['sales_order_id']);

            if ($salesOrder->status !== 'confirmed') {
                throw ValidationException::withMessages([
                    'sales_order_id' => 'Hanya Sales Order berstatus Dikonfirmasi yang dapat dibuatkan pengiriman.',
                ]);
            }

            if ($salesOrder->hasActiveDelivery()) {
                throw ValidationException::withMessages([
                    'sales_order_id' => 'Sales Order ini sudah memiliki pengiriman aktif.',
                ]);
            }

            $delivery = Delivery::create([
                'delivery_number' => Delivery::generateNumber(),
                'sales_order_id' => $salesOrder->id,
                'warehouse_id' => $validated['warehouse_id'] ?? null,
                'delivery_date' => $validated['delivery_date'],
                'status' => $validated['status'],
                'ship_address' => $validated['ship_address'],
                'driver' => $validated['driver'] ?? null,
                'vehicle_no' => $validated['vehicle_no'] ?? null,
                'created_by' => auth()->id(),
            ]);

            if ($delivery->requiresStockDeduction()) {
                $this->stockDispatcher->deductForDelivery($delivery);
            }

            $this->invoiceService->createInvoice(
                $salesOrder,
                $delivery,
                $validated['issue_date'] ?? $validated['delivery_date'],
                $validated['due_date'] ?? null
            );

            return $delivery;
        });

        return redirect()
            ->route('penjualan.pengiriman.show', $delivery)
            ->with('success', "Surat Jalan {$delivery->delivery_number} dan Invoice berhasil dibuat.");
    }

    public function show(Delivery $pengiriman): View
    {
        $pengiriman->load(['salesOrder.customer', 'salesOrder.items', 'warehouse', 'invoice', 'creator']);

        return view('penjualan.pengiriman.show', ['delivery' => $pengiriman]);
    }

    public function edit(Delivery $pengiriman): View|RedirectResponse
    {
        if (! $pengiriman->isEditable()) {
            return redirect()
                ->route('penjualan.pengiriman.show', $pengiriman)
                ->with('error', 'Pengiriman berstatus Terkirim atau Dibatalkan tidak dapat diubah.');
        }

        $pengiriman->load(['salesOrder.customer', 'invoice']);

        $warehouses = Warehouse::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return view('penjualan.pengiriman.edit', [
            'delivery' => $pengiriman,
            'warehouses' => $warehouses,
            'stockIntegrated' => $this->stockDispatcher->isIntegrated(),
        ]);
    }

    public function update(DeliveryRequest $request, Delivery $pengiriman): RedirectResponse
    {
        $validated = $request->validated();

        return DB::transaction(function () use ($pengiriman, $validated) {
            $locked = Delivery::query()->lockForUpdate()->findOrFail($pengiriman->id);

            if (! $locked->isEditable()) {
                return redirect()
                    ->route('penjualan.pengiriman.show', $locked)
                    ->with('error', 'Pengiriman berstatus Terkirim atau Dibatalkan tidak dapat diubah.');
            }

            if ($locked->status === 'shipped' && $validated['status'] === 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Pengiriman yang sudah dikirim tidak dapat dikembalikan ke Draft.',
                ]);
            }

            $locked->update([
                'warehouse_id' => $locked->stock_deducted_at !== null
                    ? $locked->warehouse_id
                    : ($validated['warehouse_id'] ?? null),
                'delivery_date' => $validated['delivery_date'],
                'status' => $validated['status'],
                'ship_address' => $validated['ship_address'],
                'driver' => $validated['driver'] ?? null,
                'vehicle_no' => $validated['vehicle_no'] ?? null,
            ]);

            if ($locked->requiresStockDeduction()) {
                $this->stockDispatcher->deductForDelivery($locked);
            } elseif ($locked->status === 'cancelled') {
                $this->stockDispatcher->restoreForDelivery($locked);
            }

            $invoice = $locked->invoice()->lockForUpdate()->first();

            if ($invoice) {
                if ($locked->status === 'cancelled') {
                    if ($invoice->payment_status !== 'paid') {
                        $this->invoiceService->updatePaymentStatus($invoice, 'cancelled');
                    }
                } else {
                    if (array_key_exists('due_date', $validated)) {
                        $invoice->update(['due_date' => $validated['due_date']]);
                    }

                    if (filled($validated['payment_status'] ?? null)) {
                        $this->invoiceService->updatePaymentStatus(
                            $invoice,
                            $validated['payment_status'],
                            $validated['paid_at'] ?? null
                        );
                    }
                }
            }

            return redirect()
                ->route('penjualan.pengiriman.show', $locked)
                ->with('success', "Pengiriman {$locked->delivery_number} berhasil diperbarui.");
        });
    }

    public function destroy(Delivery $pengiriman): RedirectResponse
    {
        return DB::transaction(function () use ($pengiriman) {
            $locked = Delivery::query()
                ->with('invoice')
                ->lockForUpdate()
                ->findOrFail($pengiriman->id);

            if (! $locked->isDeletable()) {
                return redirect()
                    ->route('penjualan.pengiriman.index')
                    ->with('error', 'Pengiriman yang sudah memotong stok, berstatus Terkirim, atau memiliki invoice lunas tidak dapat dihapus.');
            }

            $number = $locked->delivery_number;

            if ($locked->invoice) {
                $locked->invoice->delete();
            }

            $locked->delete();

            return redirect()
                ->route('penjualan.pengiriman.index')
                ->with('success', "Pengiriman {$number} berhasil dihapus.");
        });
    }

    public function printInvoice(Invoice $invoice): Response
    {
        return $this->invoiceService->generatePdf($invoice);
    }

    public function printDeliveryNote(Delivery $pengiriman): Response
    {
        return $this->invoiceService->generateDeliveryNotePdf($pengiriman);
    }
}
