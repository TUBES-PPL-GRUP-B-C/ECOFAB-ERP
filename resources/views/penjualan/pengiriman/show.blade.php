@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header
        :title="'Surat Jalan ' . $delivery->delivery_number"
        :subtitle="'Pengiriman untuk ' . ($delivery->salesOrder?->customer?->name ?? '-')"
        :badge="$delivery->status_label"
    >
        <x-slot:actions>
            <a href="{{ route('penjualan.pengiriman.index') }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900">
                Kembali ke daftar
            </a>
            <a href="{{ route('penjualan.pengiriman.pdf', $delivery) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Cetak Surat Jalan PDF
            </a>
            @if ($delivery->invoice)
                <a href="{{ route('penjualan.invoice.pdf', $delivery->invoice) }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                    Cetak Invoice PDF
                </a>
            @endif
            @can('penjualan.update')
                @if ($delivery->status === 'draft')
                    <form action="{{ route('penjualan.pengiriman.ship', $delivery) }}" method="POST" class="inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-lg bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">
                            Tandai Dikirim
                        </button>
                    </form>
                @endif
                @if (in_array($delivery->status, ['draft', 'shipped'], true))
                    <form action="{{ route('penjualan.pengiriman.deliver', $delivery) }}" method="POST" class="inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                            Tandai Terkirim
                        </button>
                    </form>
                @endif
                @if ($delivery->isEditable())
                    <a href="{{ route('penjualan.pengiriman.edit', $delivery) }}" class="rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-900">
                        Ubah Pengiriman
                    </a>
                @endif
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-card title="Informasi Surat Jalan">
        <dl class="grid gap-4 sm:grid-cols-3 text-sm">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Nomor Surat Jalan</dt>
                <dd class="mt-1 font-mono font-semibold text-slate-900">{{ $delivery->delivery_number }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tanggal Kirim</dt>
                <dd class="mt-1 text-slate-700">{{ format_tanggal($delivery->delivery_date) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Status Pengiriman</dt>
                <dd class="mt-1"><x-badge :status="$delivery->status_badge">{{ $delivery->status_label }}</x-badge></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Sales Order</dt>
                <dd class="mt-1">
                    @if ($delivery->salesOrder)
                        <a href="{{ route('penjualan.so.show', $delivery->salesOrder) }}" class="font-mono font-semibold text-brand-800 hover:text-brand-950">
                            {{ $delivery->salesOrder->so_number }}
                        </a>
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Customer</dt>
                <dd class="mt-1">
                    @if ($delivery->salesOrder?->customer)
                        <a href="{{ route('penjualan.customer.show', $delivery->salesOrder->customer) }}" class="font-semibold text-brand-800 hover:text-brand-950">
                            {{ $delivery->salesOrder->customer->code }} — {{ $delivery->salesOrder->customer->name }}
                        </a>
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Gudang Asal</dt>
                <dd class="mt-1 text-slate-700">{{ $delivery->warehouse?->name ?? 'Semua Gudang' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Sopir / Kendaraan</dt>
                <dd class="mt-1 text-slate-700">
                    {{ $delivery->driver ?: '—' }}
                    @if ($delivery->vehicle_no)
                        ({{ $delivery->vehicle_no }})
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Status Pemotongan Stok</dt>
                <dd class="mt-1 text-slate-700">
                    {{ $delivery->stock_deducted_at ? 'Sudah dipotong (' . $delivery->stock_deducted_at->format('d M Y H:i') . ')' : 'Belum memotong stok' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Dibuat Oleh</dt>
                <dd class="mt-1 text-slate-700">{{ $delivery->creator?->name ?? '—' }}</dd>
            </div>
            <div class="sm:col-span-3">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Alamat Pengiriman</dt>
                <dd class="mt-1 text-slate-700">{{ $delivery->ship_address ?: '—' }}</dd>
            </div>
        </dl>
    </x-card>

    @if ($delivery->invoice)
        <x-card title="Informasi Invoice Penjualan">
            @if ($delivery->invoice->payment_status === 'unpaid')
                @can('penjualan.update')
                    <x-slot:actions>
                        <form action="{{ route('penjualan.invoice.pay', $delivery->invoice) }}" method="POST" class="inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">
                                Tandai Lunas
                            </button>
                        </form>
                    </x-slot:actions>
                @endcan
            @endif
            <dl class="grid gap-4 sm:grid-cols-5 text-sm">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Nomor Invoice</dt>
                    <dd class="mt-1 font-mono font-semibold text-slate-900">{{ $delivery->invoice->invoice_number }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tanggal Terbit</dt>
                    <dd class="mt-1 text-slate-700">{{ format_tanggal($delivery->invoice->issue_date) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Jatuh Tempo</dt>
                    <dd class="mt-1 text-slate-700">{{ format_tanggal($delivery->invoice->due_date) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Status Pembayaran</dt>
                    <dd class="mt-1">
                        <x-badge :status="$delivery->invoice->payment_status_badge">{{ $delivery->invoice->payment_status_label }}</x-badge>
                        @if ($delivery->invoice->paid_at)
                            <div class="mt-1 text-xs text-slate-500">Lunas: {{ format_tanggal($delivery->invoice->paid_at) }}</div>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Tagihan</dt>
                    <dd class="mt-1 font-bold text-brand-900">{{ format_rupiah($delivery->invoice->total_amount) }}</dd>
                </div>
            </dl>
        </x-card>
    @endif

    <x-card title="Rincian Produk Dikirim">
        <x-table>
            <x-slot:header>
                <tr>
                    <th class="px-6 py-3.5">#</th>
                    <th class="px-6 py-3.5">Produk</th>
                    <th class="px-6 py-3.5 text-right">Jumlah</th>
                    <th class="px-6 py-3.5 text-right">Harga Satuan</th>
                    <th class="px-6 py-3.5 text-right">Subtotal</th>
                </tr>
            </x-slot:header>
            @foreach ($delivery->salesOrder?->items ?? [] as $i => $item)
                <tr>
                    <td class="px-6 py-4 text-slate-500">{{ $i + 1 }}</td>
                    <td class="px-6 py-4 font-medium text-slate-800">{{ $item->product_name }}</td>
                    <td class="px-6 py-4 text-right text-slate-700">{{ format_angka($item->qty, 3) }}</td>
                    <td class="px-6 py-4 text-right text-slate-700">{{ format_rupiah($item->unit_price) }}</td>
                    <td class="px-6 py-4 text-right font-semibold text-slate-800">{{ format_rupiah($item->subtotal) }}</td>
                </tr>
            @endforeach
            <tr class="bg-slate-50">
                <td colspan="4" class="px-6 py-4 text-right text-xs font-bold uppercase text-slate-600">Total</td>
                <td class="px-6 py-4 text-right text-base font-bold text-brand-900">
                    {{ format_rupiah($delivery->invoice?->total_amount ?? $delivery->salesOrder?->total_amount ?? 0) }}
                </td>
            </tr>
        </x-table>
    </x-card>
</div>
@endsection
