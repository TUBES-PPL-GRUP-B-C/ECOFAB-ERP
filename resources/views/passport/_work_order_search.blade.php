<form method="GET" action="{{ $searchAction }}" class="mb-4 space-y-1.5">
    <label for="work_order_search" class="block text-sm font-medium text-slate-700">Cari Work Order selesai</label>
    <div class="flex flex-wrap items-center gap-2">
        <input type="search" id="work_order_search" name="work_order_search" maxlength="100"
            value="{{ $workOrderSearch }}" placeholder="Nomor WO atau nama produk"
            @error('work_order_search') aria-invalid="true" aria-describedby="work_order_search_error" @enderror
            class="w-full rounded-lg border-slate-300 text-sm focus:border-brand-700 focus:ring-brand-700 sm:max-w-xs">
        <button type="submit" class="rounded-lg border border-brand-800 px-3 py-2 text-sm font-semibold text-brand-800">Cari Work Order</button>
        @if ($workOrderSearch !== '')
            <a href="{{ $searchAction }}" class="text-sm text-brand-800 underline">Hapus pencarian</a>
        @endif
    </div>
    @error('work_order_search')
        <p id="work_order_search_error" class="text-sm text-red-600" role="alert">{{ $message }}</p>
    @enderror
    @if ($workOrders->count() >= 25)
        <p class="text-sm text-slate-600">Maksimal 25 hasil terbaru. Persempit pencarian jika Work Order belum terlihat.</p>
    @endif
</form>
