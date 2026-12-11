@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header title="Detail Eco-Passport">
        <x-slot:actions>
            <a href="{{ route('passport.index') }}" class="text-sm font-semibold text-brand-800 hover:underline">Kembali ke daftar</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 md:grid-cols-2">
        <x-card title="Informasi Eco-Passport">
            <dl class="space-y-3 text-sm text-slate-800">
                <div><dt class="font-semibold">Kode unik</dt><dd class="break-all font-mono">{{ $passport->unique_code }}</dd></div>
                <div><dt class="font-semibold">Work Order / batch</dt><dd>{{ $passport->workOrder->wo_number }}</dd></div>
                <div><dt class="font-semibold">Produk</dt><dd>{{ $passport->workOrder->product_name }}</dd></div>
                <div><dt class="font-semibold">Status</dt><dd>{{ \App\Models\EcoPassport::STATUS_LABELS[$passport->publication_status] ?? $passport->publication_status }}</dd></div>
            </dl>

            @if ($passport->isDraft())
                @canany(['passport.update', 'passport.delete'])
                    <div class="mt-5 flex flex-wrap items-center gap-4 border-t border-slate-100 pt-4">
                        @can('passport.update')
                            <a href="{{ route('passport.edit', $passport) }}" class="text-sm font-semibold text-brand-800 hover:underline">Edit draft</a>
                        @endcan
                        @can('passport.delete')
                            <form method="POST" action="{{ route('passport.destroy', $passport) }}" onsubmit="return confirm('Hapus draft Eco-Passport ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm font-semibold text-red-700 hover:underline">Hapus draft</button>
                            </form>
                        @endcan
                    </div>
                @endcanany
            @endif
        </x-card>

        <x-card title="Kode QR">
            <img src="{{ $qrImage }}" width="250" height="250" alt="Kode QR Eco-Passport" class="h-auto max-w-full">
            <div class="mt-4 flex flex-wrap gap-4 text-sm font-semibold text-brand-800">
                <a href="{{ $qrImage }}" download="{{ $passport->unique_code }}.svg" class="hover:underline">Unduh QR (SVG)</a>
                <a href="{{ route('public.passport.show', ['kode' => $passport->unique_code]) }}" class="hover:underline">Buka halaman publik</a>
            </div>
            @if ($passport->publication_status !== \App\Models\EcoPassport::STATUS_PUBLISHED)
                <p class="mt-3 text-sm text-slate-600">Data paspor tersedia untuk publik setelah paspor terbit.</p>
            @endif
        </x-card>
    </div>
</div>
@endsection
