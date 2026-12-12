@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header title="{{ $mesin->name }}" subtitle="Detail spesifikasi mesin & jejak emisi">
        <x-slot:actions>
            <a href="{{ route('produksi.mesin.index') }}" class="text-sm font-semibold text-slate-600 hover:text-brand-800">
                Kembali ke daftar
            </a>
            @can('produksi.update')
                <a href="{{ route('produksi.mesin.edit', $mesin) }}" class="rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-900">
                    Ubah
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <dl class="grid gap-4 sm:grid-cols-2 md:grid-cols-3">
            <div class="space-y-1">
                <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Kode Mesin</dt>
                <dd class="text-sm font-mono font-semibold text-brand-900">{{ $mesin->code }}</dd>
            </div>

            <div class="space-y-1">
                <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Nama Mesin</dt>
                <dd class="text-sm font-medium text-slate-800">{{ $mesin->name }}</dd>
            </div>

            <div class="space-y-1">
                <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Daya Operasional</dt>
                <dd class="text-sm font-mono text-slate-800">{{ format_kuantitas($mesin->power_kw, 2) }} {{ $mesin->power_unit }}</dd>
            </div>

            <div class="space-y-1">
                <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Faktor Emisi Listrik</dt>
                <dd class="text-sm text-slate-700">
                    {{ $mesin->emissionFactor ? $mesin->emissionFactor->name . ' (' . format_kuantitas($mesin->emissionFactor->value_kg_co2e, 5) . ' ' . $mesin->emissionFactor->unit . ')' : 'Belum diatur' }}
                </dd>
            </div>

            <div class="space-y-1">
                <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</dt>
                <dd>
                    <x-badge :status="$mesin->status">{{ $mesin->status_label }}</x-badge>
                </dd>
            </div>

            <div class="space-y-1">
                <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Jadwal Maintenance</dt>
                <dd class="text-sm text-slate-700">{{ $mesin->maintenance_due ? $mesin->maintenance_due->translatedFormat('d F Y') : '—' }}</dd>
            </div>

            @if($mesin->notes)
                <div class="space-y-1 sm:col-span-3">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Catatan</dt>
                    <dd class="text-sm text-slate-700 whitespace-pre-line">{{ $mesin->notes }}</dd>
                </div>
            @endif
        </dl>

        @can('produksi.delete')
            <div class="mt-6 pt-5 border-t border-slate-100">
                <x-confirm-delete
                    :action="route('produksi.mesin.destroy', $mesin)"
                    :itemName="'mesin ' . $mesin->name"
                />
            </div>
        @endcan
    </x-card>
</div>
@endsection
