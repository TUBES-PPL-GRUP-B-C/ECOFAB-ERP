@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header
        title="Kelola Mesin Produksi (FR-13)"
        subtitle="Daftar mesin pabrik, konsumsi daya kW, status operasional, dan jadwal maintenance"
    >
        @can('produksi.create')
            <x-slot:actions>
                <a href="{{ route('produksi.mesin.create') }}" class="rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-900">
                    Tambah Mesin
                </a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    <x-card title="Daftar Mesin" subtitle="Data daya mesin digunakan untuk estimasi emisi listrik dalam Green BoM.">
        <form action="{{ route('produksi.mesin.index') }}" method="GET" class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="flex-1">
                <input
                    type="text"
                    name="cari"
                    value="{{ request('cari') }}"
                    placeholder="Cari kode atau nama mesin..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                >
            </div>
            <div class="sm:w-44">
                <select
                    name="status"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                >
                    <option value="">Semua Status</option>
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="maintenance" @selected(request('status') === 'maintenance')>Maintenance</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="rounded-lg bg-brand-800 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-900">
                    Cari
                </button>
                @if(request()->filled('cari') || request()->filled('status'))
                    <a href="{{ route('produksi.mesin.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        @if($machines->isEmpty())
            <x-empty-state
                title="Belum ada mesin"
                description="Daftarkan mesin produksi untuk menghitung konsumsi energi dan emisi karbon operasional."
            />
        @else
            <x-table>
                <x-slot:header>
                    <tr>
                        <th class="px-6 py-3.5">Kode</th>
                        <th class="px-6 py-3.5">Nama Mesin</th>
                        <th class="px-6 py-3.5">Daya</th>
                        <th class="px-6 py-3.5">Faktor Emisi Listrik</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5">Jadwal Servis</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </x-slot:header>

                @foreach($machines as $machine)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-6 py-4 font-mono font-semibold text-brand-900">{{ $machine->code }}</td>
                        <td class="px-6 py-4 font-medium text-slate-800">{{ $machine->name }}</td>
                        <td class="px-6 py-4 text-slate-700 font-mono text-sm">{{ format_kuantitas($machine->power_kw, 2) }} {{ $machine->power_unit }}</td>
                        <td class="px-6 py-4 text-xs text-slate-600">
                            {{ $machine->emissionFactor ? $machine->emissionFactor->name . ' (' . format_kuantitas($machine->emissionFactor->value_kg_co2e, 5) . ' ' . $machine->emissionFactor->unit . ')' : '—' }}
                        </td>
                        <td class="px-6 py-4">
                            <x-badge :status="$machine->status">
                                {{ $machine->status_label }}
                            </x-badge>
                        </td>
                        <td class="px-6 py-4 text-xs text-slate-600">
                            {{ $machine->maintenance_due ? $machine->maintenance_due->format('d/m/Y') : '—' }}
                        </td>
                        <td class="px-6 py-4 text-right space-x-3 whitespace-nowrap">
                            <a href="{{ route('produksi.mesin.show', $machine) }}" class="text-xs font-semibold text-slate-600 hover:text-brand-800">
                                Detail
                            </a>
                            @can('produksi.update')
                                <a href="{{ route('produksi.mesin.edit', $machine) }}" class="text-xs font-semibold text-brand-800 hover:text-brand-950">
                                    Ubah
                                </a>
                            @endcan
                            @can('produksi.delete')
                                <x-confirm-delete
                                    :action="route('produksi.mesin.destroy', $machine)"
                                    :itemName="'mesin ' . $machine->name"
                                />
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <x-pagination :paginator="$machines" />
        @endif
    </x-card>
</div>
@endsection
