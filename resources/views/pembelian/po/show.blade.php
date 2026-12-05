@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header
        :title="'Purchase Order ' . $purchaseOrder->po_number"
        :subtitle="'Pesanan bahan baku kepada ' . ($purchaseOrder->supplier?->name ?? '—')"
        :badge="$purchaseOrder->status_label"
    >
        <x-slot:actions>
            <a href="{{ route('pembelian.po.index') }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900">
                Kembali ke daftar
            </a>
            @can('pembelian.update')
                @if ($purchaseOrder->isDraft() && ! $purchaseOrder->hasGoodsReceipts())
                    <a href="{{ route('pembelian.po.edit', $purchaseOrder) }}" class="rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-900">
                        Ubah Purchase Order
                    </a>
                @endif
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-card title="Informasi Purchase Order" subtitle="Detail header pengadaan, pemasok bahan baku, dan status persetujuan.">
        <dl class="grid gap-4 sm:grid-cols-3 text-sm">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Nomor PO</dt>
                <dd class="mt-1 font-mono font-semibold text-slate-900">{{ $purchaseOrder->po_number }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tanggal Order</dt>
                <dd class="mt-1 text-slate-700">{{ format_tanggal($purchaseOrder->order_date) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Status</dt>
                <dd class="mt-1">
                    <x-badge :status="$purchaseOrder->badge_status">
                        {{ $purchaseOrder->status_label }}
                    </x-badge>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Supplier</dt>
                <dd class="mt-1 text-slate-700">
                    @if ($purchaseOrder->supplier)
                        <a href="{{ route('pembelian.supplier.show', $purchaseOrder->supplier) }}" class="font-semibold text-brand-800 hover:text-brand-950">
                            {{ $purchaseOrder->supplier->code }} — {{ $purchaseOrder->supplier->name }}
                        </a>
                        <div class="text-xs text-slate-500">{{ $purchaseOrder->supplier->origin_location }}</div>
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Dibuat Oleh</dt>
                <dd class="mt-1 text-slate-700">{{ $purchaseOrder->creator?->name ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Disetujui Oleh</dt>
                <dd class="mt-1 text-slate-700">
                    @if ($purchaseOrder->approver)
                        {{ $purchaseOrder->approver->name }}
                        @if ($purchaseOrder->approved_at)
                            <div class="text-xs text-slate-500">{{ format_tanggal($purchaseOrder->approved_at, 'd M Y H:i') }}</div>
                        @endif
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div class="sm:col-span-3">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Catatan Pengadaan</dt>
                <dd class="mt-1 text-slate-700">{{ $purchaseOrder->notes ?: 'Tidak ada catatan tambahan.' }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card title="Rincian Item Bahan Baku" subtitle="Daftar material yang dipesan beserta kuantitas, harga satuan, dan subtotal.">
        @if ($purchaseOrder->items->isEmpty())
            <x-empty-state
                title="Belum ada item bahan baku"
                description="Purchase Order ini belum memiliki daftar item material."
            />
        @else
            <x-table>
                <x-slot:header>
                    <tr>
                        <th class="px-6 py-3.5">#</th>
                        <th class="px-6 py-3.5">Material</th>
                        <th class="px-6 py-3.5 text-right">Qty Pesan</th>
                        <th class="px-6 py-3.5 text-right">Qty Diterima</th>
                        <th class="px-6 py-3.5 text-right">Harga Satuan</th>
                        <th class="px-6 py-3.5 text-right">Subtotal</th>
                    </tr>
                </x-slot:header>

                @foreach ($purchaseOrder->items as $index => $item)
                    <tr>
                        <td class="px-6 py-4 text-slate-500">{{ $index + 1 }}</td>
                        <td class="px-6 py-4">
                            @if ($item->relationLoaded('material') && $item->material)
                                <div class="font-medium text-slate-800">{{ $item->material->name }}</div>
                                <div class="text-xs text-slate-500">{{ $item->material->sku }} • {{ $item->material->unit }}</div>
                            @else
                                <div class="font-medium text-slate-800">Material #{{ $item->material_id }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right text-slate-700 whitespace-nowrap">
                            {{ format_angka($item->qty, 3) }}
                        </td>
                        <td class="px-6 py-4 text-right text-slate-600 whitespace-nowrap">
                            {{ format_angka($item->received_qty, 3) }}
                        </td>
                        <td class="px-6 py-4 text-right text-slate-700 whitespace-nowrap">
                            {{ format_rupiah($item->unit_price) }}
                        </td>
                        <td class="px-6 py-4 text-right font-semibold text-slate-800 whitespace-nowrap">
                            {{ format_rupiah($item->subtotal) }}
                        </td>
                    </tr>
                @endforeach

                <tr class="bg-slate-50">
                    <td colspan="5" class="px-6 py-4 text-right text-xs font-bold uppercase text-slate-600">
                        Total Purchase Order
                    </td>
                    <td class="px-6 py-4 text-right text-base font-bold text-brand-900 whitespace-nowrap">
                        {{ format_rupiah($purchaseOrder->total_amount) }}
                    </td>
                </tr>
            </x-table>
        @endif
    </x-card>

    <x-card title="Riwayat Penerimaan Barang (GRN)" subtitle="Dokumen penerimaan barang gudang yang merujuk pada Purchase Order ini.">
        @if ($goodsReceipts->isEmpty())
            <x-empty-state
                title="Belum ada penerimaan barang (GRN)"
                description="Dokumen GRN terkait Purchase Order ini akan muncul setelah barang diterima di gudang."
            />
        @else
            <x-table>
                <x-slot:header>
                    <tr>
                        <th class="px-6 py-3.5">Nomor GRN</th>
                        <th class="px-6 py-3.5">Tanggal Terima</th>
                        <th class="px-6 py-3.5">Status</th>
                    </tr>
                </x-slot:header>
                @foreach ($goodsReceipts as $grn)
                    <tr>
                        <td class="px-6 py-4 font-mono font-semibold text-brand-900">{{ $grn->grn_number ?? 'GRN #' . $grn->id }}</td>
                        <td class="px-6 py-4 text-slate-600">{{ format_tanggal($grn->received_date ?? null) }}</td>
                        <td class="px-6 py-4 text-slate-700">{{ $grn->status ?? '—' }}</td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-card>
</div>
@endsection
