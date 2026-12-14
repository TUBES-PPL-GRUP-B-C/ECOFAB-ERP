@extends('layouts.app')

@section('content')
<div class="max-w-3xl space-y-6">
    <x-page-header
        title="Detail Mutasi Stok (FR-11-R)"
        subtitle="Rincian jejak audit pergerakan material gudang"
    >
        <x-slot:actions>
            <a href="{{ route('gudang.mutasi.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Kembali
            </a>
            @can('gudang.update')
                <a href="{{ route('gudang.mutasi.edit', $movement->id) }}" class="rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-900">
                    Edit Catatan
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @php
        $badgeStatus = match($movement->type) {
            'in' => 'selesai',
            'out' => 'kritis',
            'transfer' => 'proses',
            default => 'menunggu',
        };
        $typeLabel = match($movement->type) {
            'in' => 'Masuk (In)',
            'out' => 'Keluar (Out)',
            'transfer' => 'Transfer Antar Gudang',
            'adjustment' => 'Penyesuaian (Opname)',
            default => strtoupper($movement->type),
        };
        $isCancelled = str_starts_with((string) $movement->notes, '[DIBATALKAN]');
    @endphp

    <x-card title="Informasi Transaksi Mutasi" subtitle="Log audit pergerakan stok bersifat permanen (NFR-12).">
        <dl class="divide-y divide-slate-100 text-sm">
            <div class="py-3 flex justify-between items-center">
                <dt class="text-slate-500">ID Audit Mutasi</dt>
                <dd class="font-mono font-bold text-slate-900">#MOV-{{ str_pad((string) $movement->id, 5, '0', STR_PAD_LEFT) }}</dd>
            </div>
            <div class="py-3 flex justify-between items-center">
                <dt class="text-slate-500">Waktu Pergerakan</dt>
                <dd class="font-semibold text-slate-900">{{ format_tanggal($movement->movement_date, 'd F Y H:i') }} WIB</dd>
            </div>
            <div class="py-3 flex justify-between items-center">
                <dt class="text-slate-500">Tipe Mutasi</dt>
                <dd>
                    <x-badge :status="$badgeStatus">{{ $typeLabel }}</x-badge>
                </dd>
            </div>
            <div class="py-3 flex justify-between items-center">
                <dt class="text-slate-500">Bahan Baku / Material</dt>
                <dd class="text-right">
                    @if($movement->material)
                        <a href="{{ route('gudang.material.show', $movement->material->id) }}" class="font-semibold text-brand-800 hover:underline">
                            {{ $movement->material->name }}
                        </a>
                        <span class="block font-mono text-xs text-slate-500">{{ $movement->material->sku }}</span>
                    @else
                        <span class="text-slate-600">Material #{{ $movement->material_id }}</span>
                    @endif
                </dd>
            </div>
            <div class="py-3 flex justify-between items-center">
                <dt class="text-slate-500">Gudang Asal</dt>
                <dd class="font-semibold text-slate-900">{{ $movement->fromWarehouse?->name ?? '-' }}</dd>
            </div>
            <div class="py-3 flex justify-between items-center">
                <dt class="text-slate-500">Gudang Tujuan</dt>
                <dd class="font-semibold text-slate-900">{{ $movement->toWarehouse?->name ?? '-' }}</dd>
            </div>
            <div class="py-3 flex justify-between items-center">
                <dt class="text-slate-500">Kuantitas Pergerakan</dt>
                <dd class="text-base font-bold text-slate-900">
                    {{ format_angka($movement->qty, 2) }} {{ $movement->material?->unit }}
                </dd>
            </div>
            <div class="py-3 flex justify-between items-center">
                <dt class="text-slate-500">Referensi Dokumen</dt>
                <dd class="font-mono text-xs font-semibold text-slate-700">
                    {{ $movement->reference_type ?? '-' }}
                    @if($movement->reference_id)
                        (#{{ $movement->reference_id }})
                    @endif
                </dd>
            </div>
            <div class="py-3 flex justify-between items-center">
                <dt class="text-slate-500">Dicatat Oleh</dt>
                <dd class="text-slate-800">{{ $movement->creator?->name ?? 'Sistem' }}</dd>
            </div>
            <div class="py-3">
                <dt class="text-slate-500 mb-1">Catatan Keterangan</dt>
                <dd class="text-slate-800 rounded-lg bg-slate-50 p-3 border border-slate-100">
                    {{ $movement->notes ?? 'Tidak ada catatan tambahan.' }}
                </dd>
            </div>
        </dl>

        @if(!$isCancelled)
            @can('gudang.delete')
                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-xs text-slate-500">Tindakan pembatalan akan menandai catatan audit tanpa menghapus riwayat (FR-11-D).</span>
                    <x-confirm-delete
                        :action="route('gudang.mutasi.destroy', $movement->id)"
                        itemName="catatan mutasi ini (riwayat audit tetap disimpan)"
                        buttonText="Tandai Dibatalkan"
                        buttonClass="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100"
                    />
                </div>
            @endcan
        @endif
    </x-card>
</div>
@endsection
