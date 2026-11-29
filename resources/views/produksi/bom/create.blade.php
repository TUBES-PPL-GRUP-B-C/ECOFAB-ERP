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

        <!-- Bagian 1: Komponen Bahan Baku -->
        <x-card title="1. Bahan Baku & Material" subtitle="Masukkan bahan yang digunakan, faktor emisi material, serta biaya per satuan.">
            <div id="materialRows" class="space-y-3">
                <div class="material-row grid gap-3 sm:grid-cols-12 items-end border-b border-slate-100 pb-3">
                    <div class="sm:col-span-4 space-y-1">
                        <label class="block text-[11px] font-semibold text-slate-600">Nama Bahan</label>
                        <input type="text" name="materials[0][material_name]" required placeholder="Contoh: Serat Kapas Daur Ulang" class="w-full text-sm rounded-lg border border-slate-300 px-3 py-1.5">
                    </div>
                    <div class="sm:col-span-3 space-y-1">
                        <label class="block text-[11px] font-semibold text-slate-600">Faktor Emisi</label>
                        <select name="materials[0][emission_factor_id]" class="w-full text-sm rounded-lg border border-slate-300 px-3 py-1.5">
                            <option value="">-- Tanpa Faktor Emisi --</option>
                            @foreach($materialFactors as $ef)
                                <option value="{{ $ef->id }}">{{ $ef->name }} ({{ number_format($ef->value_kg_co2e, 4) }} {{ $ef->unit }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2 space-y-1">
                        <label class="block text-[11px] font-semibold text-slate-600">Jumlah</label>
                        <input type="number" step="0.0001" name="materials[0][quantity]" required placeholder="0.5" class="w-full text-sm rounded-lg border border-slate-300 px-3 py-1.5">
                    </div>
                    <div class="sm:col-span-1 space-y-1">
                        <label class="block text-[11px] font-semibold text-slate-600">Satuan</label>
                        <input type="text" name="materials[0][unit]" required value="kg" class="w-full text-sm rounded-lg border border-slate-300 px-3 py-1.5">
                    </div>
                    <div class="sm:col-span-2 space-y-1">
                        <label class="block text-[11px] font-semibold text-slate-600">Biaya / Satuan (Rp)</label>
                        <input type="number" step="0.01" name="materials[0][unit_cost]" placeholder="25000" class="w-full text-sm rounded-lg border border-slate-300 px-3 py-1.5">
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="button" onclick="addMaterialRow()" class="text-xs font-semibold text-brand-800 hover:text-brand-950 flex items-center gap-1">
                    + Tambah Baris Bahan
                </button>
            </div>
        </x-card>

        <!-- Bagian 2: Penggunaan Mesin & Energi -->
        <x-card title="2. Penggunaan Mesin & Konsumsi Energi Listrik" subtitle="Pilih mesin yang dipakai, durasi jam pakai, dan tarif per jam.">
            <div id="machineRows" class="space-y-3">
                <div class="machine-row grid gap-3 sm:grid-cols-12 items-end border-b border-slate-100 pb-3">
                    <div class="sm:col-span-6 space-y-1">
                        <label class="block text-[11px] font-semibold text-slate-600">Mesin</label>
                        <select name="machines[0][machine_id]" required class="w-full text-sm rounded-lg border border-slate-300 px-3 py-1.5">
                            <option value="">-- Pilih Mesin --</option>
                            @foreach($machines as $mch)
                                <option value="{{ $mch->id }}">
                                    {{ $mch->name }} ({{ $mch->code }} - {{ number_format($mch->power_kw, 2) }} kW)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-3 space-y-1">
                        <label class="block text-[11px] font-semibold text-slate-600">Lama Pakai (Jam)</label>
                        <input type="number" step="0.001" name="machines[0][hours]" required placeholder="1.5" class="w-full text-sm rounded-lg border border-slate-300 px-3 py-1.5">
                    </div>
                    <div class="sm:col-span-3 space-y-1">
                        <label class="block text-[11px] font-semibold text-slate-600">Tarif / Biaya per Jam (Rp)</label>
                        <input type="number" step="0.01" name="machines[0][rate_per_hour]" placeholder="15000" class="w-full text-sm rounded-lg border border-slate-300 px-3 py-1.5">
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="button" onclick="addMachineRow()" class="text-xs font-semibold text-brand-800 hover:text-brand-950 flex items-center gap-1">
                    + Tambah Baris Mesin
                </button>
            </div>
        </x-card>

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

<script>
let matIdx = 1;
function addMaterialRow() {
    const container = document.getElementById('materialRows');
    const row = document.createElement('div');
    row.className = 'material-row grid gap-3 sm:grid-cols-12 items-end border-b border-slate-100 pb-3';
    row.innerHTML = `
        <div class="sm:col-span-4 space-y-1">
            <input type="text" name="materials[${matIdx}][material_name]" required placeholder="Nama Bahan" class="w-full text-sm rounded-lg border border-slate-300 px-3 py-1.5">
        </div>
        <div class="sm:col-span-3 space-y-1">
            <select name="materials[${matIdx}][emission_factor_id]" class="w-full text-sm rounded-lg border border-slate-300 px-3 py-1.5">
                <option value="">-- Tanpa Faktor Emisi --</option>
                @foreach($materialFactors as $ef)
                    <option value="{{ $ef->id }}">{{ $ef->name }} ({{ number_format($ef->value_kg_co2e, 4) }} {{ $ef->unit }})</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 space-y-1">
            <input type="number" step="0.0001" name="materials[${matIdx}][quantity]" required placeholder="Kuantitas" class="w-full text-sm rounded-lg border border-slate-300 px-3 py-1.5">
        </div>
        <div class="sm:col-span-1 space-y-1">
            <input type="text" name="materials[${matIdx}][unit]" required value="kg" class="w-full text-sm rounded-lg border border-slate-300 px-3 py-1.5">
        </div>
        <div class="sm:col-span-2 space-y-1 flex gap-2">
            <input type="number" step="0.01" name="materials[${matIdx}][unit_cost]" placeholder="Biaya" class="w-full text-sm rounded-lg border border-slate-300 px-3 py-1.5">
            <button type="button" onclick="this.closest('.material-row').remove()" class="text-rose-600 hover:text-rose-800 text-xs px-1">✕</button>
        </div>
    `;
    container.appendChild(row);
    matIdx++;
}

let mchIdx = 1;
function addMachineRow() {
    const container = document.getElementById('machineRows');
    const row = document.createElement('div');
    row.className = 'machine-row grid gap-3 sm:grid-cols-12 items-end border-b border-slate-100 pb-3';
    row.innerHTML = `
        <div class="sm:col-span-6 space-y-1">
            <select name="machines[${mchIdx}][machine_id]" required class="w-full text-sm rounded-lg border border-slate-300 px-3 py-1.5">
                <option value="">-- Pilih Mesin --</option>
                @foreach($machines as $mch)
                    <option value="{{ $mch->id }}">{{ $mch->name }} ({{ $mch->code }} - {{ number_format($mch->power_kw, 2) }} kW)</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-3 space-y-1">
            <input type="number" step="0.001" name="machines[${mchIdx}][hours]" required placeholder="Jam Pakai" class="w-full text-sm rounded-lg border border-slate-300 px-3 py-1.5">
        </div>
        <div class="sm:col-span-3 space-y-1 flex gap-2">
            <input type="number" step="0.01" name="machines[${mchIdx}][rate_per_hour]" placeholder="Tarif/Jam" class="w-full text-sm rounded-lg border border-slate-300 px-3 py-1.5">
            <button type="button" onclick="this.closest('.machine-row').remove()" class="text-rose-600 hover:text-rose-800 text-xs px-1">✕</button>
        </div>
    `;
    container.appendChild(row);
    mchIdx++;
}
</script>
@endsection
