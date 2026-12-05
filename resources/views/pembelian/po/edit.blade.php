@extends('layouts.app')

@section('content')
<div class="max-w-5xl space-y-6">
    <x-page-header
        title="Ubah Purchase Order"
        :subtitle="'Perbarui dokumen ' . $purchaseOrder->po_number . ' (Status: Draft)'"
    >
        <x-slot:actions>
            <a href="{{ route('pembelian.po.show', $purchaseOrder) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Kembali ke detail
            </a>
        </x-slot:actions>
    </x-page-header>

    <x-card title="Form Perubahan Purchase Order" subtitle="Perubahan hanya diperbolehkan selama Purchase Order berstatus Draft.">
        <form action="{{ route('pembelian.po.update', $purchaseOrder) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            @include('pembelian.po._form', ['purchaseOrder' => $purchaseOrder])

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <a href="{{ route('pembelian.po.show', $purchaseOrder) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" class="rounded-lg bg-brand-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-900">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection
