@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header
        title="Dokumen GRN: {{ $receipt->grn_number }}"
        subtitle="Tanggal Diterima: {{ format_tanggal($receipt->received_date, 'd F Y') }} &bull; Status: {{ $receipt->status === 'received' ? 'Diterima' : 'Dibatalkan' }}"
    >
        <x-slot:actions>
            <a href="{{ route('gudang.grn.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Kembali
            </a>
            <a href="{{ route('gudang.grn.print', $receipt->id) }}" target="_blank" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Cetak GRN
            </a>
            @can('gudang.update')
                <a href="{{ route('gudang.grn.edit', $receipt->id) }}" class="rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-900">
                    Edit Catatan
                </a>
            @endcan
            @if($receipt->status === 'received')
                @can('gudang.delete')
                    <x-confirm-delete
                        :action="route('gudang.grn.destroy', $receipt->id)"
                        :itemName="'GRN ' . $receipt->grn_number . ' (stok akan ditarik kembali)'"
                        buttonText="Batalkan GRN"
                        buttonClass="rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-100"
                    />
                @endcan
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Informasi Header -->
        <x-card title="Informasi Penerimaan">
            <dl class="divide-y divide-slate-100 text-sm">
                <div class="py-2.5 flex justify-between">
                    <dt class="text-slate-500">Nomor GRN</dt>
                    <dd class="font-mono font-bold text-slate-900">{{ $receipt->grn_number }}</dd>
                </div>
                <div class="py-2.5 flex justify-between">
                    <dt class="text-slate-500">Gudang Penerima</dt>
                    <dd class="font-semibold text-slate-900">{{ $receipt->warehouse?->name }}</dd>
                </div>
                <div class="py-2.5 flex justify-between">
                    <dt class="text-slate-500">Ref. PO</dt>
                    <dd class="font-mono text-slate-700">{{ $receipt->purchase_order_id ? 'PO #' . $receipt->purchase_order_id : '-' }}</dd>
                </div>
                <div class="py-2.5 flex justify-between">
                    <dt class="text-slate-500">Diterima Oleh</dt>
                    <dd class="text-slate-800">{{ $receipt->receiver?->name ?? 'Sistem' }}</dd>
                </div>
                <div class="py-2.5 flex justify-between">
                    <dt class="text-slate-500">Status</dt>
                    <dd>
                        <x-badge :status="$receipt->status === 'received' ? 'selesai' : 'batal'">
                            {{ $receipt->status === 'received' ? 'Diterima' : 'Dibatalkan' }}
                        </x-badge>
                    </dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-slate-500 mb-1">Catatan / Surat Jalan</dt>
                    <dd class="text-slate-800">{{ $receipt->notes ?? 'Tidak ada catatan.' }}</dd>
                </div>
            </dl>
        </x-card>

        <!-- Rincian Item Diterima -->
        <div class="lg:col-span-2 space-y-6">
            <x-card title="Daftar Bahan yang Diterima" subtitle="Total: {{ $receipt->items->count() }} item bahan baku">
                <x-table>
                    <x-slot:header>
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold uppercase text-slate-600">SKU</th>
                            <th class="px-6 py-3 text-left text-xs font-bold uppercase text-slate-600">Nama Bahan</th>
                            <th class="px-6 py-3 text-right text-xs font-bold uppercase text-slate-600">Kuantitas</th>
                            <th class="px-6 py-3 text-left text-xs font-bold uppercase text-slate-600">Satuan</th>
                            <th class="px-6 py-3 text-left text-xs font-bold uppercase text-slate-600">Keterangan</th>
                        </tr>
                    </x-slot:header>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($receipt->items as $item)
                            <tr>
                                <td class="whitespace-nowrap px-6 py-3 font-mono text-xs font-bold text-slate-700">{{ $item->material?->sku }}</td>
                                <td class="px-6 py-3 text-sm font-semibold text-slate-900">{{ $item->material?->name }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-right text-sm font-bold text-emerald-700">+{{ format_angka($item->qty_received, 2) }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-xs text-slate-600">{{ $item->material?->unit }}</td>
                                <td class="px-6 py-3 text-xs text-slate-500">{{ $item->notes ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </x-card>
        </div>
    </div>
</div>
@endsection
