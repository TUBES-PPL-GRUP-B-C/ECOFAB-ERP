<?php

namespace Tests\Browser;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AttendanceBrowserTest extends DuskTestCase
{
    use DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolePermissionSeeder::class,
            UserSeeder::class,
        ]);
    }

    public function test_hr_can_manage_attendance_validate_time_order_and_view_monthly_recap(): void
    {
        $department = Department::create([
            'code' => 'DEP-PRD',
            'name' => 'Produksi Sirkular',
        ]);

        $employee = Employee::create([
            'department_id' => $department->id,
            'employee_code' => 'EMP-ATT-DUSK',
            'name' => 'Nadia Absensi Dusk',
            'position' => 'Inspektur Mutu',
            'join_date' => '2026-11-01',
            'status' => 'active',
        ]);

        $this->browse(function (Browser $browser) use ($employee) {
            $this->loginViaForm($browser, 'hr@ecofab.local');

            $browser->visit('/hr/absensi')
                ->waitForText('Kelola Absensi (FR-05)')
                ->clickLink('Catat Absensi')
                ->waitForLocation('/hr/absensi/create')
                ->waitFor('select[name="employee_id"]')
                ->select('employee_id', (string) $employee->id)
                ->select('shift', 'Pagi')
                ->select('status', 'hadir')
                ->type('notes', 'Pengujian validasi check-out lebih awal.');

            $this->setInputValue($browser, '#work_date', '2026-11-12');
            $this->setInputValue($browser, '#check_in', '10:00');
            $this->setInputValue($browser, '#check_out', '08:00');

            $browser->press('Simpan Absensi')
                ->waitForText('Waktu check-out harus sama dengan atau setelah waktu check-in.')
                ->assertPathIs('/hr/absensi/create');

            $browser->select('employee_id', (string) $employee->id)
                ->select('shift', 'Pagi')
                ->select('status', 'hadir')
                ->clear('notes')
                ->type('notes', 'Hadir tepat waktu uji Dusk.');

            $this->setInputValue($browser, '#work_date', '2026-11-12');
            $this->setInputValue($browser, '#check_in', '08:00');
            $this->setInputValue($browser, '#check_out', '16:15');

            $browser->press('Simpan Absensi')
                ->waitForLocation('/hr/absensi')
                ->waitForText('Data absensi berhasil ditambahkan.')
                ->assertSee('Nadia Absensi Dusk')
                ->assertSee('08:00')
                ->assertSee('16:15');

            $attendance = Attendance::where('employee_id', $employee->id)
                ->where('work_date', '2026-11-12')
                ->firstOrFail();

            $this->setInputValue($browser, '#bulan', '2026-11');
            $browser->select('employee_id', (string) $employee->id)
                ->press('Cari')
                ->waitForText('Rekapitulasi Absensi Bulanan per Karyawan')
                ->assertSee('Nadia Absensi Dusk')
                ->clickLink('Detail')
                ->waitForLocation("/hr/absensi/{$attendance->id}")
                ->assertSee('Shift Pagi')
                ->assertSee('Hadir tepat waktu uji Dusk.')
                ->clickLink('Ubah Absensi')
                ->waitForLocation("/hr/absensi/{$attendance->id}/edit")
                ->waitFor('select[name="shift"]')
                ->select('shift', 'Siang');

            $this->setInputValue($browser, '#check_in', '14:00');
            $this->setInputValue($browser, '#check_out', '22:00');

            $browser->press('Simpan Perubahan')
                ->waitForLocation('/hr/absensi')
                ->waitForText('Data absensi berhasil diperbarui.')
                ->assertSee('Shift Siang')
                ->assertSee('14:00')
                ->assertSee('22:00');

            $this->confirmDeleteModal($browser);

            $browser->waitForText('Data absensi berhasil dihapus.')
                ->assertSee('Belum ada data absensi');
        });

        $this->assertDatabaseMissing('attendances', [
            'employee_id' => $employee->id,
            'work_date' => '2026-11-12',
        ]);
    }
}
