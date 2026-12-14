@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header title="Tambah Mesin Produksi" subtitle="Daftarkan mesin baru dan parameter daya operasional.">
        <x-slot:actions>
            <a href="{{ route('produksi.mesin.index') }}" class="text-sm font-semibold text-brand-800 hover:text-brand-900">
                Kembali ke daftar
            </a>
        </x-slot:actions>
    </x-page-header>

    <x-card title="Form Data Mesin" subtitle="Konsumsi daya kW dan faktor emisi akan digunakan dalam perhitungan Green BoM.">
        <form action="{{ route('produksi.mesin.store') }}" method="POST" class="space-y-5">
            @csrf

            <div class="grid gap-5 sm:grid-cols-2">
                <x-form-input
                    name="code"
                    label="Kode Mesin"
                    :required="true"
                    placeholder="Contoh: MSN-WEAV-01"
                />

                <x-form-input
                    name="name"
                    label="Nama Mesin"
                    :required="true"
                    placeholder="Contoh: Mesin Tenun Otomatis Shuttleless"
                />
            </div>

            <div class="grid gap-5 sm:grid-cols-3">
                <x-form-input
                    name="power_kw"
                    type="number"
                    step="0.001"
                    label="Daya Mesin (kW)"
                    :required="true"
                    placeholder="Contoh: 7.5"
                    help="Daya konsumsi per jam pemakaian dalam kiloWatt (kW)."
                />

                <x-form-input
                    name="power_unit"
                    label="Satuan Daya"
                    :required="true"
                    help="Satuan yang didukung kalkulasi emisi: kW."
                    :value="'kW'"
                    placeholder="kW"
                />

                <div class="space-y-1.5">
                    <label for="emission_factor_id" class="block text-xs font-semibold text-slate-700">
                        Faktor Emisi Listrik
                    </label>
                    <select
                        id="emission_factor_id"
                        name="emission_factor_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                    >
                        <option value="">-- Pilih Faktor Emisi Listrik --</option>
                        @foreach($emissionFactors as $ef)
                            <option value="{{ $ef->id }}" @selected(old('emission_factor_id') == $ef->id)>
                                {{ $ef->name }} ({{ format_kuantitas($ef->value_kg_co2e, 5) }} {{ $ef->unit }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <label for="status" class="block text-xs font-semibold text-slate-700">
                        Status Mesin <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="status"
                        name="status"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                    >
                        <option value="active" @selected(old('status', 'active') === 'active')>Aktif</option>
                        <option value="maintenance" @selected(old('status') === 'maintenance')>Maintenance</option>
                        <option value="inactive" @selected(old('status') === 'inactive')>Nonaktif</option>
                    </select>
                </div>

                <x-form-input
                    name="maintenance_due"
                    type="date"
                    label="Jadwal Maintenance Berikutnya"
                />
            </div>

            <div class="space-y-1.5">
                <label for="notes" class="block text-xs font-semibold text-slate-700">Catatan / Spesifikasi Teknis</label>
                <textarea
                    id="notes"
                    name="notes"
                    rows="3"
                    placeholder="Informasi tambahan terkait kapasitas mesin atau instruksi servis..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20"
                >{{ old('notes') }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('produksi.mesin.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" class="rounded-lg bg-brand-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-900">
                    Simpan Mesin
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection
