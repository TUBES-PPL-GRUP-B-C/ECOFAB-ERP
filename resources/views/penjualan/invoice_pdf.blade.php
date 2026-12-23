<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'Faktur Penjualan' }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #1e293b; margin: 24px; }
        .header { border-bottom: 2px solid #0f5132; padding-bottom: 12px; margin-bottom: 18px; }
        .brand { font-size: 18px; font-weight: bold; color: #0f5132; }
        .subbrand { font-size: 10px; color: #64748b; }
        .doc-title { font-size: 16px; font-weight: bold; text-align: right; color: #0f172a; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        table.meta td { vertical-align: top; padding: 3px 0; }
        .label { color: #64748b; font-size: 10px; text-transform: uppercase; font-weight: bold; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.items th { background: #f1f5f9; color: #334155; font-size: 10px; text-transform: uppercase; padding: 8px; border: 1px solid #cbd5e1; text-align: left; }
        table.items td { padding: 8px; border: 1px solid #cbd5e1; }
        .right { text-align: right !important; }
        .center { text-align: center !important; }
        .total-row td { background: #f8fafc; font-weight: bold; font-size: 13px; color: #0f5132; }
        .status-pill { display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 10px; font-weight: bold; }
        .status-paid { background: #dcfce7; color: #166534; }
        .status-unpaid { background: #fef3c7; color: #92400e; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        .footer { margin-top: 28px; font-size: 10px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <table style="width: 100%;">
            <tr>
                <td>
                    <div class="brand">EcoFab Sirkular ERP</div>
                    <div class="subbrand">Manufaktur Sirkular Berkelanjutan &bull; Unit II Cirebon Barat, Jawa Barat</div>
                </td>
                <td class="doc-title">
                    FAKTUR PENJUALAN / INVOICE<br>
                    <span style="font-size: 12px; font-weight: normal;">{{ $invoice->invoice_number }}</span>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta">
        <tr>
            <td style="width: 55%; padding-right: 16px;">
                <div class="label">Ditagihkan Kepada</div>
                <div><strong>{{ $invoice->salesOrder?->customer?->name ?? '-' }}</strong></div>
                @if ($invoice->salesOrder?->customer?->code)
                    <div>Kode: {{ $invoice->salesOrder->customer->code }}</div>
                @endif
                @if ($invoice->salesOrder?->customer?->address)
                    <div>{{ $invoice->salesOrder->customer->address }}</div>
                @endif
                @if ($invoice->salesOrder?->customer?->phone)
                    <div>Telp: {{ $invoice->salesOrder->customer->phone }}</div>
                @endif
                @if ($invoice->salesOrder?->customer?->email)
                    <div>Email: {{ $invoice->salesOrder->customer->email }}</div>
                @endif
            </td>
            <td style="width: 45%;">
                <div class="label">Detail Dokumen</div>
                <div>No. Invoice: <strong>{{ $invoice->invoice_number }}</strong></div>
                <div>Tanggal Terbit: {{ format_tanggal($invoice->issue_date) }}</div>
                <div>Jatuh Tempo: {{ format_tanggal($invoice->due_date) }}</div>
                <div>Status Pembayaran:
                    @php
                        $statusClass = match ($invoice->payment_status) {
                            'paid' => 'status-paid',
                            'cancelled' => 'status-cancelled',
                            default => 'status-unpaid',
                        };
                    @endphp
                    <span class="status-pill {{ $statusClass }}">{{ $invoice->payment_status_label }}</span>
                </div>
                @if ($invoice->paid_at)
                    <div>Tanggal Bayar: <strong>{{ format_tanggal($invoice->paid_at) }}</strong></div>
                @endif
                <div>No. Sales Order: {{ $invoice->salesOrder?->so_number ?? '-' }}</div>
                <div>No. Surat Jalan: {{ $invoice->delivery?->delivery_number ?? '-' }}</div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th class="center" style="width: 6%;">No</th>
                <th style="width: 42%;">Nama Produk</th>
                <th class="right" style="width: 14%;">Jumlah</th>
                <th class="right" style="width: 19%;">Harga Satuan</th>
                <th class="right" style="width: 19%;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->salesOrder?->items ?? [] as $index => $item)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $item->product_name }}</td>
                    <td class="right">{{ format_angka($item->qty, 3) }}</td>
                    <td class="right">{{ format_rupiah($item->unit_price) }}</td>
                    <td class="right">{{ format_rupiah($item->subtotal) }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="4" class="right">TOTAL</td>
                <td class="right">{{ format_rupiah($invoice->total_amount) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini dicetak dari sistem internal EcoFab ERP berdasarkan data transaksi yang tercatat di server. Dicetak pada {{ now()->format('d/m/Y H:i') }}.
    </div>
</body>
</html>
