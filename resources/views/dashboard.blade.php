@extends('layouts.app')

@section('content')
@php
    $monthLabel = format_tanggal(now(), 'F Y');
    $maxProductEmission = max(12.0, (float) ($productEmissions['items']->max('emission_per_unit') ?? 0));
@endphp
<div class="space-y-6">
    <x-page-header
        title="Konsol Eksekutif Manufaktur Sirkular"
        subtitle="Lantai Produksi Fasilitas Unit II - Cirebon Barat, Jawa Barat"
        badge="ISO 14044 Terverifikasi"
    >
        <x-slot:icon>
            <x-icon name="dashboard" class="w-5 h-5 text-emerald-400" />
        </x-slot:icon>

        <x-slot:actions>
            @if(app()->environment('local'))
                <div class="flex flex-wrap items-center bg-white p-1 rounded-xl border border-slate-200 shadow-2xs gap-1">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider px-2">SIMULASI PERAN:</span>
                    <a
                        href="{{ route('simulasi.peran', 'admin') }}"
                        class="px-2.5 py-1 text-xs font-semibold rounded-lg transition-colors {{ auth()->user()->hasRole('admin') ? 'bg-brand-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}"
                    >
                        Admin Pabrik
                    </a>
                    <a
                        href="{{ route('simulasi.peran', 'produksi') }}"
                        class="px-2.5 py-1 text-xs font-semibold rounded-lg transition-colors {{ auth()->user()->hasRole('produksi') ? 'bg-brand-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}"
                    >
                        Staf Operasional
                    </a>
                    <a
                        href="{{ route('simulasi.peran', 'penjualan') }}"
                        class="px-2.5 py-1 text-xs font-semibold rounded-lg transition-colors {{ auth()->user()->hasRole('penjualan') ? 'bg-brand-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}"
                    >
                        Staf Komersial
                    </a>
                </div>
            @endif
        </x-slot:actions>
    </x-page-header>

    <!-- Banner Ringkasan Sirkularitas -->
    <div class="rounded-2xl p-6 sm:p-7 bg-gradient-to-r from-brand-950 via-brand-900 to-emerald-900 text-white shadow-lg relative overflow-hidden">
        <div class="relative z-10 flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-2xl">
                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold tracking-wider uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 mb-3">
                    PABRIK MANUFAKTUR ROTAN & KAYU HIJAU CIREBON &bull; PERIODE {{ strtoupper($monthLabel) }}
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">Ringkasan Operasional & Jejak Karbon Sirkular</h2>
                <p class="text-xs sm:text-sm text-slate-200 mt-1.5 leading-relaxed">
                    Pantau akumulasi emisi produksi, status Work Order aktif, peringatan bahan baku di bawah batas minimum, serta pemulihan limbah sirkular melalui bursa terbuka.
                </p>
            </div>

            <div class="shrink-0 rounded-2xl bg-white/10 border border-white/15 backdrop-blur-xs px-5 py-4 min-w-[210px]">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-200">Tingkat Penyerapan Limbah</p>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-3xl font-black text-white">{{ format_angka($wasteTrend['absorption_rate'], 1) }}%</span>
                    <span class="text-xs text-emerald-300 font-semibold">6 bulan terakhir</span>
                </div>
                <p class="mt-1 text-[11px] text-slate-200">
                    {{ format_angka($wasteTrend['total_absorbed'], 1) }} dari {{ format_angka($wasteTrend['total_recorded'], 1) }} kg terserap
                </p>
            </div>
        </div>
        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-emerald-600/10 rounded-full blur-2xl pointer-events-none"></div>
    </div>

    <!-- 4 Kartu KPI Ringkasan Utama (FR-02) -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card
            title="Total Emisi Bulan Ini"
            :value="format_emisi($emissionSummary['monthly_kg'])"
            :badge="$emissionSummary['completed_count'] . ' WO Selesai'"
            badgeType="success"
            :subtext="'Akumulasi total: ' . format_emisi($emissionSummary['total_kg'])"
            accentColor="bg-emerald-600"
        >
            <x-slot:icon>
                <x-icon name="cloud" class="w-5 h-5" />
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card
            title="Work Order Aktif"
            :value="format_angka($workOrderSummary['active'])"
            :badge="$workOrderSummary['in_progress'] . ' Berjalan'"
            badgeType="info"
            :subtext="'Draft: ' . $workOrderSummary['draft'] . ' • Selesai: ' . $workOrderSummary['completed']"
            accentColor="bg-sky-600"
        >
            <x-slot:icon>
                <x-icon name="play-circle" class="w-5 h-5" />
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card
            title="Limbah Sirkular Tersedia"
            :value="format_angka($wasteSummary['available_listing_kg'], 1) . ' kg'"
            :badge="$wasteSummary['active_listings_count'] . ' Listing Aktif'"
            badgeType="success"
            :subtext="'Tercatat produksi: ' . format_angka($wasteSummary['available_record_kg'], 1) . ' kg'"
            accentColor="bg-brand-800"
        >
            <x-slot:icon>
                <x-icon name="recycle" class="w-5 h-5" />
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card
            title="Order Limbah Menunggu"
            :value="format_angka($wasteSummary['pending_orders_count'])"
            :badge="$wasteSummary['pending_orders_count'] > 0 ? 'Perlu Approval' : 'Terkendali'"
            :badgeType="$wasteSummary['pending_orders_count'] > 0 ? 'warning' : 'success'"
            :subtext="format_rupiah($wasteSummary['pending_orders_value']) . ' • ' . format_angka($wasteSummary['pending_orders_kg'], 1) . ' kg'"
            :accentColor="$wasteSummary['pending_orders_count'] > 0 ? 'bg-amber-500' : 'bg-emerald-600'"
        >
            <x-slot:icon>
                <x-icon name="inbox" class="w-5 h-5" />
            </x-slot:icon>
        </x-stat-card>
    </div>

    <!-- Baris Analitik: Stok Kritis, Emisi per Produk, Tren Pemulihan Limbah -->
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <!-- Peringatan Stok di Bawah Minimum -->
        <x-card
            title="Peringatan Stok Minimum"
            :subtitle="$lowStockSummary['count'] . ' dari ' . $lowStockSummary['total_materials'] . ' material di bawah batas'"
            accent="true"
            :accentColor="$lowStockSummary['count'] > 0 ? 'bg-rose-600' : 'bg-emerald-600'"
        >
            <x-slot:actions>
                @can('gudang.view')
                    <a href="{{ route('gudang.material.index') }}" class="text-xs font-semibold text-brand-800 hover:text-brand-950">
                        Lihat Material
                    </a>
                @endcan
            </x-slot:actions>

            @if($lowStockSummary['items']->isEmpty())
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 text-xs text-emerald-900">
                    <p class="font-bold">Seluruh stok material aman</p>
                    <p class="mt-1 text-emerald-700">Tidak ada bahan baku yang berada di bawah batas stok minimum saat ini.</p>
                </div>
            @else
                <div class="space-y-3">
                    @foreach($lowStockSummary['items'] as $item)
                        <div class="rounded-xl border {{ $item['is_critical'] ? 'border-rose-200 bg-rose-50/50' : 'border-amber-200 bg-amber-50/40' }} p-3.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-900 truncate">{{ $item['name'] }}</p>
                                    <p class="text-[11px] font-mono text-slate-500 mt-0.5">{{ $item['sku'] }} &bull; {{ $item['category'] }}</p>
                                </div>
                                <x-badge :status="$item['is_critical'] ? 'kritis' : 'menipis'">
                                    {{ $item['is_critical'] ? 'Kritis' : 'Menipis' }}
                                </x-badge>
                            </div>
                            <div class="mt-2.5 flex items-center justify-between text-xs">
                                <span class="font-semibold {{ $item['is_critical'] ? 'text-rose-700' : 'text-amber-800' }}">
                                    Sisa: {{ format_angka($item['current_stock'], 1) }} {{ $item['unit'] }}
                                </span>
                                <span class="text-slate-500">
                                    Min: {{ format_angka($item['min_stock'], 1) }} {{ $item['unit'] }}
                                </span>
                            </div>
                        </div>
                    @endforeach

                    @can('pembelian.create')
                        <a href="{{ route('pembelian.po.create') }}" class="mt-2 inline-flex w-full items-center justify-center rounded-xl bg-brand-900 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-950 transition-colors">
                            + Buat Purchase Order (PO) Cepat
                        </a>
                    @endcan
                </div>
            @endif
        </x-card>

        <!-- Emisi Karbon per Produk Jadi (Green BoM) -->
        <x-card
            title="Emisi Karbon per Produk Jadi"
            subtitle="Perbandingan kg CO₂e/unit dari resep Green BoM aktif"
            accent="true"
            accentColor="bg-emerald-600"
        >
            <x-slot:actions>
                @can('produksi.view')
                    <a href="{{ route('produksi.bom.index') }}" class="text-xs font-semibold text-brand-800 hover:text-brand-950">
                        Green BoM
                    </a>
                @endcan
            </x-slot:actions>

            @if($productEmissions['items']->isEmpty())
                <x-empty-state
                    title="Belum ada formula Green BoM"
                    description="Data perbandingan emisi per produk akan tampil setelah resep Green BoM dibuat."
                />
            @else
                <div class="space-y-4">
                    @foreach($productEmissions['items'] as $product)
                        @php
                            $barPercent = $maxProductEmission > 0
                                ? min(100, max(6, round(($product['emission_per_unit'] / $maxProductEmission) * 100)))
                                : 0;
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5 gap-2">
                                <div class="min-w-0">
                                    <span class="font-semibold text-slate-800 truncate block">{{ $product['name'] }}</span>
                                    <span class="text-[11px] text-slate-400 font-mono">{{ $product['sku'] }} &bull; v{{ $product['version'] }}</span>
                                </div>
                                <span class="font-bold text-brand-900 whitespace-nowrap">{{ format_emisi($product['emission_per_unit'], 2) }}</span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-brand-800" style="width: {{ $barPercent }}%"></div>
                            </div>
                        </div>
                    @endforeach

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-500">Rata-rata portofolio Green BoM</span>
                        <span class="font-bold text-emerald-800">{{ format_emisi($productEmissions['average_kg'], 2) }}</span>
                    </div>
                </div>
            @endif
        </x-card>

        <!-- Grafik Tren Pemulihan Limbah (Chart.js) -->
        <x-card
            title="Tren Pemulihan Limbah"
            subtitle="Volume tercatat vs terserap bursa 6 bulan terakhir (kg)"
            accent="true"
            accentColor="bg-brand-800"
        >
            <x-slot:actions>
                @can('bursa.view')
                    <a href="{{ route('bursa.order.index') }}" class="text-xs font-semibold text-brand-800 hover:text-brand-950">
                        Order Limbah
                    </a>
                @endcan
            </x-slot:actions>

            <div class="h-56 relative">
                <canvas id="waste-trend-chart" aria-label="Grafik tren pemulihan limbah 6 bulan terakhir"></canvas>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Total terserap 6 bulan</span>
                <span class="font-bold text-brand-900">{{ format_angka($wasteTrend['total_absorbed'], 1) }} kg ({{ format_angka($wasteTrend['absorption_rate'], 1) }}%)</span>
            </div>
        </x-card>
    </div>

    <!-- Baris Bawah: Work Order Terbaru & Identitas Pengguna -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-card title="Work Order Terbaru" subtitle="5 perintah produksi terkini beserta status dan emisi aktual">
                <x-slot:actions>
                    @can('produksi.view')
                        <a href="{{ route('produksi.wo.index') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Lihat Semua WO
                        </a>
                    @endcan
                </x-slot:actions>

                @if($workOrderSummary['recent']->isEmpty())
                    <x-empty-state
                        title="Belum ada Work Order"
                        description="Work Order produksi yang baru dibuat akan muncul pada ringkasan ini."
                    />
                @else
                    <x-table>
                        <x-slot:header>
                            <tr>
                                <th class="px-6 py-3.5">Nomor WO</th>
                                <th class="px-6 py-3.5">Produk</th>
                                <th class="px-6 py-3.5 text-right">Target</th>
                                <th class="px-6 py-3.5 text-right">Emisi Aktual</th>
                                <th class="px-6 py-3.5">Status</th>
                            </tr>
                        </x-slot:header>
                        @foreach($workOrderSummary['recent'] as $wo)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-6 py-4 font-mono font-semibold whitespace-nowrap">
                                    @can('produksi.view')
                                        <a href="{{ route('produksi.wo.show', $wo) }}" class="text-brand-800 hover:text-brand-950 hover:underline">{{ $wo->wo_number }}</a>
                                    @else
                                        <span class="text-slate-800">{{ $wo->wo_number }}</span>
                                    @endcan
                                </td>
                                <td class="px-6 py-4 text-slate-800">{{ $wo->product_name }}</td>
                                <td class="px-6 py-4 text-right text-slate-600 whitespace-nowrap">{{ format_angka($wo->target_quantity, 2) }}</td>
                                <td class="px-6 py-4 text-right font-semibold text-slate-800 whitespace-nowrap">
                                    {{ $wo->actual_emission !== null ? format_emisi($wo->actual_emission, 1) : '—' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @include('produksi.wo._status', ['status' => $wo->status, 'statuses' => \App\Models\WorkOrder::STATUSES])
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </x-card>
        </div>

        <!-- Informasi Pengguna & Hak Akses Aktif -->
        <div class="space-y-5">
            <x-card title="Pengguna Aktif" accent="true" accentColor="bg-brand-800">
                <div class="space-y-3">
                    <div class="flex items-center space-x-3">
                        <div class="w-12 h-12 rounded-xl bg-brand-900 text-white font-black text-lg flex items-center justify-center shrink-0">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <h4 class="font-bold text-slate-900 truncate">{{ auth()->user()->name }}</h4>
                            <p class="text-xs text-slate-500 truncate">{{ auth()->user()->email }}</p>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-500">Kelompok:</span>
                        <span class="font-bold text-emerald-800">{{ auth()->user()->kelompok_peran }}</span>
                    </div>
                </div>
            </x-card>

            <x-card title="Peran Sistem (RBAC)" accent="true" accentColor="bg-emerald-600">
                <div class="space-y-2">
                    <div class="flex flex-wrap gap-1.5">
                        @foreach(auth()->user()->roles as $r)
                            <x-badge status="selesai">{{ strtoupper($r->name) }}</x-badge>
                        @endforeach
                    </div>
                    <p class="text-xs text-slate-500 pt-2">
                        Akses menu sidebar dan tautan tindakan menyesuaikan dengan izin peran aktif Anda.
                    </p>
                </div>
            </x-card>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var canvas = document.getElementById('waste-trend-chart');
        if (!canvas || typeof window.Chart === 'undefined') return;

        var trend = @json($wasteTrend);

        new window.Chart(canvas, {
            type: 'bar',
            data: {
                labels: trend.labels,
                datasets: [
                    {
                        label: 'Tercatat (kg)',
                        data: trend.recorded,
                        backgroundColor: 'rgba(148, 163, 184, 0.45)',
                        borderColor: 'rgb(100, 116, 139)',
                        borderWidth: 1,
                        borderRadius: 6,
                    },
                    {
                        label: 'Terserap Bursa (kg)',
                        data: trend.absorbed,
                        backgroundColor: 'rgba(22, 163, 74, 0.85)',
                        borderColor: 'rgb(15, 92, 58)',
                        borderWidth: 1,
                        borderRadius: 6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 10,
                            font: { size: 11 }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { font: { size: 10 } },
                        grid: { color: 'rgba(226, 232, 240, 0.7)' }
                    },
                    x: {
                        ticks: { font: { size: 10 } },
                        grid: { display: false }
                    }
                }
            }
        });
    });
</script>
@endsection
