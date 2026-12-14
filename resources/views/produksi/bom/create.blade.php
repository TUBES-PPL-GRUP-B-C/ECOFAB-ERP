@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header title="Buat Green BoM" subtitle="Formulasi resep produk dengan estimasi bahan baku dan jam kerja mesin.">
        <x-slot:actions>
            <a href="{{ route('produksi.bom.index') }}" class="text-sm font-semibold text-brand-800 hover:text-brand-900">
                Kembali ke daftar
            </a>
        </x-slot:actions>
    </x-page-header>

    <form action="{{ route('produksi.bom.store') }}" method="POST" id="bomForm" class="space-y-6">
        @csrf

        <x-card title="Header Green BoM" subtitle="Pilih produk jadi, nomor versi BoM, dan jumlah target output per siklus produksi.">
            <div class="grid gap-5 sm:grid-cols-3">
                <div class="space-y-1.5">
                    <label for="product_id" class="block text-xs font-semibold text-slate-700">
                        Produk Jadi <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="product_id"
                        name="product_id"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20 @error('product_id') border-rose-500 @enderror"
                    >
                        <option value="">-- Pilih Produk --</option>
                        @foreach($products as $prod)
                            <option value="{{ $prod->id }}" @selected(old('product_id') == $prod->id)>
                                {{ $prod->name }} ({{ $prod->sku }})
                            </option>
                        @endforeach
                    </select>
                    @error('product_id')
                        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <x-form-input
                    name="version"
                    label="Versi BoM"
                    :required="true"
                    placeholder="Contoh: v1.0"
                    help="Kode versi resep produk (misal: v1.0, v1.1)"
                />

                <x-form-input
                    name="output_qty"
                    type="number"
                    step="0.001"
                    label="Jumlah Output per Batch"
                    :required="true"
                    :value="'1.0'"
                    placeholder="1.0"
                    help="Kuantitas unit produk yang dihasilkan dari resep ini."
                />
            </div>

            <div class="mt-4 space-y-1.5">
                <label for="notes" class="block text-xs font-semibold text-slate-700">Catatan Formulasi</label>
                <textarea
                    id="notes"
                    name="notes"
                    rows="2"
                    placeholder="Catatan parameter ramah lingkungan atau instruksi pencampuran bahan..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                >{{ old('notes') }}</textarea>
            </div>
        </x-card>

        @include('produksi.bom._lines')

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('produksi.bom.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Batal
            </a>
            <button type="submit" class="rounded-lg bg-brand-800 px-6 py-2.5 text-sm font-semibold text-white hover:bg-brand-900 shadow-sm">
                Simpan & Hitung Green BoM
            </button>
        </div>
    </form>
</div>

@endsection
