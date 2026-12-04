@extends('layouts.app')

@section('content')
<div class="max-w-5xl space-y-6">
    <x-page-header title="Buat Pengiriman & Invoice" subtitle="Terbitkan surat jalan dan faktur penjualan dari Sales Order yang dikonfirmasi.">
        <x-slot:actions>
            <a href="{{ route('penjualan.pengiriman.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Kembali
            </a>
        </x-slot:actions>
    </x-page-header>

    <x-card title="Form Surat Jalan & Invoice">
        @if ($salesOrders->isEmpty())
            <x-empty-state
                title="Tidak ada Sales Order siap kirim"
                description="Pastikan sudah ada Sales Order berstatus Dikonfirmasi yang belum memiliki pengiriman aktif."
            />
        @else
            <form action="{{ route('penjualan.pengiriman.store') }}" method="POST" class="space-y-6">
                @csrf

                @include('penjualan.pengiriman._form')

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                    <a href="{{ route('penjualan.pengiriman.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Batal
                    </a>
                    <button type="submit" class="rounded-lg bg-brand-800 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-900">
                        Simpan Pengiriman & Invoice
                    </button>
                </div>
            </form>
        @endif
    </x-card>
</div>
@endsection
