{{-- Satu baris bahan Green BoM. $index bisa berupa angka atau "__INDEX__" untuk template JS. --}}
<div class="material-row grid gap-3 border-b border-slate-100 pb-3 sm:grid-cols-12 sm:items-end">
    <div class="space-y-1 sm:col-span-4">
        <label class="block text-[11px] font-semibold text-slate-600">Nama Bahan</label>
        <input type="text" name="materials[{{ $index }}][material_name]" value="{{ $row['material_name'] ?? '' }}" required placeholder="Contoh: Serat Kapas Daur Ulang" class="{{ $inputClass }}">
    </div>
    <div class="space-y-1 sm:col-span-3">
        <label class="block text-[11px] font-semibold text-slate-600">Faktor Emisi</label>
        <select name="materials[{{ $index }}][emission_factor_id]" class="{{ $inputClass }}">
            <option value="">-- Tanpa Faktor Emisi --</option>
            @foreach($materialFactors as $ef)
                <option value="{{ $ef->id }}" @selected((string) ($row['emission_factor_id'] ?? '') === (string) $ef->id)>
                    {{ $ef->name }} ({{ format_kuantitas($ef->value_kg_co2e, 5) }} {{ $ef->unit }})
                </option>
            @endforeach
        </select>
    </div>
    <div class="space-y-1 sm:col-span-2">
        <label class="block text-[11px] font-semibold text-slate-600">Jumlah</label>
        <input type="number" step="0.0001" min="0" name="materials[{{ $index }}][quantity]" value="{{ $row['quantity'] ?? '' }}" required placeholder="0.5" class="{{ $inputClass }}">
    </div>
    <div class="space-y-1 sm:col-span-1">
        <label class="block text-[11px] font-semibold text-slate-600">Satuan</label>
        <input type="text" name="materials[{{ $index }}][unit]" value="{{ $row['unit'] ?? 'kg' }}" required class="{{ $inputClass }}">
    </div>
    <div class="space-y-1 sm:col-span-1">
        <label class="block text-[11px] font-semibold text-slate-600">Biaya (Rp)</label>
        <input type="number" step="0.01" min="0" name="materials[{{ $index }}][unit_cost]" value="{{ $row['unit_cost'] ?? '' }}" placeholder="25000" class="{{ $inputClass }}">
    </div>
    <div class="sm:col-span-1 sm:text-right">
        <button type="button" onclick="this.closest('.material-row').remove()" class="px-1 py-1.5 text-xs font-semibold text-rose-600 hover:text-rose-800">Hapus</button>
    </div>
    @foreach(['material_name', 'emission_factor_id', 'quantity', 'unit', 'unit_cost'] as $field)
        @error("materials.{$index}.{$field}")
            <p class="text-xs font-medium text-rose-600 sm:col-span-12">{{ $message }}</p>
        @enderror
    @endforeach
</div>
