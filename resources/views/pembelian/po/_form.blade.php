@php
    $purchaseOrder = $purchaseOrder ?? null;
    $materials = $materials ?? collect();
    $materialsAvailable = $materialsAvailable ?? false;
    $oldItems = old('items');

    if (is_array($oldItems)) {
        $items = array_values($oldItems);
    } elseif ($purchaseOrder && $purchaseOrder->items->isNotEmpty()) {
        $items = $purchaseOrder->items->map(fn ($item) => [
            'material_id' => $item->material_id,
            'qty' => (float) $item->qty,
            'unit_price' => (float) $item->unit_price,
        ])->all();
    } else {
        $items = [['material_id' => '', 'qty' => '', 'unit_price' => '']];
    }

    $inputClass = 'w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20';
    $cellClass = 'w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs text-slate-900 focus:border-brand-600 focus:ring-1 focus:ring-brand-500/20';
@endphp

<div class="grid gap-5 sm:grid-cols-3">
    <div class="space-y-1.5">
        <label for="po_number" class="block text-xs font-semibold text-slate-700">Nomor PO</label>
        <input
            type="text"
            id="po_number"
            name="po_number"
            value="{{ old('po_number', $purchaseOrder?->po_number ?? $poNumber ?? '') }}"
            placeholder="Contoh: PO-20261118-001"
            class="{{ $inputClass }} font-mono @error('po_number') border-rose-500 @enderror"
        >
        <p class="text-xs text-slate-500">Biarkan standar otomatis atau sesuaikan kode unik PO.</p>
        @error('po_number')
            <p class="text-xs font-medium text-rose-600" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="space-y-1.5">
        <label for="supplier_id" class="block text-xs font-semibold text-slate-700">
            Supplier <span class="text-rose-500">*</span>
        </label>
        <select
            id="supplier_id"
            name="supplier_id"
            required
            class="{{ $inputClass }} @error('supplier_id') border-rose-500 @enderror"
        >
            <option value="">-- Pilih Supplier --</option>
            @foreach ($suppliers as $supplier)
                <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $purchaseOrder?->supplier_id) === (string) $supplier->id)>
                    {{ $supplier->code }} — {{ $supplier->name }}
                </option>
            @endforeach
        </select>
        @error('supplier_id')
            <p class="text-xs font-medium text-rose-600" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="space-y-1.5">
        <label for="order_date" class="block text-xs font-semibold text-slate-700">
            Tanggal Order <span class="text-rose-500">*</span>
        </label>
        <input
            type="date"
            id="order_date"
            name="order_date"
            required
            value="{{ old('order_date', $purchaseOrder?->order_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
            class="{{ $inputClass }} @error('order_date') border-rose-500 @enderror"
        >
        @error('order_date')
            <p class="text-xs font-medium text-rose-600" role="alert">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="space-y-1.5">
    <label for="notes" class="block text-xs font-semibold text-slate-700">Catatan Pengadaan</label>
    <textarea
        id="notes"
        name="notes"
        rows="2"
        placeholder="Instruksi pengiriman, syarat kualitas, atau catatan tambahan (opsional)"
        class="{{ $inputClass }} @error('notes') border-rose-500 @enderror"
    >{{ old('notes', $purchaseOrder?->notes) }}</textarea>
    @error('notes')
        <p class="text-xs font-medium text-rose-600" role="alert">{{ $message }}</p>
    @enderror
</div>

<div class="pt-4 border-t border-slate-100">
    <div class="flex items-center justify-between mb-3">
        <div>
            <h4 class="text-sm font-bold text-slate-800">Rincian Item Bahan Baku <span class="text-rose-500">*</span></h4>
            <p class="text-xs text-slate-500">Pilih material, jumlah pesanan, dan harga satuan. Subtotal dan total dihitung otomatis.</p>
        </div>
        <button
            type="button"
            onclick="poAddRow()"
            class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200"
        >
            + Tambah Item
        </button>
    </div>

    @if (! $materialsAvailable || $materials->isEmpty())
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-800">
            Data master Material (<code class="font-mono">FR-10</code>) belum tersedia atau masih kosong. Tambahkan data material di modul Gudang sebelum menyimpan Purchase Order.
        </div>
    @endif

    @error('items')
        <p class="mb-3 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p>
    @enderror

    <div class="overflow-x-auto rounded-lg border border-slate-200">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs font-bold uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3" style="width: 40%;">Material Bahan Baku</th>
                    <th class="px-4 py-3" style="width: 15%;">Jumlah</th>
                    <th class="px-4 py-3" style="width: 20%;">Harga Satuan (Rp)</th>
                    <th class="px-4 py-3 text-right" style="width: 20%;">Subtotal</th>
                    <th class="px-4 py-3 text-center" style="width: 5%;">#</th>
                </tr>
            </thead>
            <tbody id="po-items-body" class="divide-y divide-slate-100 bg-white">
                @foreach ($items as $i => $item)
                    <tr class="po-item-row">
                        <td class="p-2">
                            <select
                                name="items[{{ $i }}][material_id]"
                                required
                                onchange="poPickMaterial(this)"
                                class="{{ $cellClass }} po-material-select @error("items.$i.material_id") border-rose-500 @enderror"
                            >
                                <option value="">-- Pilih Material --</option>
                                @foreach ($materials as $material)
                                    <option
                                        value="{{ $material->id }}"
                                        data-cost="{{ (float) $material->unit_cost }}"
                                        @selected((string) ($item['material_id'] ?? '') === (string) $material->id)
                                    >
                                        {{ $material->sku }} — {{ $material->name }} ({{ $material->unit }})
                                    </option>
                                @endforeach
                            </select>
                            @error("items.$i.material_id")
                                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </td>
                        <td class="p-2">
                            <input
                                type="number"
                                step="0.001"
                                min="0.001"
                                name="items[{{ $i }}][qty]"
                                value="{{ $item['qty'] ?? '' }}"
                                required
                                placeholder="0"
                                oninput="poRecalc()"
                                class="{{ $cellClass }} po-qty @error("items.$i.qty") border-rose-500 @enderror"
                            >
                            @error("items.$i.qty")
                                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </td>
                        <td class="p-2">
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="items[{{ $i }}][unit_price]"
                                value="{{ $item['unit_price'] ?? '' }}"
                                required
                                placeholder="0"
                                oninput="poRecalc()"
                                class="{{ $cellClass }} po-price @error("items.$i.unit_price") border-rose-500 @enderror"
                            >
                            @error("items.$i.unit_price")
                                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </td>
                        <td class="p-2 text-right text-xs font-semibold text-slate-700 po-subtotal">Rp 0</td>
                        <td class="p-2 text-center">
                            <button
                                type="button"
                                onclick="poRemoveRow(this)"
                                class="text-slate-400 hover:text-rose-600 font-bold text-lg"
                                title="Hapus baris"
                            >&times;</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-slate-50">
                <tr>
                    <td colspan="3" class="px-4 py-3 text-right text-xs font-bold uppercase text-slate-600">
                        Total Purchase Order (Estimasi)
                    </td>
                    <td class="px-4 py-3 text-right text-sm font-bold text-brand-900" id="po-total">Rp 0</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <p class="mt-2 text-xs text-slate-500">Subtotal tiap baris dan total PO dihitung ulang oleh server di dalam transaksi database saat disimpan.</p>
</div>

<script>
    let poIdx = {{ count($items) }};
    const poCellClass = @json($cellClass);
    const poMaterialOptionsHtml = @json(
        '<option value="">-- Pilih Material --</option>' . $materials->map(
            fn ($m) => '<option value="' . e($m->id) . '" data-cost="' . (float) $m->unit_cost . '">' . e($m->sku . ' — ' . $m->name . ' (' . $m->unit . ')') . '</option>'
        )->implode('')
    );

    function poPickMaterial(select) {
        const row = select.closest('.po-item-row');
        const opt = select.options[select.selectedIndex];
        const priceInput = row.querySelector('.po-price');

        if (select.value && opt && opt.dataset.cost !== undefined && (priceInput.value === '' || parseFloat(priceInput.value) === 0)) {
            priceInput.value = opt.dataset.cost;
            poRecalc();
        }
    }

    function poFormatRupiah(amount) {
        return 'Rp ' + Math.round(amount).toLocaleString('id-ID');
    }

    function poRecalc() {
        let total = 0;
        document.querySelectorAll('.po-item-row').forEach(function (row) {
            const qty = parseFloat(row.querySelector('.po-qty').value) || 0;
            const price = parseFloat(row.querySelector('.po-price').value) || 0;
            const subtotal = qty * price;
            total += subtotal;
            row.querySelector('.po-subtotal').textContent = poFormatRupiah(subtotal);
        });
        document.getElementById('po-total').textContent = poFormatRupiah(total);
    }

    function poAddRow() {
        const tr = document.createElement('tr');
        tr.className = 'po-item-row';
        tr.innerHTML = `
            <td class="p-2">
                <select name="items[${poIdx}][material_id]" required onchange="poPickMaterial(this)" class="${poCellClass} po-material-select">
                    ${poMaterialOptionsHtml}
                </select>
            </td>
            <td class="p-2">
                <input type="number" step="0.001" min="0.001" name="items[${poIdx}][qty]" required placeholder="0" oninput="poRecalc()" class="${poCellClass} po-qty">
            </td>
            <td class="p-2">
                <input type="number" step="0.01" min="0" name="items[${poIdx}][unit_price]" required placeholder="0" oninput="poRecalc()" class="${poCellClass} po-price">
            </td>
            <td class="p-2 text-right text-xs font-semibold text-slate-700 po-subtotal">Rp 0</td>
            <td class="p-2 text-center">
                <button type="button" onclick="poRemoveRow(this)" class="text-slate-400 hover:text-rose-600 font-bold text-lg" title="Hapus baris">&times;</button>
            </td>
        `;
        document.getElementById('po-items-body').appendChild(tr);
        poIdx++;
    }

    function poRemoveRow(btn) {
        if (document.querySelectorAll('.po-item-row').length > 1) {
            btn.closest('tr').remove();
            poRecalc();
        }
    }

    document.addEventListener('DOMContentLoaded', poRecalc);
</script>
