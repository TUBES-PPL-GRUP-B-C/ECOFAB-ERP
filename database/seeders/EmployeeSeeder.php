<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('employees') || ! Schema::hasTable('departments')) {
            return;
        }

        $departments = Department::pluck('id', 'code');
        if ($departments->isEmpty()) {
            return;
        }

        $usersByEmail = Schema::hasTable('users')
            ? User::pluck('id', 'email')
            : collect();

        $employees = [
            [
                'employee_code' => 'EMP-2026-001',
                'department_code' => 'DEP-ADM',
                'user_email' => 'admin@ecofab.local',
                'name' => 'Budi Santoso',
                'position' => 'Direktur Operasional',
                'phone' => '0812-2000-0101',
                'address' => 'Jl. Cipto Mangunkusumo No. 18, Cirebon, Jawa Barat',
                'join_date' => '2024-01-10',
                'status' => 'active',
            ],
            [
                'employee_code' => 'EMP-2026-002',
                'department_code' => 'DEP-HR',
                'user_email' => 'hr@ecofab.local',
                'name' => 'Siti Rahmawati',
                'position' => 'Manajer SDM & Organisasi',
                'phone' => '0812-2000-0102',
                'address' => 'Jl. Kesambi Dalam No. 24, Cirebon, Jawa Barat',
                'join_date' => '2024-03-01',
                'status' => 'active',
            ],
            [
                'employee_code' => 'EMP-2026-003',
                'department_code' => 'DEP-PRC',
                'user_email' => 'pembelian@ecofab.local',
                'name' => 'Ahmad Hidayat',
                'position' => 'Koordinator Pengadaan',
                'phone' => '0812-2000-0103',
                'address' => 'Jl. Raya Plered No. 32, Cirebon, Jawa Barat',
                'join_date' => '2024-04-15',
                'status' => 'active',
            ],
            [
                'employee_code' => 'EMP-2026-004',
                'department_code' => 'DEP-GDG',
                'user_email' => 'gudang@ecofab.local',
                'name' => 'Bambang Wijaya',
                'position' => 'Kepala Gudang Material',
                'phone' => '0812-2000-0104',
                'address' => 'Jl. Tuparev Kav. 14, Cirebon, Jawa Barat',
                'join_date' => '2024-05-02',
                'status' => 'active',
            ],
            [
                'employee_code' => 'EMP-2026-005',
                'department_code' => 'DEP-PRD',
                'user_email' => 'produksi@ecofab.local',
                'name' => 'Eko Prasetyo',
                'position' => 'Supervisor Produksi Sirkular',
                'phone' => '0812-2000-0105',
                'address' => 'Jl. Pemuda Selatan No. 9, Cirebon, Jawa Barat',
                'join_date' => '2024-06-10',
                'status' => 'active',
            ],
            [
                'employee_code' => 'EMP-2026-006',
                'department_code' => 'DEP-PNJ',
                'user_email' => 'penjualan@ecofab.local',
                'name' => 'Dewi Lestari',
                'position' => 'Koordinator Penjualan & Bursa',
                'phone' => '0812-2000-0106',
                'address' => 'Jl. Kartini Barat No. 41, Cirebon, Jawa Barat',
                'join_date' => '2024-07-01',
                'status' => 'active',
            ],
            [
                'employee_code' => 'EMP-2026-007',
                'department_code' => 'DEP-PRD',
                'user_email' => null,
                'name' => 'Rangga Pratama',
                'position' => 'Operator Anyaman Rotan',
                'phone' => '0813-2100-0207',
                'address' => 'Desa Tegalwangi Blok II No. 7, Weru, Cirebon',
                'join_date' => '2025-02-12',
                'status' => 'active',
            ],
            [
                'employee_code' => 'EMP-2026-008',
                'department_code' => 'DEP-PRD',
                'user_email' => null,
                'name' => 'Nadia Kusuma',
                'position' => 'Inspektur Mutu & Finishing',
                'phone' => '0813-2100-0208',
                'address' => 'Perumahan Sumber Asri Blok C-11, Cirebon',
                'join_date' => '2025-05-19',
                'status' => 'active',
            ],
        ];

        foreach ($employees as $data) {
            $departmentId = $departments->get($data['department_code']);
            if ($departmentId === null) {
                continue;
            }

            $userId = $data['user_email'] !== null ? $usersByEmail->get($data['user_email']) : null;
            if ($userId !== null) {
                $claimedByOther = Employee::query()
                    ->where('user_id', $userId)
                    ->where('employee_code', '!=', $data['employee_code'])
                    ->exists();

                if ($claimedByOther) {
                    $userId = null;
                }
            }

            Employee::updateOrCreate(
                ['employee_code' => $data['employee_code']],
                [
                    'department_id' => $departmentId,
                    'user_id' => $userId,
                    'name' => $data['name'],
                    'position' => $data['position'],
                    'phone' => $data['phone'],
                    'address' => $data['address'],
                    'join_date' => $data['join_date'],
                    'status' => $data['status'],
                ]
            );
        }
    }
}
