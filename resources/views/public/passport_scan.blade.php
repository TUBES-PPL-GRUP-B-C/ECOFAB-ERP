@extends('layouts.public')

@section('content')
<div class="max-w-xl mx-auto space-y-6">
    @if ($passport !== null)
        @if ($isSample)
            <div role="status" class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                <span class="font-bold">Mode Contoh Demo:</span> Halaman ini menampilkan pratinjau sampel Eco-Passport. Untuk melihat paspor produksi asli, pindai kode paspor berstatus <span class="font-semibold">Terbit</span>.
            </div>
        @endif

        <!-- Kartu Paspor Digital (FR-27) -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-sm relative overflow-hidden">
            <div class="h-2 w-full bg-gradient-to-r from-emerald-600 to-brand-900 absolute top-0 left-0"></div>

            <div class="flex items-start justify-between gap-4 pb-5 border-b border-slate-100">
                <div class="min-w-0">
                    <span class="inline-flex items-center text-[10px] font-bold tracking-widest uppercase {{ $isSample ? 'text-amber-800 bg-amber-50 border-amber-200' : 'text-emerald-700 bg-emerald-50 border-emerald-200' }} px-2.5 py-0.5 rounded-full border">
                        {{ $isSample ? 'Contoh Demo Eco-Passport' : 'Eco-Passport Resmi' }}
                    </span>
                    <h1 class="text-xl font-bold text-slate-900 mt-2 break-words">{{ $passport['product_name'] }}</h1>
                    <p class="text-xs text-slate-500 mt-1">
                        Batch: <span class="font-mono font-semibold text-slate-700">{{ $passport['batch_number'] }}</span>
                        @if ($passport['product_sku'])
                            &bull; SKU: <span class="font-mono">{{ $passport['product_sku'] }}</span>
                        @endif
                    </p>
                    <p class="text-[11px] text-slate-400 font-mono mt-0.5 break-all">Kode: {{ $passport['unique_code'] }}</p>
                </div>

                <div class="shrink-0 rounded-2xl bg-slate-50 border border-slate-200/80 p-2 [&_svg]:w-20 [&_svg]:h-20 sm:[&_svg]:w-24 sm:[&_svg]:h-24" aria-label="QR Code Eco-Passport">
                    {!! $passport['qr_svg'] !!}
                </div>
            </div>

            <div class="py-6 border-b border-slate-100 text-center">
                <span class="text-xs text-slate-500 uppercase tracking-wider font-semibold">Jejak Karbon Produk</span>
                <div class="mt-2 flex items-baseline justify-center space-x-1">
                    <span class="text-4xl font-black text-brand-900">{{ format_angka($passport['emission_per_unit'], 2) }}</span>
                    <span class="text-sm font-bold text-slate-600">kg CO₂e / {{ $passport['product_unit'] }}</span>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Total emisi batch: <span class="font-semibold text-slate-700">{{ format_emisi($passport['total_emission'], 2) }}</span>
                </p>
                @if ($passport['saving_percent'] !== null)
                    <p class="text-xs text-emerald-700 font-semibold mt-1.5">
                        &darr; {{ $passport['saving_percent'] }}% lebih rendah dibandingkan standar industri konvensional ({{ format_angka($passport['industry_baseline_kg'], 0) }} kg CO₂e)
                    </p>
                @endif
            </div>

            <!-- Rantai Pasok Bahan Baku (SDG 12.8 & NFR-11) -->
            <div class="pt-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">Transparansi Asal Bahan Baku</h2>
                    <span class="text-[11px] font-semibold text-emerald-700">Terverifikasi Batch</span>
                </div>

                @if (empty($passport['materials']))
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100 text-xs text-slate-500">
                        Rincian asal bahan baku untuk batch produksi ini belum dicatat.
                    </div>
                @else
                    <ul class="text-xs space-y-2 text-slate-600">
                        @foreach ($passport['materials'] as $material)
                            <li class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 border border-slate-100">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-800 break-words">
                                        {{ $material['name'] }}
                                        <span class="font-normal text-slate-500">({{ format_angka($material['quantity'], 2) }} {{ $material['unit'] }})</span>
                                    </p>
                                    @if ($material['supplier_name'] || $material['origin_location'])
                                        <p class="text-[11px] text-slate-500 mt-0.5 break-words">
                                            @if ($material['supplier_name'])
                                                Pemasok: {{ $material['supplier_name'] }}
                                            @endif
                                            @if ($material['supplier_name'] && $material['origin_location'])
                                                &bull;
                                            @endif
                                            @if ($material['origin_location'])
                                                Asal: {{ $material['origin_location'] }}
                                            @endif
                                        </p>
                                    @endif
                                </div>
                                <span class="font-mono text-emerald-700 font-bold whitespace-nowrap">
                                    {{ format_emisi($material['emission_kg'], 2) }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="mt-6 pt-5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
                <span class="text-slate-500">
                    Tanggal produksi: <strong class="text-slate-700">{{ format_tanggal($passport['produced_at'], 'd M Y') }}</strong>
                </span>
                <a href="{{ route('public.bursa.index') }}" class="inline-flex items-center justify-center rounded-xl bg-brand-900 px-4 py-2 font-semibold text-white hover:bg-brand-950 transition-colors">
                    Lihat Bursa Limbah EcoFab &rarr;
                </a>
            </div>

            <p class="mt-4 text-[11px] text-slate-400 text-center">
                Data diinput oleh pabrik berdasarkan catatan produksi aktual dan tidak menggantikan sertifikasi pihak ketiga.
            </p>
        </div>
    @else
        <!-- Halaman Tidak Tersedia untuk Kode Tidak Ditemukan, Draft, atau Ditarik -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-sm text-center space-y-4">
            <div class="mx-auto w-12 h-12 rounded-2xl bg-slate-100 text-slate-500 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"></path>
                </svg>
            </div>
            <div>
                <span class="inline-flex items-center text-[10px] font-bold tracking-widest uppercase text-slate-600 bg-slate-100 px-2.5 py-0.5 rounded-full">
                    {{ $passportStatus === 'withdrawn' ? 'Paspor Ditarik' : 'Tidak Tersedia' }}
                </span>
                <h1 class="text-xl font-bold text-slate-900 mt-3">Eco-Passport Tidak Tersedia</h1>
                <p class="text-sm text-slate-600 mt-2 leading-relaxed">
                    @if ($passportStatus === 'withdrawn')
                        Eco-Passport dengan kode <span class="font-mono font-semibold text-slate-800">{{ $kode }}</span> telah ditarik oleh penerbit dan tidak lagi berlaku untuk verifikasi publik.
                    @else
                        Kode Eco-Passport <span class="font-mono font-semibold text-slate-800">{{ $kode }}</span> tidak ditemukan atau belum diterbitkan untuk akses publik.
                    @endif
                </p>
            </div>
            <div class="pt-2">
                <a href="{{ route('public.bursa.index') }}" class="inline-flex items-center justify-center rounded-xl bg-brand-900 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-950 transition-colors">
                    Lihat Katalog Bursa Limbah &rarr;
                </a>
            </div>
        </div>
    @endif
</div>
@endsection
