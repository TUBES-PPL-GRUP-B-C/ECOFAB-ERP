@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header title="Ubah Green BoM: {{ $bom->product->name }} ({{ $bom->version }})" subtitle="Perbarui formulasi bahan atau alokasi mesin.">
        <x-slot:actions>
            <a href="{{ route('produksi.bom.show', $bom) }}" class="text-sm font-semibold text-slate-600 hover:text-brand-800">
                Kembali ke detail
            </a>
        </x-slot:actions>
    </x-page-header>

    <form action="{{ route('produksi.bom.update', $bom) }}" method="POST" id="bomForm" class="space-y-6">
        @csrf
        @method('PUT')

        <x-card title="Header Green BoM" subtitle="Versi BoM tidak dapat diubah setelah terbit untuk menjaga konsistensi audit.">
            <div class="grid gap-5 sm:grid-cols-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase">Produk</label>
                    <p class="text-sm font-semibold text-brand-900 mt-1">{{ $bom->product->name }} ({{ $bom->product->sku }})</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase">Versi</label>
                    <p class="text-sm font-mono font-bold text-slate-800 mt-1">{{ $bom->version }}</p>
                </div>

                <x-form-input
                    name="output_qty"
                    type="number"
                    step="0.001"
                    label="Jumlah Output per Batch"
                    :required="true"
                    :value="$bom->output_qty"
                    placeholder="1.0"
                />
            </div>

            <div class="mt-4 space-y-1.5">
                <label for="notes" class="block text-xs font-semibold text-slate-700">Catatan Formulasi</label>
                <textarea
                    id="notes"
                    name="notes"
                    rows="2"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                >{{ old('notes', $bom->notes) }}</textarea>
            </div>
        </x-card>

        @include('produksi.bom._lines')

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('produksi.bom.show', $bom) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Batal
            </a>
            <button type="submit" class="rounded-lg bg-brand-800 px-6 py-2.5 text-sm font-semibold text-white hover:bg-brand-900 shadow-sm">
                Perbarui & Hitung Ulang Green BoM
            </button>
        </div>
    </form>
</div>

@endsection
