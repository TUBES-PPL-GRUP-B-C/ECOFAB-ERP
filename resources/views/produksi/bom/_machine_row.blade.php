{{-- Satu baris mesin Green BoM. $index bisa berupa angka atau "__INDEX__" untuk template JS. --}}
<div class="machine-row grid gap-3 border-b border-slate-100 pb-3 sm:grid-cols-12 sm:items-end">
    <div class="space-y-1 sm:col-span-6">
        <label class="block text-[11px] font-semibold text-slate-600">Mesin</label>
        <select name="machines[{{ $index }}][machine_id]" required class="{{ $inputClass }}">
            <option value="">-- Pilih Mesin --</option>
            @foreach($machines as $machine)
                <option value="{{ $machine->id }}" @selected((string) ($row['machine_id'] ?? '') === (string) $machine->id)>
                    {{ $machine->name }} ({{ $machine->code }} - {{ format_kuantitas($machine->power_kw, 2) }} kW){{ $machine->status !== 'active' ? ' - ' . $machine->status_label : '' }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="space-y-1 sm:col-span-2">
        <label class="block text-[11px] font-semibold text-slate-600">Lama Pakai (Jam)</label>
        <input type="number" step="0.001" min="0" name="machines[{{ $index }}][hours]" value="{{ $row['hours'] ?? '' }}" required placeholder="1.5" class="{{ $inputClass }}">
    </div>
    <div class="space-y-1 sm:col-span-3">
        <label class="block text-[11px] font-semibold text-slate-600">Tarif per Jam (Rp)</label>
        <input type="number" step="0.01" min="0" name="machines[{{ $index }}][rate_per_hour]" value="{{ $row['rate_per_hour'] ?? '' }}" placeholder="15000" class="{{ $inputClass }}">
    </div>
    <div class="sm:col-span-1 sm:text-right">
        <button type="button" onclick="this.closest('.machine-row').remove()" class="px-1 py-1.5 text-xs font-semibold text-rose-600 hover:text-rose-800">Hapus</button>
    </div>
    @foreach(['machine_id', 'hours', 'rate_per_hour'] as $field)
        @error("machines.{$index}.{$field}")
            <p class="text-xs font-medium text-rose-600 sm:col-span-12">{{ $message }}</p>
        @enderror
    @endforeach
</div>
