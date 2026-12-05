@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header
        title="Purchase Order / PO (FR-07)"
        subtitle="Manajemen pesanan pembelian bahan baku secara master-detail"
    >
        @can('pembelian.create')
            <x-slot:actions>
                <a href="{{ route('pembelian.po.create') }}" class="rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-900">
                    Buat Purchase Order
                </a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    <x-card title="Daftar Purchase Order" subtitle="Cari dan kelola pesanan pembelian berdasarkan nomor PO, pemasok, atau status.">
        <form action="{{ route('pembelian.po.index') }}" method="GET" class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="flex-1">
                <input
                    type="text"
                    name="cari"
                    value="{{ request('cari') }}"
                    placeholder="Cari nomor PO, catatan, atau nama/kode supplier..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                >
            </div>
            <div class="sm:w-52">
                <select
                    name="supplier_id"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                >
                    <option value="">Semua Supplier</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((string) request('supplier_id') === (string) $supplier->id)>
                            {{ $supplier->code }} — {{ $supplier->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:w-44">
                <select
                    name="status"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                >
                    <option value="">Semua Status</option>
                    @foreach (\App\Models\PurchaseOrder::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="rounded-lg bg-brand-800 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-900">
                    Cari
                </button>
                @if (request()->anyFilled(['cari', 'supplier_id', 'status']))
                    <a href="{{ route('pembelian.po.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        @if ($purchaseOrders->isEmpty())
            <x-empty-state
                title="Belum ada Purchase Order"
                description="Pesanan pembelian bahan baku ke supplier akan muncul di sini setelah dibuat."
            />
        @else
            <x-table>
                <x-slot:header>
                    <tr>
                        <th class="px-6 py-3.5">Nomor PO</th>
                        <th class="px-6 py-3.5">Tanggal</th>
                        <th class="px-6 py-3.5">Supplier</th>
                        <th class="px-6 py-3.5 text-center">Item</th>
                        <th class="px-6 py-3.5 text-right">Total</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </x-slot:header>

                @foreach ($purchaseOrders as $po)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-6 py-4 font-mono font-semibold text-brand-900 whitespace-nowrap">
                            {{ $po->po_number }}
                        </td>
                        <td class="px-6 py-4 text-slate-600 whitespace-nowrap">
                            {{ format_tanggal($po->order_date) }}
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-medium text-slate-800">{{ $po->supplier?->name ?? '—' }}</div>
                            @if ($po->supplier?->code)
                                <div class="text-xs text-slate-500">{{ $po->supplier->code }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center text-slate-700">
                            {{ format_angka($po->items_count) }}
                        </td>
                        <td class="px-6 py-4 text-right font-semibold text-slate-800 whitespace-nowrap">
                            {{ format_rupiah($po->total_amount) }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <x-badge :status="$po->badge_status">
                                {{ $po->status_label }}
                            </x-badge>
                        </td>
                        <td class="px-6 py-4 text-right space-x-3 whitespace-nowrap">
                            <a href="{{ route('pembelian.po.show', $po) }}" class="text-xs font-semibold text-slate-600 hover:text-brand-800">
                                Detail
                            </a>
                            @can('pembelian.update')
                                @if ($po->canBeSubmitted())
                                    <a href="{{ route('pembelian.po.edit', $po) }}" class="text-xs font-semibold text-brand-800 hover:text-brand-950">
                                        Ubah
                                    </a>
                                    <form action="{{ route('pembelian.po.submit', $po) }}" method="POST" class="inline">
                                        @csrf
                                        <button
                                            type="submit"
                                            onclick="return confirm('Ajukan Purchase Order {{ $po->po_number }} untuk persetujuan Admin?')"
                                            class="text-xs font-semibold text-sky-700 hover:text-sky-900"
                                        >
                                            Ajukan
                                        </button>
                                    </form>
                                @endif
                            @endcan
                            @can('po.approve')
                                @if ($po->canBeApproved())
                                    <a href="{{ route('pembelian.po.show', $po) }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-900">
                                        Approve
                                    </a>
                                @endif
                            @endcan
                            @can('pembelian.delete')
                                @if ($po->isDraft() && ! $po->hasGoodsReceipts())
                                    <x-confirm-delete
                                        :action="route('pembelian.po.destroy', $po)"
                                        :itemName="'Purchase Order ' . $po->po_number"
                                    />
                                @endif
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <x-pagination :paginator="$purchaseOrders" />
        @endif
    </x-card>
</div>
@endsection
