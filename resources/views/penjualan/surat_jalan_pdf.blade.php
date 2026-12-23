<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'Surat Jalan Pengiriman' }}</title>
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
        .total-row td { background: #f8fafc; font-weight: bold; font-size: 12px; color: #0f5132; }
        table.sign { width: 100%; margin-top: 36px; border-collapse: collapse; }
        table.sign td { width: 33.3%; text-align: center; vertical-align: top; padding-top: 8px; }
        .sign-line { margin-top: 56px; border-top: 1px solid #64748b; width: 75%; margin-left: auto; margin-right: auto; padding-top: 4px; font-size: 11px; }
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
                    SURAT JALAN PENGIRIMAN<br>
                    <span style="font-size: 12px; font-weight: normal;">{{ $delivery->delivery_number }}</span>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta">
        <tr>
            <td style="width: 55%; padding-right: 16px;">
                <div class="label">Tujuan Pengiriman</div>
                <div><strong>{{ $delivery->salesOrder?->customer?->name ?? '-' }}</strong></div>
                <div>{{ $delivery->ship_address ?: ($delivery->salesOrder?->customer?->address ?? '-') }}</div>
                @if ($delivery->salesOrder?->customer?->phone)
                    <div>Telp: {{ $delivery->salesOrder->customer->phone }}</div>
                @endif
            </td>
            <td style="width: 45%;">
                <div class="label">Informasi Pengiriman</div>
                <div>No. Surat Jalan: <strong>{{ $delivery->delivery_number }}</strong></div>
                <div>Tanggal Kirim: {{ format_tanggal($delivery->delivery_date) }}</div>
                <div>Status: <strong>{{ $delivery->status_label }}</strong></div>
                <div>No. Sales Order: {{ $delivery->salesOrder?->so_number ?? '-' }}</div>
                @if ($delivery->invoice)
                    <div>No. Invoice: <strong>{{ $delivery->invoice->invoice_number }}</strong></div>
                @endif
                <div>Gudang Asal: {{ $delivery->warehouse?->name ?? 'Semua Gudang' }}</div>
                <div>Sopir: {{ $delivery->driver ?: '-' }}</div>
                <div>No. Kendaraan: {{ $delivery->vehicle_no ?: '-' }}</div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th class="center" style="width: 8%;">No</th>
                <th style="width: 72%;">Nama Produk</th>
                <th class="right" style="width: 20%;">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @php
                $deliveryItems = $delivery->salesOrder?->items ?? collect();
            @endphp
            @foreach ($deliveryItems as $index => $item)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $item->product_name }}</td>
                    <td class="right">{{ format_angka($item->qty, 3) }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="2" class="right">Total ({{ $deliveryItems->count() }} jenis produk)</td>
                <td class="right">{{ format_angka((float) $deliveryItems->sum('qty'), 3) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="sign">
        <tr>
            <td>
                <div>Bagian Gudang / Pengirim</div>
                <div class="sign-line">( .............................. )</div>
            </td>
            <td>
                <div>Pengemudi</div>
                <div class="sign-line">{{ $delivery->driver ?: '( .............................. )' }}</div>
            </td>
            <td>
                <div>Penerima Barang</div>
                <div class="sign-line">( .............................. )</div>
            </td>
        </tr>
    </table>
</body>
</html>
