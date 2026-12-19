@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header title="Tambah Faktor Emisi" subtitle="Daftarkan nilai faktor emisi karbon (kg CO₂e) per satuan material atau listrik.">
        <x-slot:actions>
            <a href="{{ route('green.faktor-emisi.index') }}" class="text-sm font-semibold text-brand-800 hover:text-brand-900">
                Kembali ke daftar
            </a>
        </x-slot:actions>
    </x-page-header>

    <x-card title="Form Faktor Emisi" subtitle="Isi nama, jenis, nilai faktor, satuan, serta referensi sumber dan tahun publikasi.">
        <form action="{{ route('green.faktor-emisi.store') }}" method="POST" class="space-y-5">
            @csrf

            <div class="grid gap-5 sm:grid-cols-2">
                <x-form-input
                    name="name"
                    label="Nama Faktor Emisi"
                    :required="true"
                    placeholder="Contoh: Faktor Emisi Listrik PLN 2024"
                />

                <div class="space-y-1.5">
                    <label for="type" class="block text-xs font-semibold text-slate-700">
                        Jenis Faktor <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="type"
                        name="type"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20 @error('type') border-rose-500 @enderror"
                    >
                        <option value="">-- Pilih Jenis --</option>
                        <option value="material"   @selected(old('type') === 'material')>Material</option>
                        <option value="electricity" @selected(old('type') === 'electricity')>Listrik</option>
                        <option value="fuel"        @selected(old('type') === 'fuel')>Bahan Bakar</option>
                        <option value="other"       @selected(old('type') === 'other')>Lainnya</option>
                    </select>
                    @error('type')
                        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-form-input
                    name="value_kg_co2e"
                    type="number"
                    step="0.00001"
                    label="Nilai Faktor Emisi (kg CO₂e)"
                    :required="true"
                    placeholder="Contoh: 0.81234"
                    help="Masukkan nilai desimal non-negatif, minimal 5 angka di belakang koma."
                />

                <x-form-input
                    name="unit"
                    label="Satuan"
                    :required="true"
                    placeholder="Contoh: kg CO2e/kWh"
                    help="Contoh: kg CO2e/kWh, kg CO2e/kg, kg CO2e/liter"
                />
            </div>

            <div class="grid gap-5 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <x-form-input
                        name="source"
                        label="Sumber Referensi"
                        placeholder="Contoh: IPCC AR6, Kementerian ESDM 2024"
                        help="Referensi publikasi atau standar yang menjadi dasar nilai faktor emisi ini."
                    />
                </div>

                <x-form-input
                    name="year"
                    type="number"
                    label="Tahun Publikasi"
                    placeholder="Contoh: 2024"
                    help="Tahun terbit referensi (opsional)."
                />
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('green.faktor-emisi.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" class="rounded-lg bg-brand-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-900">
                    Simpan Faktor Emisi
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection
