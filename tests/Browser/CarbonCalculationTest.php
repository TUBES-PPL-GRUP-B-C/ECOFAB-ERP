<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\InteractsWithGreenModule;
use Tests\DuskTestCase;

/**
 * SCRUM-30 · FR-16 Kalkulasi Karbon & Biaya.
 * Angka harapan dihitung manual, bukan diambil dari CarbonCalculatorService.
 */
class CarbonCalculationTest extends DuskTestCase
{
    use InteractsWithGreenModule;

    public function test_emission_and_cost_are_calculated_from_the_submitted_form(): void
    {
        $staff = $this->userWithRole('produksi');
        $product = $this->product();
        $rotan = $this->materialFactor();
        $machine = $this->machine($this->electricityFactor());

        // Emisi: rotan 2,5 × 2,1 = 5,25; mesin 1,5 jam × 3,5 kW × 0,87 = 4,5675; total 9,8175; ÷ 4 = 2,4544
        // Biaya: 2,5 × 45.000 + 1,5 × 25.000 = 150.000; ÷ 4 = 37.500
        $this->browse(function (Browser $browser) use ($staff, $product, $rotan, $machine) {
            $browser->loginAs($staff)
                ->visit('/produksi/bom/create')
                ->select('product_id', (string) $product->id)
                ->type('version', 'v1.0')
                ->type('output_qty', '4');
            $this->fillMaterial($browser, 1, 'Rotan', $rotan, '2.5', 'kg', '45000');
            $browser->press('+ Tambah Baris Mesin');
            $this->fillMachine($browser, 1, $machine, '1.5', '25000');

            $browser->press('Simpan & Hitung Green BoM')
                ->waitForText('Green BoM versi v1.0 berhasil dibuat.')
                ->assertSee('5,2500 kg CO₂e')
                ->assertSee('4,5675 kg CO₂e')
                ->assertSee('9,8175 kg CO₂e')
                ->assertSee('2,4544 kg CO₂e')
                ->assertSee('Rp 150.000,00')
                ->assertSee('Rp 37.500,00');
        });
    }

    public function test_editing_the_recipe_updates_the_result(): void
    {
        $staff = $this->userWithRole('produksi');
        $bom = $this->greenBom($this->product(), $this->materialFactor());

        // 10 × 2,1 = 21; ÷ 4 = 5,25
        $this->browse(function (Browser $browser) use ($staff, $bom) {
            $browser->loginAs($staff)
                ->visit("/produksi/bom/{$bom->id}/edit")
                ->type('materials[0][quantity]', '10')
                ->press('Perbarui & Hitung Ulang Green BoM')
                ->waitForText('Green BoM berhasil diperbarui.')
                ->assertSee('21,0000 kg CO₂e')
                ->assertSee('5,2500 kg CO₂e');
        });
    }

    public function test_recalculation_uses_the_latest_factor(): void
    {
        $staff = $this->userWithRole('produksi');
        $electricity = $this->electricityFactor();
        $bom = $this->greenBom($this->product(), $this->materialFactor(), $this->machine($electricity));
        $electricity->update(['value_kg_co2e' => 0.5]);

        // Mesin 1,5 × 3,5 × 0,5 = 2,625; total 5,25 + 2,625 = 7,875; ÷ 4 = 1,9688
        $this->browse(function (Browser $browser) use ($staff, $bom) {
            $browser->loginAs($staff)
                ->visit("/produksi/bom/{$bom->id}")
                ->assertSee('9,8175 kg CO₂e')
                ->press('Hitung Ulang Emisi')
                ->waitForText('Kalkulasi emisi berhasil diperbarui: 1,9688 kg CO₂e / unit.')
                ->assertSee('7,8750 kg CO₂e')
                ->assertDontSee('9,8175 kg CO₂e');
        });
    }

    public function test_material_without_factor_shows_an_incomplete_warning(): void
    {
        $staff = $this->userWithRole('produksi');
        $product = $this->product();

        $this->browse(function (Browser $browser) use ($staff, $product) {
            $browser->loginAs($staff)
                ->visit('/produksi/bom/create')
                ->select('product_id', (string) $product->id)
                ->type('version', 'v1.0');
            $this->fillMaterial($browser, 1, 'Kancing Kayu', null, '16', 'pcs', '1500');

            $browser->press('Simpan & Hitung Green BoM')
                ->waitForText('Hasil emisi belum lengkap')
                ->assertSee('0,0000 kg CO₂e');
        });
    }
}
