<?php

namespace Tests\Browser;

use App\Models\Department;
use App\Models\Employee;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class EmployeeBrowserTest extends DuskTestCase
{
    use DatabaseTruncation;

    private string $tempPhotoPath = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolePermissionSeeder::class,
            UserSeeder::class,
        ]);

        // Buat file PNG 1x1 piksel sementara yang valid untuk uji unggah foto profil
        $this->tempPhotoPath = storage_path('framework/testing/dusk-employee-photo.png');
        if (! is_dir(dirname($this->tempPhotoPath))) {
            mkdir(dirname($this->tempPhotoPath), 0777, true);
        }
        $pngBinary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        );
        file_put_contents($this->tempPhotoPath, $pngBinary);
    }

    protected function tearDown(): void
    {
        if ($this->tempPhotoPath !== '' && file_exists($this->tempPhotoPath)) {
            @unlink($this->tempPhotoPath);
        }

        parent::tearDown();
    }

    public function test_hr_can_create_search_view_edit_and_delete_employee_with_photo(): void
    {
        $department = Department::create([
            'code' => 'DEP-PRD',
            'name' => 'Produksi Sirkular',
        ]);

        $this->browse(function (Browser $browser) use ($department) {
            $this->loginViaForm($browser, 'hr@ecofab.local');

            $browser->visit('/hr/karyawan')
                ->waitForText('Kelola Karyawan (FR-04)')
                ->clickLink('Tambah Karyawan')
                ->waitForLocation('/hr/karyawan/create')
                ->waitFor('input[name="employee_code"]')
                ->type('employee_code', 'EMP-DUSK-01')
                ->type('name', 'Rangga Uji Dusk')
                ->select('department_id', (string) $department->id)
                ->type('position', 'Operator Anyaman')
                ->type('phone', '081234567890')
                ->select('status', 'active')
                ->type('address', 'Jl. Industri Hijau No. 12, Cirebon')
                ->attach('photo', $this->tempPhotoPath);

            $this->setInputValue($browser, '#join_date', '2026-11-09');

            $browser->press('Simpan Karyawan')
                ->waitForLocation('/hr/karyawan')
                ->waitForText('Karyawan berhasil ditambahkan.')
                ->assertSee('EMP-DUSK-01')
                ->assertSee('Rangga Uji Dusk');

            $employee = Employee::where('employee_code', 'EMP-DUSK-01')->firstOrFail();

            $browser->type('cari', 'Rangga')
                ->select('department_id', (string) $department->id)
                ->select('status', 'active')
                ->press('Cari')
                ->waitForText('EMP-DUSK-01')
                ->clickLink('Detail')
                ->waitForLocation("/hr/karyawan/{$employee->id}")
                ->assertSee('Rangga Uji Dusk')
                ->assertSee('Operator Anyaman')
                ->assertPresent('img[alt="Foto Rangga Uji Dusk"]')
                ->clickLink('Ubah Karyawan')
                ->waitForLocation("/hr/karyawan/{$employee->id}/edit")
                ->waitFor('input[name="name"]')
                ->clear('name')
                ->type('name', 'Rangga Uji Dusk Senior')
                ->clear('position')
                ->type('position', 'Kepala Regu Anyaman')
                ->press('Simpan Perubahan')
                ->waitForLocation('/hr/karyawan')
                ->waitForText('Data karyawan berhasil diperbarui.')
                ->assertSee('Rangga Uji Dusk Senior');

            $this->confirmDeleteModal($browser);

            $browser->waitForText('Karyawan berhasil dihapus.')
                ->assertSee('Belum ada karyawan');
        });

        $this->assertDatabaseMissing('employees', ['employee_code' => 'EMP-DUSK-01']);
    }
}
