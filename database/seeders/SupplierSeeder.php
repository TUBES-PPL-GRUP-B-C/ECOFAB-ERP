<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('suppliers')) {
            return;
        }

        $suppliers = [
            [
                'code' => 'SUP-CRB-001',
                'name' => 'CV Rotan Lestari Cirebon',
                'contact_person' => 'Hendra Wijaya',
                'phone' => '0231-482190',
                'email' => 'sales@rotanlestari.id',
                'address' => 'Jl. Raya Tegalwangi No. 12, Plered, Cirebon',
                'city' => 'Cirebon',
                'province' => 'Jawa Barat',
                'country' => 'Indonesia',
                'status' => 'active',
            ],
            [
                'code' => 'SUP-JPR-002',
                'name' => 'UD Jati Mandiri Jepara',
                'contact_person' => 'Slamet Riyadi',
                'phone' => '0291-591844',
                'email' => 'info@jatimandiri.co.id',
                'address' => 'Jl. Raya Tahunan KM 4, Jepara',
                'city' => 'Jepara',
                'province' => 'Jawa Tengah',
                'country' => 'Indonesia',
                'status' => 'active',
            ],
            [
                'code' => 'SUP-BKS-003',
                'name' => 'PT Perekat Nusantara Hijau',
                'contact_person' => 'Ratna Sari',
                'phone' => '021-8890234',
                'email' => 'order@perekatnusantara.co.id',
                'address' => 'Kawasan Industri Jababeka Blok K-7, Bekasi',
                'city' => 'Bekasi',
                'province' => 'Jawa Barat',
                'country' => 'Indonesia',
                'status' => 'active',
            ],
            [
                'code' => 'SUP-TSM-004',
                'name' => 'Koperasi Bambu Priangan',
                'contact_person' => 'Asep Kurniawan',
                'phone' => '0265-332177',
                'email' => 'koperasi@bambupriangan.id',
                'address' => 'Jl. Rajapolah No. 88, Tasikmalaya',
                'city' => 'Tasikmalaya',
                'province' => 'Jawa Barat',
                'country' => 'Indonesia',
                'status' => 'active',
            ],
            [
                'code' => 'SUP-SBY-005',
                'name' => 'PT Logam Presisi Sirkular',
                'contact_person' => 'Darmawan Putra',
                'phone' => '031-8432910',
                'email' => 'cs@logampresisi.co.id',
                'address' => 'Jl. Rungkut Industri III No. 21, Surabaya',
                'city' => 'Surabaya',
                'province' => 'Jawa Timur',
                'country' => 'Indonesia',
                'status' => 'active',
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::updateOrCreate(
                ['code' => $supplier['code']],
                $supplier
            );
        }
    }
}
