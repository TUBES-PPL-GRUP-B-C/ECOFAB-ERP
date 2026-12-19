<?php

namespace Tests\Browser;

use App\Models\EmissionFactor;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\InteractsWithGreenModule;
use Tests\DuskTestCase;

/** SCRUM-26 · FR-12 Kelola Faktor Emisi */
class EmissionFactorTest extends DuskTestCase
{
    use InteractsWithGreenModule;

    public function test_admin_logs_in_and_opens_emission_factors_from_the_menu(): void
    {
        $admin = User::factory()->create(['email' => 'admin@dusk.test', 'password' => Hash::make('rahasia-dusk')]);
        $admin->assignRole('admin');

        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/login')
                ->type('email', 'admin@dusk.test')
                ->type('password', 'rahasia-dusk')
                ->press('Masuk ke Konsol')
                ->waitForLocation('/dashboard')
                ->click('a[href$="/green/faktor-emisi"]')
                ->waitForLocation('/green/faktor-emisi')
                ->assertSee('Faktor Emisi Karbon (FR-12)')
                ->assertSee('Belum ada faktor emisi');
        });
    }

    public function test_admin_can_create_a_factor_with_five_decimals(): void
    {
        $admin = $this->userWithRole('admin');

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/green/faktor-emisi/create')
                ->type('name', 'Listrik PLN 2024')
                ->select('type', 'electricity')
                ->type('value_kg_co2e', '0.87123')
                ->type('unit', 'kg CO2e/kWh')
                ->type('source', 'Kementerian ESDM')
                ->type('year', '2024')
                ->press('Simpan Faktor Emisi')
                ->waitForLocation('/green/faktor-emisi')
                ->assertSee('Faktor emisi berhasil ditambahkan.')
                ->assertSee('Listrik PLN 2024')
                ->assertSee('0,87123');
        });

        $this->assertDatabaseHas('emission_factors', ['name' => 'Listrik PLN 2024', 'value_kg_co2e' => 0.87123]);
    }

    public function test_electricity_factor_must_be_per_kwh_and_input_is_kept(): void
    {
        $admin = $this->userWithRole('admin');

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/green/faktor-emisi/create')
                ->type('name', 'Listrik Salah Satuan')
                ->select('type', 'electricity')
                ->type('value_kg_co2e', '1')
                ->type('unit', 'kg CO2e/kg')
                ->press('Simpan Faktor Emisi')
                ->waitForText('Satuan faktor emisi listrik harus per kWh')
                ->assertInputValue('name', 'Listrik Salah Satuan')
                ->assertSelected('type', 'electricity');
        });

        $this->assertDatabaseCount('emission_factors', 0);
    }

    public function test_admin_can_update_a_factor(): void
    {
        $admin = $this->userWithRole('admin');
        $factor = $this->electricityFactor();

        $this->browse(function (Browser $browser) use ($admin, $factor) {
            $browser->loginAs($admin)
                ->visit("/green/faktor-emisi/{$factor->id}/edit")
                ->type('value_kg_co2e', '0.795')
                ->press('Perbarui Faktor Emisi')
                ->waitForLocation('/green/faktor-emisi')
                ->assertSee('Faktor emisi berhasil diperbarui.')
                ->assertSee('0,795');
        });
    }

    public function test_list_can_be_filtered_and_searched(): void
    {
        $admin = $this->userWithRole('admin');
        $this->electricityFactor();
        $this->materialFactor();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/green/faktor-emisi')
                ->select('type', 'material')
                ->press('Cari')
                ->waitForText('Reset')
                ->assertSee('Rotan Alam')
                ->assertDontSee('Listrik PLN')
                ->clickLink('Reset')
                ->waitForText('Listrik PLN')
                ->type('cari', 'PLN')
                ->press('Cari')
                ->waitUntilMissingText('Rotan Alam')
                ->assertSee('Listrik PLN');
        });
    }

    public function test_delete_needs_confirmation_and_can_be_cancelled(): void
    {
        $admin = $this->userWithRole('admin');
        $factor = $this->materialFactor();

        $this->browse(function (Browser $browser) use ($admin, $factor) {
            $browser->loginAs($admin)
                ->visit('/green/faktor-emisi')
                ->click('button[data-delete-item="faktor emisi Rotan Alam"]')
                ->whenAvailable('#ecofab-delete-modal', fn (Browser $modal) => $modal->press('Batal'))
                ->waitUntilMissing('#ecofab-delete-modal')
                ->assertSee('Rotan Alam');
            $this->assertModelExists($factor);

            $this->confirmDelete($browser, 'faktor emisi Rotan Alam');
            $browser->waitForText('Faktor emisi berhasil dihapus.')->assertDontSee('Rotan Alam');
        });

        $this->assertSame(0, EmissionFactor::count());
    }

    public function test_factor_used_by_a_machine_cannot_be_deleted(): void
    {
        $admin = $this->userWithRole('admin');
        $factor = $this->electricityFactor();
        $this->machine($factor);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)->visit('/green/faktor-emisi');
            $this->confirmDelete($browser, 'faktor emisi Listrik PLN');
            $browser->waitForText('masih dipakai oleh mesin, Green BoM, atau material');
        });

        $this->assertModelExists($factor);
    }

    public function test_production_staff_cannot_open_emission_factors(): void
    {
        $staff = $this->userWithRole('produksi');

        $this->browse(function (Browser $browser) use ($staff) {
            $browser->loginAs($staff)
                ->visit('/produksi/mesin')
                ->assertMissing('a[href$="/green/faktor-emisi"]')
                ->visit('/green/faktor-emisi')
                ->assertSee('403')
                ->assertDontSee('Tambah Faktor Emisi');
        });
    }
}
