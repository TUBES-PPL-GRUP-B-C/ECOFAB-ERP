<?php

namespace Tests\Browser;

use App\Models\GreenBom;
use App\Models\WorkOrder;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\InteractsWithGreenModule;
use Tests\DuskTestCase;

/** SCRUM-29 · FR-15 Kelola Green Bill of Materials */
class GreenBomTest extends DuskTestCase
{
    use InteractsWithGreenModule;

    public function test_staff_can_create_a_recipe_with_dynamic_rows(): void
    {
        $staff = $this->userWithRole('produksi');
        $product = $this->product();
        $rotan = $this->materialFactor();
        $lem = $this->materialFactor('Lem Berbasis Air', 'kg CO2e/liter', 1.25);
        $machine = $this->machine($this->electricityFactor());

        $this->browse(function (Browser $browser) use ($staff, $product, $rotan, $lem, $machine) {
            $browser->loginAs($staff)
                ->visit('/produksi/bom/create')
                ->select('product_id', (string) $product->id)
                ->type('version', 'v1.0')
                ->type('output_qty', '2.5');

            $this->fillMaterial($browser, 1, 'Rotan', $rotan, '2.5', 'kg', '45000');
            $browser->press('+ Tambah Baris Bahan')->press('+ Tambah Baris Bahan');
            $this->fillMaterial($browser, 2, 'Lem Air', $lem, '0.5', 'liter', '80000');
            $browser->with('#materialRows .material-row:nth-child(3)', fn (Browser $row) => $row->press('Hapus'))
                ->assertMissing('#materialRows .material-row:nth-child(3)')
                ->press('+ Tambah Baris Mesin');
            $this->fillMachine($browser, 1, $machine, '1.5', '25000');

            $browser->press('Simpan & Hitung Green BoM')
                ->waitForText('Green BoM versi v1.0 berhasil dibuat.')
                ->assertSee('Lem Air')
                ->assertSee('Mesin Gergaji')
                ->assertSee('2,5 pcs');
        });

        $bom = GreenBom::firstOrFail();
        $this->assertCount(2, $bom->materials);
        $this->assertCount(1, $bom->machines);
    }

    public function test_recipe_without_material_is_rejected(): void
    {
        $staff = $this->userWithRole('produksi');
        $product = $this->product();

        $this->browse(function (Browser $browser) use ($staff, $product) {
            $browser->loginAs($staff)
                ->visit('/produksi/bom/create')
                ->select('product_id', (string) $product->id)
                ->type('version', 'v1.0')
                ->with('#materialRows .material-row:nth-child(1)', fn (Browser $row) => $row->press('Hapus'))
                ->press('Simpan & Hitung Green BoM')
                ->waitForText('Green BoM minimal memiliki satu bahan baku.');
        });

        $this->assertDatabaseCount('green_boms', 0);
    }

    public function test_material_unit_must_match_its_factor_and_rows_are_kept(): void
    {
        $staff = $this->userWithRole('produksi');
        $product = $this->product();
        $rotan = $this->materialFactor();

        $this->browse(function (Browser $browser) use ($staff, $product, $rotan) {
            $browser->loginAs($staff)
                ->visit('/produksi/bom/create')
                ->select('product_id', (string) $product->id)
                ->type('version', 'v1.0');
            $this->fillMaterial($browser, 1, 'Rotan Impor', $rotan, '3', 'liter', '45000');

            $browser->press('Simpan & Hitung Green BoM')
                ->waitForText('Satuan bahan "Rotan Impor" harus kg')
                ->assertInputValue('materials[0][material_name]', 'Rotan Impor')
                ->assertInputValue('version', 'v1.0');
        });

        $this->assertDatabaseCount('green_boms', 0);
    }

    public function test_new_version_copies_the_recipe_and_must_be_unique(): void
    {
        $staff = $this->userWithRole('produksi');
        $bom = $this->greenBom($this->product(), $this->materialFactor());

        $this->browse(function (Browser $browser) use ($staff, $bom) {
            $browser->loginAs($staff)
                ->visit("/produksi/bom/{$bom->id}")
                ->type('new_version', 'v1.0')
                ->press('Buat Versi Baru')
                ->waitForText('Versi ini sudah dipakai untuk produk yang sama.')
                ->type('new_version', 'v1.1')
                ->press('Buat Versi Baru')
                ->waitForText('Versi v1.1 dibuat dari versi v1.0.')
                ->assertInputValue('materials[0][material_name]', 'Rotan');
        });

        $this->assertEqualsCanonicalizing(['v1.0', 'v1.1'], GreenBom::pluck('version')->all());
    }

    public function test_recipe_used_by_running_work_order_is_locked(): void
    {
        $staff = $this->userWithRole('produksi');
        $bom = $this->greenBom($this->product(), $this->materialFactor());
        WorkOrder::forceCreate([
            'wo_number' => 'WO-DUSK-01', 'product_name' => 'Kursi Rotan', 'product_id' => $bom->product_id,
            'bom_id' => $bom->id, 'target_quantity' => 1, 'status' => 'in_progress',
        ]);

        $this->browse(function (Browser $browser) use ($staff, $bom) {
            $browser->loginAs($staff)
                ->visit("/produksi/bom/{$bom->id}")
                ->assertSee('Resep ini sudah dipakai Work Order')
                ->assertDontSee('Hitung Ulang Emisi')
                ->assertMissing("a[href$=\"/produksi/bom/{$bom->id}/edit\"]")
                ->visit("/produksi/bom/{$bom->id}/edit")
                ->assertPathIs("/produksi/bom/{$bom->id}")
                ->assertSee('tidak dapat diubah');

            $this->confirmDelete($browser, 'Green BoM Kursi Rotan (v1.0)');
            $browser->waitForText('sudah digunakan oleh Work Order sehingga tidak dapat dihapus');
        });

        $this->assertModelExists($bom);
    }

    public function test_unused_recipe_can_be_deleted(): void
    {
        $staff = $this->userWithRole('produksi');
        $bom = $this->greenBom($this->product(), $this->materialFactor());

        $this->browse(function (Browser $browser) use ($staff) {
            $browser->loginAs($staff)->visit('/produksi/bom')->assertSee('4 pcs');
            $this->confirmDelete($browser, 'Green BoM Kursi Rotan (v1.0)');
            $browser->waitForText('Green BoM berhasil dihapus.');
        });

        $this->assertModelMissing($bom);
    }
}
