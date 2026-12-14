@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header title="Green BoM: {{ $bom->product->name }} ({{ $bom->version }})" subtitle="Detail formulasi resep, breakdown jejak emisi bahan & listrik, serta estimasi biaya produksi">
        <x-slot:actions>
            <a href="{{ route('produksi.bom.index') }}" class="text-sm font-semibold text-slate-600 hover:text-brand-800">
                Kembali ke daftar
            </a>
            @if(! $isLocked && auth()->user()->can('produksi.update'))
                <form action="{{ route('produksi.bom.hitung', $bom) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="rounded-lg border border-emerald-600 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 transition-colors">
                        Hitung Ulang Emisi
                    </button>
                </form>
                <a href="{{ route('produksi.bom.edit', $bom) }}" class="rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-900">
                    Ubah
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @php
        $materialsWithoutFactor = $bom->materials->whereNull('emission_factor_id')->count();
        $machinesWithoutFactor = $bom->machines->filter(fn ($line) => ! $line->machine?->emissionFactor)->count();
    @endphp
    @if($materialsWithoutFactor > 0 || $machinesWithoutFactor > 0)
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800" role="status">
            Hasil emisi belum lengkap:
            @if($materialsWithoutFactor > 0) {{ $materialsWithoutFactor }} bahan @endif
            @if($materialsWithoutFactor > 0 && $machinesWithoutFactor > 0) dan @endif
            @if($machinesWithoutFactor > 0) {{ $machinesWithoutFactor }} mesin @endif
            belum memiliki faktor emisi sehingga dihitung 0 kg CO₂e.
        </div>
    @endif

    @if($isLocked)
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800" role="status">
            Resep ini sudah dipakai Work Order yang berjalan atau selesai, sehingga dikunci agar data produksi tetap konsisten. Gunakan <span class="font-semibold">Buat Versi Baru</span> untuk mengubah resep.
        </div>
    @endif

    <!-- Ringkasan Metrik Emisi & Biaya -->
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card
            title="Emisi per Unit"
            :value="format_angka($bom->emission_per_unit, 4) . ' kg CO₂e'"
            icon="leaf"
        />

        <x-stat-card
            title="Total Emisi Batch"
            :value="format_angka($bom->total_emission, 4) . ' kg CO₂e'"
            icon="cloud"
        />

        <x-stat-card
            title="Biaya per Unit"
            :value="'Rp ' . number_format($bom->cost_per_unit, 2, ',', '.')"
            icon="currency-dollar"
        />

        <x-stat-card
            title="Total Biaya Batch"
            :value="'Rp ' . number_format($bom->total_cost, 2, ',', '.')"
            icon="banknotes"
        />
    </div>

    <!-- Informasi Produk & Versi -->
    <x-card title="Informasi Resep">
        <dl class="grid gap-4 sm:grid-cols-2 md:grid-cols-4">
            <div>
                <dt class="text-xs font-semibold text-slate-500 uppercase">Produk Jadi</dt>
                <dd class="text-sm font-semibold text-brand-900">{{ $bom->product->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-slate-500 uppercase">SKU</dt>
                <dd class="text-sm font-mono text-slate-700">{{ $bom->product->sku }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-slate-500 uppercase">Versi BoM</dt>
                <dd class="text-sm font-mono font-bold text-slate-800">{{ $bom->version }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-slate-500 uppercase">Output Target Batch</dt>
                <dd class="text-sm text-slate-700">{{ format_kuantitas($bom->output_qty, 3) }} {{ $bom->product->unit }}</dd>
            </div>
            @if($bom->notes)
                <div class="sm:col-span-4">
                    <dt class="text-xs font-semibold text-slate-500 uppercase">Catatan</dt>
                    <dd class="text-xs text-slate-600 whitespace-pre-line">{{ $bom->notes }}</dd>
                </div>
            @endif
        </dl>
    </x-card>

    <!-- Rincian Bahan Baku -->
    <x-card title="1. Rincian Bahan Baku (Material)" subtitle="Kontribusi emisi embodied karbon dan biaya bahan">
        @if($bom->materials->isEmpty())
            <p class="text-xs text-slate-500">Tidak ada komponen bahan baku.</p>
        @else
            <x-table>
                <x-slot:header>
                    <tr>
                        <th class="px-6 py-3.5">Nama Bahan</th>
                        <th class="px-6 py-3.5">Faktor Emisi Digunakan</th>
                        <th class="px-6 py-3.5">Kuantitas</th>
                        <th class="px-6 py-3.5 text-right">Biaya Satuan</th>
                        <th class="px-6 py-3.5 text-right">Subtotal Emisi</th>
                        <th class="px-6 py-3.5 text-right">Subtotal Biaya</th>
                    </tr>
                </x-slot:header>

                @foreach($bom->materials as $mat)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-6 py-4 font-medium text-slate-800">{{ $mat->material_name }}</td>
                        <td class="px-6 py-4 text-xs text-slate-600">
                            {{ $mat->emissionFactor ? $mat->emissionFactor->name . ' (' . format_kuantitas($mat->emissionFactor->value_kg_co2e, 5) . ' ' . $mat->emissionFactor->unit . ')' : '—' }}
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-700">{{ format_kuantitas($mat->quantity, 4) }} {{ $mat->unit }}</td>
                        <td class="px-6 py-4 text-right font-mono text-sm text-slate-700">Rp {{ number_format($mat->unit_cost, 2, ',', '.') }}</td>
                        <td class="px-6 py-4 text-right font-mono text-sm font-semibold text-emerald-700">{{ format_angka($mat->subtotal_emission, 4) }} kg CO₂e</td>
                        <td class="px-6 py-4 text-right font-mono text-sm text-slate-800">Rp {{ number_format($mat->subtotal_cost, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-card>

    <!-- Rincian Mesin & Energi Listrik -->
    <x-card title="2. Rincian Penggunaan Mesin & Listrik" subtitle="Konsumsi daya kWh, faktor emisi jaringan listrik, dan biaya operasional">
        @if($bom->machines->isEmpty())
            <p class="text-xs text-slate-500">Tidak ada mesin yang dialokasikan.</p>
        @else
            <x-table>
                <x-slot:header>
                    <tr>
                        <th class="px-6 py-3.5">Mesin</th>
                        <th class="px-6 py-3.5">Daya Mesin</th>
                        <th class="px-6 py-3.5">Lama Pakai</th>
                        <th class="px-6 py-3.5">Faktor Emisi Listrik</th>
                        <th class="px-6 py-3.5 text-right">Tarif per Jam</th>
                        <th class="px-6 py-3.5 text-right">Subtotal Emisi</th>
                        <th class="px-6 py-3.5 text-right">Subtotal Biaya</th>
                    </tr>
                </x-slot:header>

                @foreach($bom->machines as $mch)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-6 py-4 font-medium text-slate-800">
                            <div>{{ $mch->machine->name }}</div>
                            <div class="text-xs font-mono text-slate-500">{{ $mch->machine->code }}</div>
                        </td>
                        <td class="px-6 py-4 text-sm font-mono text-slate-700">{{ format_kuantitas($mch->power_kw, 2) }} kW</td>
                        <td class="px-6 py-4 text-sm text-slate-700">{{ format_kuantitas($mch->hours, 3) }} Jam</td>
                        <td class="px-6 py-4 text-xs text-slate-600">
                            {{ $mch->machine->emissionFactor ? $mch->machine->emissionFactor->name . ' (' . format_kuantitas($mch->machine->emissionFactor->value_kg_co2e, 5) . ' ' . $mch->machine->emissionFactor->unit . ')' : '—' }}
                        </td>
                        <td class="px-6 py-4 text-right font-mono text-sm text-slate-700">Rp {{ number_format($mch->rate_per_hour, 2, ',', '.') }}</td>
                        <td class="px-6 py-4 text-right font-mono text-sm font-semibold text-emerald-700">{{ format_angka($mch->subtotal_emission, 4) }} kg CO₂e</td>
                        <td class="px-6 py-4 text-right font-mono text-sm text-slate-800">Rp {{ number_format($mch->subtotal_cost, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-card>

    <x-card title="Versi Resep" subtitle="Setiap perubahan besar pada resep dicatat sebagai versi baru agar riwayat emisi tiap versi tetap tersimpan.">
        <div class="grid gap-6 md:grid-cols-2">
            <div>
                <h3 class="mb-2 text-xs font-semibold uppercase text-slate-500">Versi lain untuk {{ $bom->product->name }}</h3>
                @if($otherVersions->isEmpty())
                    <p class="text-xs text-slate-500">Belum ada versi lain.</p>
                @else
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach($otherVersions as $version)
                            <li class="flex items-center justify-between py-2">
                                <a href="{{ route('produksi.bom.show', $version) }}" class="font-mono font-semibold text-brand-800 hover:text-brand-950">{{ $version->version }}</a>
                                <span class="font-mono text-xs text-emerald-700">{{ format_angka($version->emission_per_unit, 4) }} kg CO₂e / unit</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @can('produksi.create')
                <form action="{{ route('produksi.bom.versions.store', $bom) }}" method="POST" class="space-y-3">
                    @csrf
                    <x-form-input
                        name="new_version"
                        label="Buat Versi Baru dari {{ $bom->version }}"
                        :required="true"
                        placeholder="Contoh: v1.1"
                        help="Bahan dan mesin disalin, lalu dihitung ulang dengan faktor emisi dan daya mesin terbaru."
                    />
                    <button type="submit" class="rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-900">
                        Buat Versi Baru
                    </button>
                </form>
            @endcan
        </div>
    </x-card>

    @can('produksi.delete')
        <div class="pt-2">
            <x-confirm-delete
                :action="route('produksi.bom.destroy', $bom)"
                :itemName="'Green BoM ' . $bom->product->name . ' (' . $bom->version . ')'"
            />
        </div>
    @endcan
</div>
@endsection
