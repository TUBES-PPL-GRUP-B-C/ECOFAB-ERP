<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\InteractsWithGreenModule;
use Tests\DuskTestCase;

/** SCRUM-27 · FR-13 Kelola Mesin Produksi */
class MachineTest extends DuskTestCase
{
    use InteractsWithGreenModule;

    public function test_staff_can_create_a_machine_with_decimal_power(): void
    {
        $staff = $this->userWithRole('produksi');
        $factor = $this->electricityFactor();

        $this->browse(function (Browser $browser) use ($staff, $factor) {
            $browser->loginAs($staff)
                ->visit('/produksi/mesin')
                ->clickLink('Tambah Mesin')
                ->waitForLocation('/produksi/mesin/create')
                ->type('code', 'MSN-SAW-01')
                ->type('name', 'Gergaji Panel')
                ->type('power_kw', '3.5')
                ->select('emission_factor_id', (string) $factor->id)
                ->press('Simpan Mesin')
                ->waitForLocation('/produksi/mesin')
                ->assertSee('Data mesin berhasil ditambahkan.')
                ->assertSee('Gergaji Panel')
                ->assertSee('3,5 kW')
                ->assertSee('Listrik PLN (0,87 kg CO2e/kWh)');
        });

        $this->assertDatabaseHas('machines', ['code' => 'MSN-SAW-01', 'power_kw' => 3.5]);
    }

    public function test_power_unit_must_be_kw(): void
    {
        $staff = $this->userWithRole('produksi');

        $this->browse(function (Browser $browser) use ($staff) {
            $browser->loginAs($staff)
                ->visit('/produksi/mesin/create')
                ->type('code', 'MSN-HP')
                ->type('name', 'Mesin Tenaga Kuda')
                ->type('power_kw', '5')
                ->type('power_unit', 'HP')
                ->press('Simpan Mesin')
                ->waitForText('Satuan daya mesin harus kW.')
                ->assertInputValue('name', 'Mesin Tenaga Kuda');
        });

        $this->assertDatabaseCount('machines', 0);
    }

    public function test_staff_can_update_power_and_status(): void
    {
        $staff = $this->userWithRole('produksi');
        $machine = $this->machine($this->electricityFactor());

        $this->browse(function (Browser $browser) use ($staff, $machine) {
            $browser->loginAs($staff)
                ->visit("/produksi/mesin/{$machine->id}/edit")
                ->type('power_kw', '4.25')
                ->select('status', 'maintenance')
                ->press('Perbarui Mesin')
                ->waitForLocation('/produksi/mesin')
                ->assertSee('Data mesin berhasil diperbarui.')
                ->assertSee('4,25 kW');
        });

        $this->assertSame('maintenance', $machine->refresh()->status);
    }

    public function test_list_can_be_filtered_by_status(): void
    {
        $staff = $this->userWithRole('produksi');
        $factor = $this->electricityFactor();
        $this->machine($factor);
        $this->machine($factor, ['code' => 'MSN-02', 'name' => 'Mesin Amplas', 'status' => 'inactive']);

        $this->browse(function (Browser $browser) use ($staff) {
            $browser->loginAs($staff)
                ->visit('/produksi/mesin')
                ->select('status', 'inactive')
                ->press('Cari')
                ->waitForText('Reset')
                ->assertSee('Mesin Amplas')
                ->assertDontSee('Mesin Gergaji');
        });
    }

    public function test_unused_machine_can_be_deleted(): void
    {
        $staff = $this->userWithRole('produksi');
        $machine = $this->machine($this->electricityFactor());

        $this->browse(function (Browser $browser) use ($staff) {
            $browser->loginAs($staff)->visit('/produksi/mesin');
            $this->confirmDelete($browser, 'mesin Mesin Gergaji');
            $browser->waitForText('Data mesin berhasil dihapus.');
        });

        $this->assertModelMissing($machine);
    }

    public function test_machine_used_in_green_bom_cannot_be_deleted(): void
    {
        $staff = $this->userWithRole('produksi');
        $machine = $this->machine($this->electricityFactor());
        $this->greenBom($this->product(), $this->materialFactor(), $machine);

        $this->browse(function (Browser $browser) use ($staff) {
            $browser->loginAs($staff)->visit('/produksi/mesin');
            $this->confirmDelete($browser, 'mesin Mesin Gergaji');
            $browser->waitForText('Mesin MSN-01 masih dipakai pada Green BoM');
        });

        $this->assertModelExists($machine);
    }

    public function test_sales_staff_cannot_open_machines(): void
    {
        $sales = $this->userWithRole('penjualan');

        $this->browse(function (Browser $browser) use ($sales) {
            $browser->loginAs($sales)->visit('/produksi/mesin')->assertSee('403')->assertDontSee('Tambah Mesin');
        });
    }
}
