@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header
        title="{{ $warehouse->name }}"
        subtitle="Kode: {{ $warehouse->code }} &bull; Status: {{ strtoupper($warehouse->status) }}"
    >
        <x-slot:actions>
            <a href="{{ route('gudang.gudang.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Kembali
            </a>
            @can('gudang.update')
                <a href="{{ route('gudang.gudang.edit', $warehouse->id) }}" class="rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-900">
                    Edit Data
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Rincian Informasi -->
        <x-card title="Spesifikasi Fasilitas">
            <dl class="divide-y divide-slate-100 text-sm">
                <div class="py-2.5 flex justify-between">
                    <dt class="text-slate-500">Kode Gudang</dt>
                    <dd class="font-mono font-bold text-slate-900">{{ $warehouse->code }}</dd>
                </div>
                <div class="py-2.5 flex justify-between">
                    <dt class="text-slate-500">Kapasitas</dt>
                    <dd class="font-semibold text-slate-900">{{ $warehouse->capacity ? format_angka($warehouse->capacity, 2) . ' m³' : 'Tidak Dibatasi' }}</dd>
                </div>
                <div class="py-2.5 flex justify-between">
                    <dt class="text-slate-500">Status</dt>
                    <dd>
                        <x-badge :status="$warehouse->status === 'active' ? 'aktif' : 'tidak_aktif'">
                            {{ $warehouse->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                        </x-badge>
                    </dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-slate-500 mb-1">Alamat Fasilitas</dt>
                    <dd class="text-slate-800 leading-relaxed">{{ $warehouse->address ?? 'Belum ada catatan alamat.' }}</dd>
                </div>
                <div class="py-2.5 flex justify-between">
                    <dt class="text-slate-500">Estimasi Nilai Inventaris</dt>
                    <dd class="font-bold text-brand-900">{{ format_rupiah($summary['total_value'] ?? 0) }}</dd>
                </div>
                @if(isset($summary['utilization_percent']) && $summary['utilization_percent'] !== null)
                    <div class="py-2.5 flex justify-between">
                        <dt class="text-slate-500">Utilisasi Kapasitas</dt>
                        <dd class="font-semibold text-slate-900">{{ format_angka($summary['utilization_percent'], 1) }}%</dd>
                    </div>
                @endif
            </dl>
        </x-card>

        <!-- Saldo Stok di Gudang Ini -->
        <div class="lg:col-span-2 space-y-6">
            <x-card title="Saldo Stok Bahan di Gudang Ini (FR-11)" subtitle="Kuantitas aktual material yang tersimpan di lokasi {{ $warehouse->code }}">
                @if($warehouse->materialStocks->isEmpty())
                    <x-empty-state title="Gudang masih kosong" description="Belum ada material yang tersimpan di fasilitas ini." />
                @else
                    <x-table>
                        <x-slot:header>
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold uppercase text-slate-600">SKU</th>
                                <th class="px-6 py-3 text-left text-xs font-bold uppercase text-slate-600">Nama Bahan</th>
                                <th class="px-6 py-3 text-left text-xs font-bold uppercase text-slate-600">Kategori</th>
                                <th class="px-6 py-3 text-right text-xs font-bold uppercase text-slate-600">Saldo Stok</th>
                                <th class="px-6 py-3 text-left text-xs font-bold uppercase text-slate-600">Satuan</th>
                            </tr>
                        </x-slot:header>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($warehouse->materialStocks as $st)
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-3 font-mono text-xs font-bold text-slate-700">{{ $st->material?->sku }}</td>
                                    <td class="px-6 py-3 text-sm font-semibold text-slate-900">{{ $st->material?->name }}</td>
                                    <td class="px-6 py-3 text-xs text-slate-500">{{ $st->material?->category }}</td>
                                    <td class="whitespace-nowrap px-6 py-3 text-right text-sm font-bold text-slate-900">{{ format_angka($st->qty, 2) }}</td>
                                    <td class="whitespace-nowrap px-6 py-3 text-xs text-slate-600">{{ $st->material?->unit }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </x-card>

            @if(isset($recentMovements))
                <x-card title="Riwayat Mutasi Gudang (10 Terakhir)" subtitle="Pergerakan masuk, keluar, dan transfer di gudang {{ $warehouse->code }}">
                    @if($recentMovements->isEmpty())
                        <x-empty-state title="Belum ada aktivitas mutasi" description="Riwayat pergerakan stok di gudang ini akan muncul di sini." />
                    @else
                        <x-table>
                            <x-slot:header>
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-bold uppercase text-slate-600">Waktu</th>
                                    <th class="px-6 py-3 text-center text-xs font-bold uppercase text-slate-600">Tipe</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold uppercase text-slate-600">Material</th>
                                    <th class="px-6 py-3 text-right text-xs font-bold uppercase text-slate-600">Qty</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold uppercase text-slate-600">Referensi</th>
                                </tr>
                            </x-slot:header>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach($recentMovements as $mov)
                                    @php
                                        $movBadge = match($mov->type) {
                                            'in' => 'selesai',
                                            'out' => 'kritis',
                                            'transfer' => 'proses',
                                            default => 'menunggu',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="whitespace-nowrap px-6 py-3 text-xs text-slate-600">{{ format_tanggal($mov->movement_date, 'd M Y H:i') }}</td>
                                        <td class="whitespace-nowrap px-6 py-3 text-center">
                                            <x-badge :status="$movBadge">{{ strtoupper($mov->type) }}</x-badge>
                                        </td>
                                        <td class="px-6 py-3 text-sm font-semibold text-slate-900">{{ $mov->material?->name ?? '-' }}</td>
                                        <td class="whitespace-nowrap px-6 py-3 text-right text-sm font-bold text-slate-900">{{ format_angka($mov->qty, 2) }}</td>
                                        <td class="px-6 py-3 text-xs text-slate-500">
                                            <a href="{{ route('gudang.mutasi.show', $mov->id) }}" class="font-semibold text-brand-800 hover:underline">{{ $mov->reference_type ?? '-' }}</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </x-table>
                    @endif
                </x-card>
            @endif
        </div>
    </div>
</div>
@endsection
