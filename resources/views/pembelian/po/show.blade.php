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
                @if ($purchaseOrder->canBeSubmitted())
                    <a href="{{ route('pembelian.po.edit', $purchaseOrder) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Ubah Purchase Order
                    </a>
                    <form action="{{ route('pembelian.po.submit', $purchaseOrder) }}" method="POST" class="inline">
                        @csrf
                        <button
                            type="submit"
                            onclick="return confirm('Ajukan Purchase Order {{ $purchaseOrder->po_number }} untuk persetujuan Admin? Setelah diajukan, PO tidak dapat diubah.')"
                            class="rounded-lg bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800"
                        >
                            Ajukan PO
                        </button>
                    </form>
                @endif
            @endcan
            @can('po.approve')
                @if ($purchaseOrder->canBeApproved())
                    <form action="{{ route('pembelian.po.approve', $purchaseOrder) }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="decision" value="approved">
                        <button
                            type="submit"
                            onclick="return confirm('Setujui Purchase Order {{ $purchaseOrder->po_number }}?')"
                            class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800"
                        >
                            Setujui PO
                        </button>
                    </form>
                    <form action="{{ route('pembelian.po.approve', $purchaseOrder) }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="decision" value="rejected">
                        <button
                            type="submit"
                            onclick="return confirm('Tolak Purchase Order {{ $purchaseOrder->po_number }}?')"
                            class="rounded-lg bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800"
                        >
                            Tolak PO
                        </button>
                    </form>
                @endif
            @endcan
        </x-slot:actions>
    </x-page-header>

    @can('po.approve')
        @if ($purchaseOrder->canBeApproved())
            <x-card title="Keputusan Persetujuan Purchase Order (Admin)" subtitle="Purchase Order ini berstatus Diajukan dan menunggu keputusan persetujuan Anda.">
                <form action="{{ route('pembelian.po.approve', $purchaseOrder) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="space-y-1.5">
                        <label for="approval_notes" class="block text-xs font-semibold text-slate-700">Catatan Persetujuan / Alasan Penolakan (Opsional)</label>
                        <textarea
                            id="approval_notes"
                            name="approval_notes"
                            rows="2"
                            placeholder="Tambahkan catatan persetujuan atau alasan penolakan (opsional)"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20 @error('approval_notes') border-rose-500 @enderror"
                        >{{ old('approval_notes') }}</textarea>
                        @error('approval_notes')
                            <p class="text-xs font-medium text-rose-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex flex-wrap items-center justify-end gap-3">
                        <button
                            type="submit"
                            name="decision"
                            value="rejected"
                            onclick="return confirm('Tolak Purchase Order {{ $purchaseOrder->po_number }}?')"
                            class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-100"
                        >
                            Tolak Purchase Order
                        </button>
                        <button
                            type="submit"
                            name="decision"
                            value="approved"
                            onclick="return confirm('Setujui Purchase Order {{ $purchaseOrder->po_number }}?')"
                            class="rounded-lg bg-emerald-700 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-800"
                        >
                            Setujui Purchase Order
                        </button>
                    </div>
                </form>
            </x-card>
        @endif
    @endcan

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
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    {{ $purchaseOrder->status === \App\Models\PurchaseOrder::STATUS_REJECTED ? 'Ditolak Oleh' : 'Disetujui Oleh' }}
                </dt>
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
                <dd class="mt-1 whitespace-pre-line text-slate-700">{{ $purchaseOrder->notes ?: 'Tidak ada catatan tambahan.' }}</dd>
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
