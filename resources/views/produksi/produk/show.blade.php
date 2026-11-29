@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header title="{{ $product->name }}" subtitle="Detail produk dan riwayat versi Green BoM">
        <x-slot:actions>
            <a href="{{ route('produksi.produk.index') }}" class="text-sm font-semibold text-slate-600 hover:text-brand-800">
                Kembali ke daftar
            </a>
            @can('produksi.update')
                <a href="{{ route('produksi.produk.edit', $product) }}" class="rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-900">
                    Ubah
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-card class="lg:col-span-1">
            <div class="space-y-4">
                @if($product->photo)
                    <img src="{{ asset('storage/' . $product->photo) }}" alt="{{ $product->name }}" class="w-full h-48 object-cover rounded-xl border border-slate-200">
                @else
                    <div class="w-full h-48 rounded-xl bg-slate-100 flex items-center justify-center text-slate-400">
                        <x-icon name="photo" class="w-12 h-12" />
                    </div>
                @endif

                <dl class="space-y-3 pt-2">
                    <div>
                        <dt class="text-xs font-semibold text-slate-500 uppercase">SKU</dt>
                        <dd class="text-sm font-mono font-bold text-brand-900">{{ $product->sku }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-slate-500 uppercase">Kategori</dt>
                        <dd class="text-sm text-slate-700">{{ $product->category ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-slate-500 uppercase">Satuan</dt>
                        <dd class="text-sm text-slate-700">{{ $product->unit }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-slate-500 uppercase">Harga Jual</dt>
                        <dd class="text-sm font-mono font-semibold text-emerald-700">Rp {{ number_format($product->selling_price, 0, ',', '.') }}</dd>
                    </div>
                    @if($product->description)
                        <div>
                            <dt class="text-xs font-semibold text-slate-500 uppercase">Deskripsi</dt>
                            <dd class="text-xs text-slate-600 whitespace-pre-line">{{ $product->description }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </x-card>

        <x-card title="Versi Green BoM Terdaftar" subtitle="Daftar resep produksi ramah lingkungan untuk produk ini" class="lg:col-span-2">
            @if($product->greenBoms->isEmpty())
                <x-empty-state
                    title="Belum ada Green BoM"
                    description="Produk ini belum memiliki resep Green BoM untuk estimasi jejak karbon."
                />
            @else
                <x-table>
                    <x-slot:header>
                        <tr>
                            <th class="px-6 py-3.5">Versi</th>
                            <th class="px-6 py-3.5">Output</th>
                            <th class="px-6 py-3.5">Emisi per Unit</th>
                            <th class="px-6 py-3.5">Biaya per Unit</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </x-slot:header>

                    @foreach($product->greenBoms as $bom)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-6 py-4 font-mono font-semibold text-brand-900">{{ $bom->version }}</td>
                            <td class="px-6 py-4 text-slate-700 text-sm">{{ $bom->output_qty }} {{ $product->unit }}</td>
                            <td class="px-6 py-4 font-mono text-sm text-emerald-700">{{ number_format($bom->total_emission / max($bom->output_qty, 1), 4) }} kg CO₂e</td>
                            <td class="px-6 py-4 font-mono text-sm text-slate-800">Rp {{ number_format($bom->total_cost / max($bom->output_qty, 1), 2, ',', '.') }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('produksi.bom.show', $bom) }}" class="text-xs font-semibold text-brand-800 hover:text-brand-950">
                                    Detail BoM
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>
    </div>
</div>
@endsection
