@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header title="{{ $factor->name }}" subtitle="Detail faktor emisi karbon">
        <x-slot:actions>
            <a href="{{ route('green.faktor-emisi.index') }}" class="text-sm font-semibold text-slate-600 hover:text-brand-800">
                Kembali ke daftar
            </a>
            @can('emisi.manage')
                <a href="{{ route('green.faktor-emisi.edit', $factor) }}" class="rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-900">
                    Ubah
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <dl class="grid gap-4 sm:grid-cols-2 md:grid-cols-3">
            <div class="space-y-1">
                <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Nama</dt>
                <dd class="text-sm font-medium text-slate-800">{{ $factor->name }}</dd>
            </div>

            <div class="space-y-1">
                <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Jenis</dt>
                <dd>
                    <x-badge :status="$factor->type">{{ ucfirst($factor->type) }}</x-badge>
                </dd>
            </div>

            <div class="space-y-1">
                <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Nilai Faktor (kg CO₂e)</dt>
                <dd class="text-sm font-mono font-semibold text-emerald-700">{{ format_kuantitas($factor->value_kg_co2e, 5) }}</dd>
            </div>

            <div class="space-y-1">
                <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Satuan</dt>
                <dd class="text-sm text-slate-700">{{ $factor->unit }}</dd>
            </div>

            <div class="space-y-1">
                <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Sumber Referensi</dt>
                <dd class="text-sm text-slate-700">{{ $factor->source ?: '—' }}</dd>
            </div>

            <div class="space-y-1">
                <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Tahun Publikasi</dt>
                <dd class="text-sm text-slate-700">{{ $factor->year ?: '—' }}</dd>
            </div>

            <div class="space-y-1">
                <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Dibuat</dt>
                <dd class="text-sm text-slate-500">{{ $factor->created_at->translatedFormat('d F Y') }}</dd>
            </div>

            <div class="space-y-1">
                <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Diperbarui</dt>
                <dd class="text-sm text-slate-500">{{ $factor->updated_at->translatedFormat('d F Y') }}</dd>
            </div>
        </dl>

        @can('emisi.manage')
            <div class="mt-6 pt-5 border-t border-slate-100">
                <x-confirm-delete
                    :action="route('green.faktor-emisi.destroy', $factor)"
                    :itemName="'faktor emisi ' . $factor->name"
                />
            </div>
        @endcan
    </x-card>
</div>
@endsection
