<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Penerimaan Barang - {{ $receipt->grn_number }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #1e293b; margin: 24px; font-size: 13px; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #065f46; padding-bottom: 12px; margin-bottom: 20px; }
        .brand { font-size: 20px; font-weight: bold; color: #065f46; }
        .doc-title { text-align: right; }
        .doc-title h2 { margin: 0; font-size: 16px; text-transform: uppercase; }
        .meta { width: 100%; margin-bottom: 20px; border-collapse: collapse; }
        .meta td { padding: 5px 8px; vertical-align: top; }
        .meta .label { width: 180px; color: #64748b; font-weight: bold; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th, table.items td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        table.items th { background: #f1f5f9; font-size: 11px; text-transform: uppercase; }
        table.items td.num { text-align: right; font-weight: bold; }
        .signatures { display: flex; justify-content: space-between; margin-top: 48px; }
        .sig-box { width: 30%; text-align: center; }
        .sig-line { margin-top: 56px; border-top: 1px solid #475569; padding-top: 6px; font-size: 12px; }
        .no-print { margin-bottom: 16px; display: flex; gap: 8px; }
        .btn { padding: 8px 14px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; cursor: pointer; font-weight: bold; text-decoration: none; color: #1e293b; }
        .btn-primary { background: #065f46; color: #fff; border-color: #065f46; }
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" class="btn btn-primary">Cetak Dokumen</button>
        <a href="{{ route('gudang.grn.show', $receipt->id) }}" class="btn">Kembali ke Detail GRN</a>
    </div>

    <div class="header">
        <div>
            <div class="brand">EcoFab ERP</div>
            <div>Pabrik Manufaktur Sirkular Rotan &amp; Kayu Hijau Cirebon</div>
        </div>
        <div class="doc-title">
            <h2>Goods Receipt Note (GRN)</h2>
            <div>Nomor: <strong>{{ $receipt->grn_number }}</strong></div>
        </div>
    </div>

    <table class="meta">
        <tr>
            <td class="label">Tanggal Penerimaan</td>
            <td>: {{ format_tanggal($receipt->received_date, 'd F Y') }}</td>
            <td class="label">Status Dokumen</td>
            <td>: {{ $receipt->status === 'received' ? 'DITERIMA' : 'DIBATALKAN' }}</td>
        </tr>
        <tr>
            <td class="label">Gudang Penerima</td>
            <td>: {{ $receipt->warehouse?->code }} - {{ $receipt->warehouse?->name }}</td>
            <td class="label">Referensi PO</td>
            <td>: {{ $receipt->purchase_order_id ? 'PO #' . $receipt->purchase_order_id : 'Non-PO' }}</td>
        </tr>
        <tr>
            <td class="label">Diterima Oleh</td>
            <td>: {{ $receipt->receiver?->name ?? 'Staf Gudang' }}</td>
            <td class="label">Catatan / Surat Jalan</td>
            <td>: {{ $receipt->notes ?? '-' }}</td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 18%;">SKU</th>
                <th style="width: 37%;">Nama Bahan Baku</th>
                <th style="width: 15%; text-align: right;">Kuantitas</th>
                <th style="width: 10%;">Satuan</th>
                <th style="width: 15%;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($receipt->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->material?->sku }}</td>
                    <td>{{ $item->material?->name }}</td>
                    <td class="num">{{ format_angka($item->qty_received, 2) }}</td>
                    <td>{{ $item->material?->unit }}</td>
                    <td>{{ $item->notes ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="signatures">
        <div class="sig-box">
            <div>Diserahkan Oleh (Vendor/Kurir)</div>
            <div class="sig-line">Tanda Tangan &amp; Nama Terang</div>
        </div>
        <div class="sig-box">
            <div>Diterima Oleh (Staf Gudang)</div>
            <div class="sig-line">{{ $receipt->receiver?->name ?? 'Staf Gudang' }}</div>
        </div>
        <div class="sig-box">
            <div>Diketahui Oleh (Kepala Gudang)</div>
            <div class="sig-line">Tanda Tangan &amp; Nama Terang</div>
        </div>
    </div>
</body>
</html>
