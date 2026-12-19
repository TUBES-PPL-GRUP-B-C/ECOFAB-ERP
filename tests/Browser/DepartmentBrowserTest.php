<?php

namespace Tests\Browser;

use App\Models\Department;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DepartmentBrowserTest extends DuskTestCase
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

    public function test_hr_can_create_search_view_edit_and_delete_department(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginViaForm($browser, 'hr@ecofab.local');

            $browser->visit('/hr/departemen')
                ->waitForText('Kelola Departemen (FR-03)')
                ->clickLink('Tambah Departemen')
                ->waitForLocation('/hr/departemen/create')
                ->waitFor('input[name="code"]')
                ->type('code', 'DEP-DUSK-01')
                ->type('name', 'Departemen Uji Dusk')
                ->type('description', 'Deskripsi awal departemen untuk pengujian browser.')
                ->press('Simpan Departemen')
                ->waitForLocation('/hr/departemen')
                ->waitForText('Departemen berhasil ditambahkan.')
                ->assertSee('DEP-DUSK-01')
                ->assertSee('Departemen Uji Dusk');

            $department = Department::where('code', 'DEP-DUSK-01')->firstOrFail();

            $browser->type('cari', 'DUSK')
                ->press('Cari')
                ->waitForText('DEP-DUSK-01')
                ->clickLink('Detail')
                ->waitForLocation("/hr/departemen/{$department->id}")
                ->assertSee('Departemen Uji Dusk')
                ->assertSee('Deskripsi awal departemen untuk pengujian browser.')
                ->clickLink('Ubah Departemen')
                ->waitForLocation("/hr/departemen/{$department->id}/edit")
                ->waitFor('input[name="name"]')
                ->clear('name')
                ->type('name', 'Departemen Uji Dusk Diubah')
                ->clear('description')
                ->type('description', 'Keterangan departemen setelah diperbarui via Dusk.')
                ->press('Simpan Perubahan')
                ->waitForLocation('/hr/departemen')
                ->waitForText('Departemen berhasil diperbarui.')
                ->assertSee('Departemen Uji Dusk Diubah');

            $this->confirmDeleteModal($browser);

            $browser->waitForText('Departemen berhasil dihapus.')
                ->assertSee('Belum ada departemen');
        });

        $this->assertDatabaseMissing('departments', ['code' => 'DEP-DUSK-01']);
    }
}
