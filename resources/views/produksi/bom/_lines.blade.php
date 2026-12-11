{{--
    Detail Green BoM (bahan & mesin) yang dipakai form create dan edit.
    Bila validasi gagal, baris diisi ulang dari old() agar input tidak hilang.
--}}
@php
    $hasOldInput = ! empty(session()->getOldInput());
    $materialRows = $hasOldInput
        ? (array) old('materials', [])
        : (isset($bom)
            ? $bom->materials->map(fn ($line) => $line->only(['material_name', 'emission_factor_id', 'quantity', 'unit', 'unit_cost']))->all()
            : [['unit' => 'kg']]);
    $machineRows = $hasOldInput
        ? (array) old('machines', [])
        : (isset($bom)
            ? $bom->machines->map(fn ($line) => $line->only(['machine_id', 'hours', 'rate_per_hour']))->all()
            : []);
    $inputClass = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900';
@endphp

<x-card title="1. Bahan Baku & Material" subtitle="Minimal satu bahan. Satuan bahan harus sama dengan satuan faktor emisi yang dipilih (contoh: faktor kg CO₂e/kg memakai satuan kg).">
    @error('materials')
        <p class="mb-3 text-xs font-medium text-rose-600">{{ $message }}</p>
    @enderror

    <div id="materialRows" class="space-y-3">
        @foreach($materialRows as $index => $row)
            @include('produksi.bom._material_row', ['index' => $index, 'row' => (array) $row])
        @endforeach
    </div>

    <template id="materialRowTemplate">
        @include('produksi.bom._material_row', ['index' => '__INDEX__', 'row' => []])
    </template>

    <div class="mt-4">
        <button type="button" onclick="addBomRow('materialRows', 'materialRowTemplate')" class="flex items-center gap-1 text-xs font-semibold text-brand-800 hover:text-brand-950">
            + Tambah Baris Bahan
        </button>
    </div>
</x-card>

<x-card title="2. Penggunaan Mesin & Konsumsi Energi Listrik" subtitle="Opsional. Emisi mesin = jam pakai × daya (kW) × faktor emisi listrik mesin. Tarif per jam diisi manual.">
    <div id="machineRows" class="space-y-3">
        @foreach($machineRows as $index => $row)
            @include('produksi.bom._machine_row', ['index' => $index, 'row' => (array) $row])
        @endforeach
    </div>

    <template id="machineRowTemplate">
        @include('produksi.bom._machine_row', ['index' => '__INDEX__', 'row' => []])
    </template>

    <div class="mt-4">
        <button type="button" onclick="addBomRow('machineRows', 'machineRowTemplate')" class="flex items-center gap-1 text-xs font-semibold text-brand-800 hover:text-brand-950">
            + Tambah Baris Mesin
        </button>
    </div>
</x-card>

<script>
    // Indeks unik per baris baru agar tidak bertabrakan dengan baris dari old()/database.
    let bomRowSeq = Date.now();
    function addBomRow(containerId, templateId) {
        const html = document.getElementById(templateId).innerHTML.replaceAll('__INDEX__', bomRowSeq++);
        document.getElementById(containerId).insertAdjacentHTML('beforeend', html);
    }
</script>
