@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header title="Ubah Produk: {{ $product->name }}" subtitle="Perbarui SKU, harga jual, atau foto produk.">
        <x-slot:actions>
            <a href="{{ route('produksi.produk.index') }}" class="text-sm font-semibold text-brand-800 hover:text-brand-900">
                Kembali ke daftar
            </a>
        </x-slot:actions>
    </x-page-header>

    <x-card title="Form Ubah Produk" subtitle="Perbarui informasi katalog produk.">
        <form action="{{ route('produksi.produk.update', $product) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                <x-form-input
                    name="sku"
                    label="SKU Produk"
                    :required="true"
                    :value="$product->sku"
                />

                <x-form-input
                    name="name"
                    label="Nama Produk"
                    :required="true"
                    :value="$product->name"
                />
            </div>

            <div class="grid gap-5 sm:grid-cols-3">
                <x-form-input
                    name="category"
                    label="Kategori"
                    :value="$product->category"
                />

                <x-form-input
                    name="unit"
                    label="Satuan"
                    :required="true"
                    :value="$product->unit"
                />

                <x-form-input
                    name="selling_price"
                    type="number"
                    step="0.01"
                    label="Harga Jual (Rp)"
                    :required="true"
                    :value="$product->selling_price"
                />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <label for="photo" class="block text-xs font-semibold text-slate-700">Ganti Foto Produk</label>
                    @if($product->photo)
                        <div class="mb-2">
                            <img src="{{ asset('storage/' . $product->photo) }}" alt="{{ $product->name }}" class="w-16 h-16 object-cover rounded-lg border border-slate-200">
                        </div>
                    @endif
                    <input
                        type="file"
                        id="photo"
                        name="photo"
                        accept="image/jpeg,image/png,image/jpg,image/webp"
                        class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100"
                    >
                    @error('photo')
                        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="space-y-1.5">
                <label for="description" class="block text-xs font-semibold text-slate-700">Deskripsi Produk</label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                >{{ old('description', $product->description) }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('produksi.produk.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" class="rounded-lg bg-brand-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-900">
                    Perbarui Produk
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection
