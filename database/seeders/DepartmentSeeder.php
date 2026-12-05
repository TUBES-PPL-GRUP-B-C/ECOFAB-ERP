<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('departments')) {
            return;
        }

        $departments = [
            [
                'code' => 'DEP-ADM',
                'name' => 'Manajemen & Administrasi',
                'description' => 'Pengelolaan kebijakan pabrik, persetujuan pengadaan, dan tata kelola sistem ERP.',
            ],
            [
                'code' => 'DEP-HR',
                'name' => 'SDM & Organisasi',
                'description' => 'Pengelolaan struktur organisasi, data karyawan, jadwal shift, dan absensi.',
            ],
            [
                'code' => 'DEP-PRC',
                'name' => 'Pengadaan & Pembelian',
                'description' => 'Pengelolaan pemasok bahan baku sirkular, ketertelusuran asal bahan, dan Purchase Order.',
            ],
            [
                'code' => 'DEP-GDG',
                'name' => 'Gudang & Material Sirkular',
                'description' => 'Penerimaan barang GRN, pengendalian stok bahan baku, dan mutasi antar gudang.',
            ],
            [
                'code' => 'DEP-PRD',
                'name' => 'Produksi Sirkular',
                'description' => 'Operasional lini anyaman rotan, perakitan kayu FSC, Work Order, dan pencatatan limbah.',
            ],
            [
                'code' => 'DEP-PNJ',
                'name' => 'Penjualan & Komersial',
                'description' => 'Pengelolaan pelanggan, Sales Order, pengiriman, invoice, serta bursa limbah sirkular.',
            ],
        ];

        foreach ($departments as $department) {
            Department::updateOrCreate(
                ['code' => $department['code']],
                $department
            );
        }
    }
}
