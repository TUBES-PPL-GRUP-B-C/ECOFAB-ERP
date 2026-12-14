@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header
        title="Kelola Produk Jadi (FR-14)"
        subtitle="Katalog produk jadi ramah lingkungan beserta SKU, kategori, dan harga jual"
    >
        @can('produksi.create')
            <x-slot:actions>
                <a href="{{ route('produksi.produk.create') }}" class="rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-900">
                    Tambah Produk
                </a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    <x-card title="Daftar Produk Jadi" subtitle="Setiap produk dapat memiliki beberapa versi Green BoM untuk kalkulasi jejak karbon.">
        <form action="{{ route('produksi.produk.index') }}" method="GET" class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="flex-1">
                <input
                    type="text"
                    name="cari"
                    value="{{ request('cari') }}"
                    placeholder="Cari SKU, nama produk, atau kategori..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                >
            </div>
            <div class="sm:w-48">
                <select
                    name="category"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                >
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="rounded-lg bg-brand-800 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-900">
                    Cari
                </button>
                @if(request()->filled('cari') || request()->filled('category'))
                    <a href="{{ route('produksi.produk.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        @if($products->isEmpty())
            <x-empty-state
                title="Belum ada produk"
                description="Tambahkan produk jadi baru untuk mulai menyusun Green BoM."
            />
        @else
            <x-table>
                <x-slot:header>
                    <tr>
                        <th class="px-6 py-3.5">Foto</th>
                        <th class="px-6 py-3.5">SKU</th>
                        <th class="px-6 py-3.5">Nama Produk</th>
                        <th class="px-6 py-3.5">Kategori</th>
                        <th class="px-6 py-3.5">Satuan</th>
                        <th class="px-6 py-3.5 text-right">Harga Jual</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </x-slot:header>

                @foreach($products as $product)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($product->photo)
                                <img src="{{ asset('storage/' . $product->photo) }}" alt="{{ $product->name }}" class="w-10 h-10 object-cover rounded-lg border border-slate-200">
                            @else
                                <div class="w-10 h-10 rounded-lg bg-slate-100 flex items-center justify-center text-slate-400">
                                    <x-icon name="photo" class="w-5 h-5" />
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4 font-mono font-semibold text-brand-900">{{ $product->sku }}</td>
                        <td class="px-6 py-4 font-medium text-slate-800">{{ $product->name }}</td>
                        <td class="px-6 py-4 text-slate-600 text-sm">{{ $product->category ?: '—' }}</td>
                        <td class="px-6 py-4 text-slate-600 text-sm">{{ $product->unit }}</td>
                        <td class="px-6 py-4 text-right font-mono text-sm text-slate-800">
                            Rp {{ number_format($product->selling_price, 0, ',', '.') }}
                        </td>
                        <td class="px-6 py-4 text-right space-x-3 whitespace-nowrap">
                            <a href="{{ route('produksi.produk.show', $product) }}" class="text-xs font-semibold text-slate-600 hover:text-brand-800">
                                Detail
                            </a>
                            @can('produksi.update')
                                <a href="{{ route('produksi.produk.edit', $product) }}" class="text-xs font-semibold text-brand-800 hover:text-brand-950">
                                    Ubah
                                </a>
                            @endcan
                            @can('produksi.delete')
                                <x-confirm-delete
                                    :action="route('produksi.produk.destroy', $product)"
                                    :itemName="'produk ' . $product->name"
                                />
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <x-pagination :paginator="$products" />
        @endif
    </x-card>
</div>
@endsection
