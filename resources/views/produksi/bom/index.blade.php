@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header
        title="Green Bill of Materials / BoM (FR-15)"
        subtitle="Resep formulasi produk ramah lingkungan berversi dengan kalkulasi jejak karbon dan biaya"
    >
        @can('produksi.create')
            <x-slot:actions>
                <a href="{{ route('produksi.bom.create') }}" class="rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-900">
                    Buat Green BoM
                </a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    <x-card title="Daftar Green BoM" subtitle="Daftar resep produk beserta estimasi emisi karbon (kg CO₂e) dan estimasi biaya per unit output.">
        <form action="{{ route('produksi.bom.index') }}" method="GET" class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="flex-1">
                <input
                    type="text"
                    name="cari"
                    value="{{ request('cari') }}"
                    placeholder="Cari nama produk, SKU, atau versi BoM..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                >
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="rounded-lg bg-brand-800 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-900">
                    Cari
                </button>
                @if(request()->filled('cari'))
                    <a href="{{ route('produksi.bom.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        @if($boms->isEmpty())
            <x-empty-state
                title="Belum ada Green BoM"
                description="Buat resep Green BoM baru untuk menghitung jejak emisi bahan baku dan konsumsi mesin."
            />
        @else
            <x-table>
                <x-slot:header>
                    <tr>
                        <th class="px-6 py-3.5">Produk</th>
                        <th class="px-6 py-3.5">Versi</th>
                        <th class="px-6 py-3.5">Batch Output</th>
                        <th class="px-6 py-3.5">Emisi per Unit</th>
                        <th class="px-6 py-3.5">Biaya per Unit</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </x-slot:header>

                @foreach($boms as $bom)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-6 py-4">
                            <div class="font-medium text-slate-800">{{ $bom->product->name }}</div>
                            <div class="text-xs font-mono text-slate-500">{{ $bom->product->sku }}</div>
                        </td>
                        <td class="px-6 py-4 font-mono font-semibold text-brand-900">{{ $bom->version }}</td>
                        <td class="px-6 py-4 text-sm text-slate-700">{{ format_kuantitas($bom->output_qty, 3) }} {{ $bom->product->unit }}</td>
                        <td class="px-6 py-4 font-mono text-sm font-semibold text-emerald-700">
                            {{ number_format($bom->emission_per_unit, 4) }} kg CO₂e
                        </td>
                        <td class="px-6 py-4 font-mono text-sm text-slate-800">
                            Rp {{ number_format($bom->cost_per_unit, 2, ',', '.') }}
                        </td>
                        <td class="px-6 py-4 text-right space-x-3 whitespace-nowrap">
                            <a href="{{ route('produksi.bom.show', $bom) }}" class="text-xs font-semibold text-slate-600 hover:text-brand-800">
                                Detail
                            </a>
                            @can('produksi.update')
                                <a href="{{ route('produksi.bom.edit', $bom) }}" class="text-xs font-semibold text-brand-800 hover:text-brand-950">
                                    Ubah
                                </a>
                            @endcan
                            @can('produksi.delete')
                                <x-confirm-delete
                                    :action="route('produksi.bom.destroy', $bom)"
                                    :itemName="'Green BoM ' . $bom->product->name . ' (' . $bom->version . ')'"
                                />
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <x-pagination :paginator="$boms" />
        @endif
    </x-card>
</div>
@endsection
