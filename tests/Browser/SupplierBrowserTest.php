<?php

namespace Tests\Browser;

use App\Models\Supplier;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class SupplierBrowserTest extends DuskTestCase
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

    public function test_pembelian_can_create_search_view_edit_and_delete_supplier_with_origin_location(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginViaForm($browser, 'pembelian@ecofab.local');

            $browser->visit('/pembelian/supplier')
                ->waitForText('Kelola Supplier (FR-06)')
                ->clickLink('Tambah Supplier')
                ->waitForLocation('/pembelian/supplier/create')
                ->waitFor('input[name="code"]')
                ->type('code', 'SUP-DUSK-01')
                ->type('name', 'CV Rotan Uji Dusk')
                ->type('contact_person', 'Hendra Dusk')
                ->type('phone', '081299990001')
                ->type('email', 'hendra@rotandusk.id')
                ->type('city', 'Cirebon')
                ->type('province', 'Jawa Barat')
                ->clear('country')
                ->type('country', 'Indonesia')
                ->type('address', 'Jl. Tegalwangi No. 9, Cirebon')
                ->select('status', 'active')
                ->press('Simpan Supplier')
                ->waitForLocation('/pembelian/supplier')
                ->waitForText('Supplier berhasil ditambahkan.')
                ->assertSee('SUP-DUSK-01')
                ->assertSee('Cirebon, Jawa Barat, Indonesia');

            $supplier = Supplier::where('code', 'SUP-DUSK-01')->firstOrFail();

            $browser->type('cari', 'Cirebon')
                ->select('status', 'active')
                ->press('Cari')
                ->waitForText('CV Rotan Uji Dusk')
                ->clickLink('Detail')
                ->waitForLocation("/pembelian/supplier/{$supplier->id}")
                ->assertSee('Hendra Dusk')
                ->assertSee('Cirebon, Jawa Barat, Indonesia')
                ->clickLink('Ubah Supplier')
                ->waitForLocation("/pembelian/supplier/{$supplier->id}/edit")
                ->waitFor('input[name="city"]')
                ->clear('city')
                ->type('city', 'Jepara')
                ->clear('province')
                ->type('province', 'Jawa Tengah')
                ->press('Simpan Perubahan')
                ->waitForLocation('/pembelian/supplier')
                ->waitForText('Supplier berhasil diperbarui.')
                ->assertSee('Jepara, Jawa Tengah, Indonesia');

            $this->confirmDeleteModal($browser);

            $browser->waitForText('Supplier berhasil dihapus.')
                ->assertSee('Belum ada supplier');
        });

        $this->assertDatabaseMissing('suppliers', ['code' => 'SUP-DUSK-01']);
    }
}
