<?php

namespace App\Services;

use App\Models\Delivery;
use App\Models\Invoice;
use App\Models\SalesOrder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

/**
 * Service untuk pembuatan dan pencetakan faktur/invoice penjualan
 * dan surat jalan dalam format PDF (FR-21 / TR-07).
 */
class InvoiceService
{
    public function createInvoice(
        SalesOrder $salesOrder,
        ?Delivery $delivery = null,
        ?string $issueDate = null,
        ?string $dueDate = null
    ): Invoice {
        $existing = Invoice::query()
            ->where('sales_order_id', $salesOrder->id)
            ->lockForUpdate()
            ->first();

        if ($existing) {
            if ($existing->payment_status === 'cancelled') {
                $existing->update([
                    'delivery_id' => $delivery?->id ?? $existing->delivery_id,
                    'issue_date' => $issueDate ?? now()->toDateString(),
                    'due_date' => $dueDate,
                    'total_amount' => $salesOrder->total_amount,
                    'payment_status' => 'unpaid',
                    'paid_at' => null,
                ]);

                return $existing->fresh();
            }

            if ($delivery && $existing->delivery_id !== $delivery->id) {
                $existing->update(['delivery_id' => $delivery->id]);
            }

            return $existing;
        }

        return Invoice::create([
            'invoice_number' => Invoice::generateNumber(),
            'sales_order_id' => $salesOrder->id,
            'delivery_id' => $delivery?->id,
            'issue_date' => $issueDate ?? now()->toDateString(),
            'due_date' => $dueDate,
            'total_amount' => $salesOrder->total_amount,
            'payment_status' => 'unpaid',
            'created_by' => auth()->id() ?? $salesOrder->created_by,
        ]);
    }

    public function updatePaymentStatus(Invoice $invoice, string $status, ?string $paidAt = null): Invoice
    {
        $resolvedPaidAt = $status === 'paid'
            ? ($paidAt ?: now()->toDateString())
            : null;

        $invoice->update([
            'payment_status' => $status,
            'paid_at' => $resolvedPaidAt,
        ]);

        return $invoice->fresh();
    }

    public function generatePdf(Invoice $invoice): Response
    {
        $invoice->load(['salesOrder.customer', 'salesOrder.items', 'delivery']);

        $pdf = Pdf::loadView('penjualan.invoice_pdf', [
            'invoice' => $invoice,
            'title' => 'Faktur Penjualan ' . $invoice->invoice_number,
        ])->setPaper('a4');

        return $pdf->download("invoice-{$invoice->invoice_number}.pdf");
    }

    /**
     * Hasilkan PDF Faktur Penjualan berdasarkan ID Pengiriman atau ID Invoice.
     */
    public function generateInvoicePdf(int $deliveryId): Response
    {
        $invoice = Invoice::query()
            ->where('delivery_id', $deliveryId)
            ->orWhere('id', $deliveryId)
            ->firstOrFail();

        return $this->generatePdf($invoice);
    }

    /**
     * Hasilkan PDF Surat Jalan Pengiriman.
     */
    public function generateDeliveryNotePdf(Delivery|int $delivery): Response
    {
        $record = $delivery instanceof Delivery
            ? $delivery
            : Delivery::findOrFail($delivery);

        $record->load(['salesOrder.customer', 'salesOrder.items', 'warehouse', 'invoice']);

        $pdf = Pdf::loadView('penjualan.surat_jalan_pdf', [
            'delivery' => $record,
            'title' => 'Surat Jalan ' . $record->delivery_number,
        ])->setPaper('a4');

        return $pdf->download("surat-jalan-{$record->delivery_number}.pdf");
    }
}
