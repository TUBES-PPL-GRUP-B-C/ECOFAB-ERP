@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header
        title="Pengiriman & Invoice (FR-21)"
        subtitle="Surat jalan dari Sales Order, status kirim, pengurangan stok produk jadi, dan faktur PDF"
    >
        <x-slot:actions>
            <a href="{{ route('penjualan.pengiriman.export', request()->query()) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Ekspor CSV
            </a>
            @can('penjualan.create')
                <a href="{{ route('penjualan.pengiriman.create') }}" class="rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-900">
                    Buat Pengiriman
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-card title="Daftar Pengiriman & Invoice" subtitle="Cari berdasarkan nomor surat jalan, nomor SO, customer, nomor invoice, sopir, atau kendaraan.">
        <form action="{{ route('penjualan.pengiriman.index') }}" method="GET" class="mb-5 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
            <div class="min-w-[200px] flex-1">
                <input
                    type="text"
                    name="cari"
                    value="{{ request('cari') }}"
                    placeholder="Cari nomor surat jalan, SO, customer, invoice, sopir..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                >
            </div>
            <div class="sm:w-40">
                <select name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20">
                    <option value="">Semua Status Kirim</option>
                    @foreach (\App\Models\Delivery::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:w-40">
                <select name="payment_status" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20">
                    <option value="">Semua Status Bayar</option>
                    @foreach (\App\Models\Invoice::PAYMENT_STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected(request('payment_status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:w-36">
                <input
                    type="date"
                    name="tanggal_dari"
                    value="{{ request('tanggal_dari') }}"
                    aria-label="Tanggal Dari"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                >
            </div>
            <div class="sm:w-36">
                <input
                    type="date"
                    name="tanggal_sampai"
                    value="{{ request('tanggal_sampai') }}"
                    aria-label="Tanggal Sampai"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                >
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="rounded-lg bg-brand-800 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-900">Cari</button>
                @if (request()->filled('cari') || request()->filled('status') || request()->filled('payment_status') || request()->filled('tanggal_dari') || request()->filled('tanggal_sampai'))
                    <a href="{{ route('penjualan.pengiriman.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
                @endif
            </div>
        </form>

        @if ($deliveries->isEmpty())
            <x-empty-state
                title="Belum ada pengiriman"
                description="Surat jalan dan invoice dari Sales Order yang dikonfirmasi akan muncul di sini."
            />
        @else
            <x-table>
                <x-slot:header>
                    <tr>
                        <th class="px-6 py-3.5">No. Surat Jalan</th>
                        <th class="px-6 py-3.5">SO & Customer</th>
                        <th class="px-6 py-3.5">Tanggal Kirim</th>
                        <th class="px-6 py-3.5">Status Kirim</th>
                        <th class="px-6 py-3.5">Invoice</th>
                        <th class="px-6 py-3.5 text-right">Total</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </x-slot:header>

                @foreach ($deliveries as $delivery)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-6 py-4 font-mono font-semibold text-brand-900 whitespace-nowrap">
                            {{ $delivery->delivery_number }}
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-mono text-xs font-semibold text-slate-700">
                                {{ $delivery->salesOrder?->so_number ?? '—' }}
                            </div>
                            <div class="text-slate-800">{{ $delivery->salesOrder?->customer?->name ?? '—' }}</div>
                        </td>
                        <td class="px-6 py-4 text-slate-600 whitespace-nowrap">{{ format_tanggal($delivery->delivery_date) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <x-badge :status="$delivery->status_badge">{{ $delivery->status_label }}</x-badge>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if ($delivery->invoice)
                                <div class="font-mono text-xs font-semibold text-slate-800">{{ $delivery->invoice->invoice_number }}</div>
                                <div class="mt-1">
                                    <x-badge :status="$delivery->invoice->payment_status_badge">{{ $delivery->invoice->payment_status_label }}</x-badge>
                                </div>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right font-semibold text-slate-800 whitespace-nowrap">
                            {{ $delivery->invoice ? format_rupiah($delivery->invoice->total_amount) : format_rupiah($delivery->salesOrder?->total_amount ?? 0) }}
                        </td>
                        <td class="px-6 py-4 text-right space-x-3 whitespace-nowrap">
                            <a href="{{ route('penjualan.pengiriman.show', $delivery) }}" class="text-xs font-semibold text-slate-600 hover:text-brand-800">Detail</a>
                            @if ($delivery->invoice)
                                <a href="{{ route('penjualan.invoice.pdf', $delivery->invoice) }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-900">Invoice PDF</a>
                            @endif
                            @can('penjualan.update')
                                @if ($delivery->isEditable())
                                    <a href="{{ route('penjualan.pengiriman.edit', $delivery) }}" class="text-xs font-semibold text-brand-800 hover:text-brand-950">Ubah</a>
                                @endif
                            @endcan
                            @can('penjualan.delete')
                                @if ($delivery->isDeletable())
                                    <x-confirm-delete :action="route('penjualan.pengiriman.destroy', $delivery)" :itemName="'pengiriman ' . $delivery->delivery_number" />
                                @endif
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <x-pagination :paginator="$deliveries" />
        @endif
    </x-card>
</div>
@endsection
