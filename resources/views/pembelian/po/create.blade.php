@extends('layouts.app')

@section('content')
<div class="max-w-5xl space-y-6">
    <x-page-header
        title="Buat Purchase Order"
        subtitle="Catat pesanan pembelian bahan baku baru sebagai Draft beserta rincian item material."
    >
        <x-slot:actions>
            <a href="{{ route('pembelian.po.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Kembali ke daftar
            </a>
        </x-slot:actions>
    </x-page-header>

    <x-card title="Form Purchase Order (Draft)" subtitle="PO baru disimpan sebagai Draft dan dapat diperbarui sebelum diajukan untuk persetujuan.">
        <form action="{{ route('pembelian.po.store') }}" method="POST" class="space-y-6">
            @csrf

            @include('pembelian.po._form')

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <a href="{{ route('pembelian.po.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" class="rounded-lg bg-brand-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-900">
                    Simpan Purchase Order
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection
