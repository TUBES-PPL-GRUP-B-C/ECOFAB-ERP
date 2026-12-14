<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\EcoPassportService;
use Illuminate\View\View;

class PublicEcoPassportController extends Controller
{
    public function __invoke(string $kode, EcoPassportService $service): View
    {
        $resolution = $service->resolvePublicPassport($kode);

        if ($resolution['status'] === 'published' && $resolution['data'] !== null) {
            return view('public.passport_scan', [
                'kode' => $kode,
                'passportStatus' => 'published',
                'passport' => $resolution['data'],
                'isSample' => false,
            ]);
        }

        if ($kode === 'sample') {
            return view('public.passport_scan', [
                'kode' => $kode,
                'passportStatus' => 'sample',
                'passport' => $this->samplePassportData($service),
                'isSample' => true,
            ]);
        }

        return view('public.passport_scan', [
            'kode' => $kode,
            'passportStatus' => $resolution['status'],
            'passport' => null,
            'isSample' => false,
        ]);
    }

    /**
     * Payload pratinjau demo untuk tautan sampel publik (/passport/sample).
     *
     * @return array<string, mixed>
     */
    private function samplePassportData(EcoPassportService $service): array
    {
        return [
            'unique_code' => 'ECO-PASS-WO0013',
            'product_name' => 'Kursi Rotan Teras Alami',
            'product_sku' => 'PROD-KRT-01',
            'product_category' => 'Furnitur Rotan',
            'product_unit' => 'unit',
            'batch_number' => 'WO-0013',
            'produced_at' => now(),
            'emission_per_unit' => 4.2,
            'total_emission' => 42.0,
            'industry_baseline_kg' => 12.0,
            'saving_percent' => 65,
            'materials' => [
                [
                    'name' => 'Rotan Sega Cirebon',
                    'quantity' => 25.2,
                    'unit' => 'kg',
                    'supplier_name' => 'Koperasi Anyam Cirebon',
                    'origin_location' => 'Cirebon, Jawa Barat, Indonesia',
                    'emission_kg' => 1.8,
                ],
                [
                    'name' => 'Kayu Jati Tersertifikasi FSC',
                    'quantity' => 3.6,
                    'unit' => 'kg',
                    'supplier_name' => 'UD Jati Mandiri',
                    'origin_location' => 'Majalengka, Jawa Barat, Indonesia',
                    'emission_kg' => 2.1,
                ],
            ],
            'qr_svg' => $service->generateQrCode('sample'),
        ];
    }
}
