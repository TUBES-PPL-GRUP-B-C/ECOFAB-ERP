<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class AttendanceSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('attendances') || ! Schema::hasTable('employees')) {
            return;
        }

        $employees = Employee::pluck('id', 'employee_code');
        if ($employees->isEmpty()) {
            return;
        }

        $monthPrefix = now()->format('Y-m');

        $patterns = [
            'EMP-2026-001' => [
                ['day' => '02', 'shift' => 'Pagi', 'check_in' => '07:55', 'check_out' => '16:30', 'status' => 'hadir', 'notes' => 'Rapat evaluasi produksi mingguan.'],
                ['day' => '03', 'shift' => 'Pagi', 'check_in' => '08:00', 'check_out' => '16:15', 'status' => 'hadir', 'notes' => null],
                ['day' => '04', 'shift' => 'Pagi', 'check_in' => '07:50', 'check_out' => '16:20', 'status' => 'hadir', 'notes' => 'Review pengadaan bahan baku FSC.'],
                ['day' => '05', 'shift' => 'Pagi', 'check_in' => '08:05', 'check_out' => '16:10', 'status' => 'hadir', 'notes' => null],
                ['day' => '06', 'shift' => 'Pagi', 'check_in' => '07:58', 'check_out' => '16:00', 'status' => 'hadir', 'notes' => null],
            ],
            'EMP-2026-002' => [
                ['day' => '02', 'shift' => 'Pagi', 'check_in' => '07:50', 'check_out' => '16:05', 'status' => 'hadir', 'notes' => 'Rekap jadwal shift awal bulan.'],
                ['day' => '03', 'shift' => 'Pagi', 'check_in' => '07:55', 'check_out' => '16:00', 'status' => 'hadir', 'notes' => null],
                ['day' => '04', 'shift' => 'Pagi', 'check_in' => null, 'check_out' => null, 'status' => 'izin', 'notes' => 'Izin keperluan administrasi keluarga.'],
                ['day' => '05', 'shift' => 'Pagi', 'check_in' => '08:00', 'check_out' => '16:10', 'status' => 'hadir', 'notes' => null],
                ['day' => '06', 'shift' => 'Pagi', 'check_in' => '07:52', 'check_out' => '16:00', 'status' => 'hadir', 'notes' => null],
            ],
            'EMP-2026-003' => [
                ['day' => '02', 'shift' => 'Pagi', 'check_in' => '08:00', 'check_out' => '16:15', 'status' => 'hadir', 'notes' => 'Koordinasi PO supplier Cirebon & Jepara.'],
                ['day' => '03', 'shift' => 'Pagi', 'check_in' => '07:58', 'check_out' => '16:05', 'status' => 'hadir', 'notes' => null],
                ['day' => '04', 'shift' => 'Pagi', 'check_in' => '08:02', 'check_out' => '16:10', 'status' => 'hadir', 'notes' => null],
                ['day' => '05', 'shift' => 'Pagi', 'check_in' => null, 'check_out' => null, 'status' => 'sakit', 'notes' => 'Istirahat dengan surat keterangan dokter.'],
                ['day' => '06', 'shift' => 'Pagi', 'check_in' => '08:00', 'check_out' => '16:00', 'status' => 'hadir', 'notes' => null],
            ],
            'EMP-2026-004' => [
                ['day' => '02', 'shift' => 'Pagi', 'check_in' => '07:45', 'check_out' => '16:00', 'status' => 'hadir', 'notes' => 'Penerimaan GRN bahan baku rotan.'],
                ['day' => '03', 'shift' => 'Pagi', 'check_in' => '07:50', 'check_out' => '16:00', 'status' => 'hadir', 'notes' => null],
                ['day' => '04', 'shift' => 'Siang', 'check_in' => '13:55', 'check_out' => '21:50', 'status' => 'hadir', 'notes' => 'Stock opname gudang penyangga.'],
                ['day' => '05', 'shift' => 'Pagi', 'check_in' => '07:55', 'check_out' => '16:05', 'status' => 'hadir', 'notes' => null],
                ['day' => '06', 'shift' => 'Pagi', 'check_in' => '07:50', 'check_out' => '16:00', 'status' => 'hadir', 'notes' => null],
            ],
            'EMP-2026-005' => [
                ['day' => '02', 'shift' => 'Pagi', 'check_in' => '07:45', 'check_out' => '16:15', 'status' => 'hadir', 'notes' => 'Pengawasan lini anyaman rotan.'],
                ['day' => '03', 'shift' => 'Siang', 'check_in' => '13:55', 'check_out' => '22:00', 'status' => 'hadir', 'notes' => 'Target penyelesaian Work Order batch A.'],
                ['day' => '04', 'shift' => 'Siang', 'check_in' => '14:00', 'check_out' => '22:05', 'status' => 'hadir', 'notes' => null],
                ['day' => '05', 'shift' => 'Pagi', 'check_in' => '07:55', 'check_out' => '16:10', 'status' => 'hadir', 'notes' => null],
                ['day' => '06', 'shift' => 'Pagi', 'check_in' => '07:50', 'check_out' => '16:00', 'status' => 'hadir', 'notes' => null],
            ],
            'EMP-2026-006' => [
                ['day' => '02', 'shift' => 'Pagi', 'check_in' => '08:00', 'check_out' => '16:00', 'status' => 'hadir', 'notes' => null],
                ['day' => '03', 'shift' => 'Pagi', 'check_in' => '08:05', 'check_out' => '16:10', 'status' => 'hadir', 'notes' => 'Tindak lanjut pesanan bursa limbah.'],
                ['day' => '04', 'shift' => 'Pagi', 'check_in' => '07:55', 'check_out' => '16:00', 'status' => 'hadir', 'notes' => null],
                ['day' => '05', 'shift' => 'Pagi', 'check_in' => '08:00', 'check_out' => '16:05', 'status' => 'hadir', 'notes' => null],
                ['day' => '06', 'shift' => 'Pagi', 'check_in' => null, 'check_out' => null, 'status' => 'izin', 'notes' => 'Izin dinas luar kunjungan pelanggan.'],
            ],
            'EMP-2026-007' => [
                ['day' => '02', 'shift' => 'Siang', 'check_in' => '13:55', 'check_out' => '22:00', 'status' => 'hadir', 'notes' => null],
                ['day' => '03', 'shift' => 'Siang', 'check_in' => '14:00', 'check_out' => '22:00', 'status' => 'hadir', 'notes' => null],
                ['day' => '04', 'shift' => 'Malam', 'check_in' => null, 'check_out' => null, 'status' => 'alpa', 'notes' => 'Tidak hadir tanpa keterangan.'],
                ['day' => '05', 'shift' => 'Siang', 'check_in' => '13:58', 'check_out' => '22:00', 'status' => 'hadir', 'notes' => null],
                ['day' => '06', 'shift' => 'Siang', 'check_in' => '14:00', 'check_out' => '21:55', 'status' => 'hadir', 'notes' => null],
            ],
            'EMP-2026-008' => [
                ['day' => '02', 'shift' => 'Malam', 'check_in' => '21:55', 'check_out' => '23:55', 'status' => 'hadir', 'notes' => 'Inspeksi kualitas finishing batch ekspor.'],
                ['day' => '03', 'shift' => 'Pagi', 'check_in' => '07:55', 'check_out' => '16:00', 'status' => 'hadir', 'notes' => null],
                ['day' => '04', 'shift' => 'Pagi', 'check_in' => null, 'check_out' => null, 'status' => 'sakit', 'notes' => 'Demam, melampirkan surat klinik.'],
                ['day' => '05', 'shift' => 'Pagi', 'check_in' => '08:00', 'check_out' => '16:05', 'status' => 'hadir', 'notes' => null],
                ['day' => '06', 'shift' => 'Pagi', 'check_in' => '07:55', 'check_out' => '16:00', 'status' => 'hadir', 'notes' => null],
            ],
        ];

        foreach ($patterns as $employeeCode => $records) {
            $employeeId = $employees->get($employeeCode);
            if ($employeeId === null) {
                continue;
            }

            foreach ($records as $record) {
                $workDate = $monthPrefix . '-' . $record['day'];

                Attendance::updateOrCreate(
                    [
                        'employee_id' => $employeeId,
                        'work_date' => $workDate,
                    ],
                    [
                        'shift' => $record['shift'],
                        'check_in' => $record['check_in'],
                        'check_out' => $record['check_out'],
                        'status' => $record['status'],
                        'notes' => $record['notes'],
                    ]
                );
            }
        }
    }
}
