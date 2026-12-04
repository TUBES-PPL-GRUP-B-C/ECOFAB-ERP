@php
    $delivery = $delivery ?? null;
    $isEdit = $delivery !== null;
    $inputClass = 'w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20';
    $statusOptions = $isEdit
        ? collect(\App\Models\Delivery::STATUSES)->reject(fn ($label, $key) => $delivery->status === 'shipped' && $key === 'draft')->all()
        : [
            'draft' => \App\Models\Delivery::STATUSES['draft'],
            'shipped' => \App\Models\Delivery::STATUSES['shipped'],
            'delivered' => \App\Models\Delivery::STATUSES['delivered'],
        ];
@endphp

<div class="grid gap-5 sm:grid-cols-3">
    <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-slate-700">Nomor Surat Jalan</label>
        <input type="text" value="{{ $delivery?->delivery_number ?? $deliveryNumber ?? '' }}" disabled
            class="{{ $inputClass }} bg-slate-50 font-mono text-slate-500">
        <p class="text-xs text-slate-500">Dibuat otomatis oleh sistem saat disimpan.</p>
    </div>

    <div class="space-y-1.5">
        <label for="sales_order_id" class="block text-xs font-semibold text-slate-700">
            Sales Order <span class="text-rose-500">*</span>
        </label>
        @if ($isEdit)
            <input type="text"
                value="{{ $delivery->salesOrder?->so_number }} — {{ $delivery->salesOrder?->customer?->name }}"
                disabled class="{{ $inputClass }} bg-slate-50 text-slate-600">
        @else
            <select id="sales_order_id" name="sales_order_id" required
                class="{{ $inputClass }} @error('sales_order_id') border-rose-500 @enderror">
                <option value="">-- Pilih Sales Order (Dikonfirmasi) --</option>
                @foreach ($salesOrders as $so)
                    <option value="{{ $so->id }}"
                        data-address="{{ $so->customer?->address ?? '' }}"
                        @selected((string) old('sales_order_id', $selectedSalesOrderId ?? null) === (string) $so->id)>
                        {{ $so->so_number }} — {{ $so->customer?->name }} ({{ format_rupiah($so->total_amount) }})
                    </option>
                @endforeach
            </select>
            @error('sales_order_id')
                <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        @endif
    </div>

    <div class="space-y-1.5">
        <label for="delivery_date" class="block text-xs font-semibold text-slate-700">
            Tanggal Kirim <span class="text-rose-500">*</span>
        </label>
        <input type="date" id="delivery_date" name="delivery_date" required
            value="{{ old('delivery_date', $delivery?->delivery_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
            class="{{ $inputClass }} @error('delivery_date') border-rose-500 @enderror">
        @error('delivery_date')
            <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="grid gap-5 sm:grid-cols-3">
    <div class="space-y-1.5">
        <label for="warehouse_id" class="block text-xs font-semibold text-slate-700">Gudang Asal</label>
        @if ($isEdit && $delivery->stock_deducted_at !== null)
            <input type="text" value="{{ $delivery->warehouse?->name ?? 'Semua Gudang' }}" disabled
                class="{{ $inputClass }} bg-slate-50 text-slate-500">
            <p class="text-xs text-slate-500">Gudang terkunci karena stok sudah dipotong.</p>
        @else
            <select id="warehouse_id" name="warehouse_id" class="{{ $inputClass }} @error('warehouse_id') border-rose-500 @enderror">
                <option value="">-- Opsional / Semua Gudang --</option>
                @foreach ($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" @selected((string) old('warehouse_id', $delivery?->warehouse_id) === (string) $warehouse->id)>
                        {{ $warehouse->code }} — {{ $warehouse->name }}
                    </option>
                @endforeach
            </select>
            @error('warehouse_id')
                <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        @endif
    </div>

    <div class="space-y-1.5">
        <label for="status" class="block text-xs font-semibold text-slate-700">
            Status Pengiriman <span class="text-rose-500">*</span>
        </label>
        <select id="status" name="status" required class="{{ $inputClass }} @error('status') border-rose-500 @enderror">
            @foreach ($statusOptions as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $delivery?->status ?? 'draft') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('status')
            <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="space-y-1.5">
        <label for="driver" class="block text-xs font-semibold text-slate-700">Nama Sopir</label>
        <input type="text" id="driver" name="driver" value="{{ old('driver', $delivery?->driver) }}"
            placeholder="Contoh: Agus Supriatna" class="{{ $inputClass }} @error('driver') border-rose-500 @enderror">
        @error('driver')
            <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="grid gap-5 sm:grid-cols-3">
    <div class="space-y-1.5">
        <label for="vehicle_no" class="block text-xs font-semibold text-slate-700">Nomor Kendaraan</label>
        <input type="text" id="vehicle_no" name="vehicle_no" value="{{ old('vehicle_no', $delivery?->vehicle_no) }}"
            placeholder="Contoh: E 1234 AB" class="{{ $inputClass }} @error('vehicle_no') border-rose-500 @enderror">
        @error('vehicle_no')
            <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="space-y-1.5 sm:col-span-2">
        <label for="ship_address" class="block text-xs font-semibold text-slate-700">
            Alamat Pengiriman <span class="text-rose-500">*</span>
        </label>
        <textarea id="ship_address" name="ship_address" rows="2" required
            placeholder="Alamat tujuan pengiriman barang"
            class="{{ $inputClass }} @error('ship_address') border-rose-500 @enderror">{{ old('ship_address', $delivery?->ship_address) }}</textarea>
        @error('ship_address')
            <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-4">
    <div>
        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">Pengaturan Invoice Penjualan</h4>
        <p class="text-xs text-slate-500 mt-0.5">Invoice otomatis dibuat berdasarkan nilai Sales Order (pembayaran dicatat di luar sistem).</p>
    </div>

    @if (! $isEdit)
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="space-y-1.5">
                <label for="issue_date" class="block text-xs font-semibold text-slate-700">Tanggal Terbit Invoice</label>
                <input type="date" id="issue_date" name="issue_date"
                    value="{{ old('issue_date', now()->format('Y-m-d')) }}"
                    class="{{ $inputClass }} @error('issue_date') border-rose-500 @enderror">
                @error('issue_date')
                    <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="due_date" class="block text-xs font-semibold text-slate-700">Tanggal Jatuh Tempo</label>
                <input type="date" id="due_date" name="due_date"
                    value="{{ old('due_date') }}"
                    class="{{ $inputClass }} @error('due_date') border-rose-500 @enderror">
                @error('due_date')
                    <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    @elseif ($delivery->invoice)
        <div class="grid gap-5 sm:grid-cols-4">
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-slate-700">Nomor Invoice</label>
                <input type="text" value="{{ $delivery->invoice->invoice_number }}" disabled
                    class="{{ $inputClass }} bg-white font-mono text-slate-600">
            </div>

            <div class="space-y-1.5">
                <label for="due_date" class="block text-xs font-semibold text-slate-700">Jatuh Tempo</label>
                <input type="date" id="due_date" name="due_date"
                    value="{{ old('due_date', $delivery->invoice->due_date?->format('Y-m-d')) }}"
                    class="{{ $inputClass }} @error('due_date') border-rose-500 @enderror">
                @error('due_date')
                    <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="payment_status" class="block text-xs font-semibold text-slate-700">Status Pembayaran</label>
                <select id="payment_status" name="payment_status" class="{{ $inputClass }} @error('payment_status') border-rose-500 @enderror">
                    @foreach (\App\Models\Invoice::PAYMENT_STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected(old('payment_status', $delivery->invoice->payment_status) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('payment_status')
                    <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="paid_at" class="block text-xs font-semibold text-slate-700">Tanggal Lunas</label>
                <input type="date" id="paid_at" name="paid_at"
                    value="{{ old('paid_at', $delivery->invoice->paid_at?->format('Y-m-d')) }}"
                    class="{{ $inputClass }} @error('paid_at') border-rose-500 @enderror">
                @error('paid_at')
                    <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    @endif
</div>

@if (! ($stockIntegrated ?? false))
    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
        Integrasi tabel stok produk jadi (<code class="font-mono">product_stocks</code>) belum tersedia di branch ini. Pemotongan stok otomatis saat status <code class="font-mono">Dikirim</code> / <code class="font-mono">Terkirim</code> (<code class="font-mono">ProductStockDispatcher</code>) akan aktif otomatis setelah tabel tersebut tersedia.
    </div>
@endif

@if (! $isEdit)
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const soSelect = document.getElementById('sales_order_id');
            const shipAddress = document.getElementById('ship_address');
            if (!soSelect || !shipAddress) return;

            function syncShipAddress() {
                if (shipAddress.value.trim() !== '') return;
                const opt = soSelect.options[soSelect.selectedIndex];
                if (opt && opt.dataset.address) {
                    shipAddress.value = opt.dataset.address;
                }
            }

            soSelect.addEventListener('change', function () {
                const opt = soSelect.options[soSelect.selectedIndex];
                if (opt && opt.dataset.address) {
                    shipAddress.value = opt.dataset.address;
                }
            });

            syncShipAddress();
        });
    </script>
@endif
