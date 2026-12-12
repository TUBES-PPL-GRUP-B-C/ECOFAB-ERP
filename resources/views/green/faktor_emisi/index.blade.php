@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header
        title="Faktor Emisi Karbon (FR-12)"
        subtitle="Referensi nilai faktor emisi kg CO₂e per satuan material dan listrik"
    >
        @can('emisi.manage')
            <x-slot:actions>
                <a href="{{ route('green.faktor-emisi.create') }}" class="rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-900">
                    Tambah Faktor Emisi
                </a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    <x-card title="Daftar Faktor Emisi" subtitle="Nilai faktor emisi digunakan dalam kalkulasi jejak karbon Green BoM dan Work Order.">
        <form action="{{ route('green.faktor-emisi.index') }}" method="GET" class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="flex-1">
                <input
                    type="text"
                    name="cari"
                    value="{{ request('cari') }}"
                    placeholder="Cari nama, satuan, atau sumber referensi..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                >
            </div>
            <div class="sm:w-44">
                <select
                    name="type"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                >
                    <option value="">Semua Jenis</option>
                    <option value="material"   @selected(request('type') === 'material')>Material</option>
                    <option value="electricity" @selected(request('type') === 'electricity')>Listrik</option>
                    <option value="fuel"        @selected(request('type') === 'fuel')>Bahan Bakar</option>
                    <option value="other"       @selected(request('type') === 'other')>Lainnya</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="rounded-lg bg-brand-800 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-900">
                    Cari
                </button>
                @if(request()->filled('cari') || request()->filled('type'))
                    <a href="{{ route('green.faktor-emisi.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        @if($factors->isEmpty())
            <x-empty-state
                title="Belum ada faktor emisi"
                description="Tambahkan nilai faktor emisi referensi untuk digunakan dalam kalkulasi jejak karbon."
            />
        @else
            <x-table>
                <x-slot:header>
                    <tr>
                        <th class="px-6 py-3.5">Nama</th>
                        <th class="px-6 py-3.5">Jenis</th>
                        <th class="px-6 py-3.5">Nilai (kg CO₂e)</th>
                        <th class="px-6 py-3.5">Satuan</th>
                        <th class="px-6 py-3.5">Sumber / Tahun</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </x-slot:header>

                @foreach($factors as $factor)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-6 py-4 font-medium text-slate-800">{{ $factor->name }}</td>
                        <td class="px-6 py-4">
                            <x-badge :status="$factor->type">
                                {{ ucfirst($factor->type) }}
                            </x-badge>
                        </td>
                        <td class="px-6 py-4 font-mono text-sm text-slate-700">{{ format_kuantitas($factor->value_kg_co2e, 5) }}</td>
                        <td class="px-6 py-4 text-slate-600 text-xs">{{ $factor->unit }}</td>
                        <td class="px-6 py-4 text-slate-500 text-xs">
                            {{ $factor->source ?: '—' }}
                            @if($factor->year)
                                <span class="ml-1 text-slate-400">({{ $factor->year }})</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right space-x-3 whitespace-nowrap">
                            <a href="{{ route('green.faktor-emisi.show', $factor) }}" class="text-xs font-semibold text-slate-600 hover:text-brand-800">
                                Detail
                            </a>
                            @can('emisi.manage')
                                <a href="{{ route('green.faktor-emisi.edit', $factor) }}" class="text-xs font-semibold text-brand-800 hover:text-brand-950">
                                    Ubah
                                </a>
                                <x-confirm-delete
                                    :action="route('green.faktor-emisi.destroy', $factor)"
                                    :itemName="'faktor emisi ' . $factor->name"
                                />
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <x-pagination :paginator="$factors" />
        @endif
    </x-card>
</div>
@endsection
