@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header title="Ubah Faktor Emisi" subtitle="Perbarui nilai atau referensi faktor emisi karbon.">
        <x-slot:actions>
            <a href="{{ route('green.faktor-emisi.index') }}" class="text-sm font-semibold text-brand-800 hover:text-brand-900">
                Kembali ke daftar
            </a>
        </x-slot:actions>
    </x-page-header>

    <x-card title="Form Ubah Faktor Emisi" subtitle="Perubahan akan langsung digunakan oleh kalkulasi Green BoM dan Work Order selanjutnya.">
        <form action="{{ route('green.faktor-emisi.update', $factor) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                <x-form-input
                    name="name"
                    label="Nama Faktor Emisi"
                    :required="true"
                    :value="$factor->name"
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
                        <option value="material"   @selected(old('type', $factor->type) === 'material')>Material</option>
                        <option value="electricity" @selected(old('type', $factor->type) === 'electricity')>Listrik</option>
                        <option value="fuel"        @selected(old('type', $factor->type) === 'fuel')>Bahan Bakar</option>
                        <option value="other"       @selected(old('type', $factor->type) === 'other')>Lainnya</option>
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
                    :value="$factor->value_kg_co2e"
                    placeholder="Contoh: 0.81234"
                    help="Masukkan nilai desimal non-negatif."
                />

                <x-form-input
                    name="unit"
                    label="Satuan"
                    :required="true"
                    :value="$factor->unit"
                    placeholder="Contoh: kg CO2e/kWh"
                />
            </div>

            <div class="grid gap-5 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <x-form-input
                        name="source"
                        label="Sumber Referensi"
                        :value="$factor->source"
                        placeholder="Contoh: IPCC AR6, Kementerian ESDM 2024"
                    />
                </div>

                <x-form-input
                    name="year"
                    type="number"
                    label="Tahun Publikasi"
                    :value="$factor->year"
                    placeholder="Contoh: 2024"
                />
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('green.faktor-emisi.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" class="rounded-lg bg-brand-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-900">
                    Perbarui Faktor Emisi
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection
