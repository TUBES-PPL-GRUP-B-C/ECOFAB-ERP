<?php

namespace Tests\Browser\Concerns;

use App\Models\EmissionFactor;
use App\Models\GreenBom;
use App\Models\Machine;
use App\Models\Product;
use App\Services\GreenBomService;
use Laravel\Dusk\Browser;

/** Data awal dan langkah browser yang dipakai bersama oleh test FR-12 s.d. FR-16. */
trait InteractsWithGreenModule
{
    protected function electricityFactor(float $value = 0.87): EmissionFactor
    {
        return EmissionFactor::create([
            'name' => 'Listrik PLN', 'type' => 'electricity', 'unit' => 'kg CO2e/kWh', 'value_kg_co2e' => $value,
        ]);
    }

    protected function materialFactor(string $name = 'Rotan Alam', string $unit = 'kg CO2e/kg', float $value = 2.1): EmissionFactor
    {
        return EmissionFactor::create([
            'name' => $name, 'type' => 'material', 'unit' => $unit, 'value_kg_co2e' => $value,
        ]);
    }

    /** @param array<string, mixed> $attributes */
    protected function machine(EmissionFactor $factor, array $attributes = []): Machine
    {
        return Machine::create($attributes + [
            'code' => 'MSN-01', 'name' => 'Mesin Gergaji', 'power_kw' => 3.5, 'power_unit' => 'kW',
            'emission_factor_id' => $factor->id, 'status' => 'active',
        ]);
    }

    /** @param array<string, mixed> $attributes */
    protected function product(array $attributes = []): Product
    {
        return Product::create($attributes + [
            'sku' => 'PRD-01', 'name' => 'Kursi Rotan', 'category' => 'Furnitur', 'unit' => 'pcs', 'selling_price' => 850000,
        ]);
    }

    protected function greenBom(Product $product, EmissionFactor $material, ?Machine $machine = null): GreenBom
    {
        return app(GreenBomService::class)->create([
            'product_id' => $product->id,
            'version' => 'v1.0',
            'output_qty' => 4,
            'materials' => [[
                'material_name' => 'Rotan', 'emission_factor_id' => $material->id, 'quantity' => 2.5, 'unit' => 'kg', 'unit_cost' => 45000,
            ]],
            'machines' => $machine ? [['machine_id' => $machine->id, 'hours' => 1.5, 'rate_per_hour' => 25000]] : [],
        ]);
    }

    /** Klik Hapus pada item lalu setujui modal konfirmasi. */
    protected function confirmDelete(Browser $browser, string $itemName): void
    {
        $browser->click("button[data-delete-item=\"{$itemName}\"]")
            ->whenAvailable('#ecofab-delete-modal', fn (Browser $modal) => $modal->assertSee($itemName)->press('Ya, Hapus'));
    }

    /** Isi baris bahan ke-$row (mulai dari 1) pada form Green BoM. */
    protected function fillMaterial(Browser $browser, int $row, string $name, ?EmissionFactor $factor, string $quantity, string $unit, string $cost): void
    {
        $browser->with("#materialRows .material-row:nth-child({$row})", function (Browser $line) use ($name, $factor, $quantity, $unit, $cost) {
            $line->type('[name$="[material_name]"]', $name)
                ->select('[name$="[emission_factor_id]"]', (string) $factor?->id)
                ->type('[name$="[quantity]"]', $quantity)
                ->type('[name$="[unit]"]', $unit)
                ->type('[name$="[unit_cost]"]', $cost);
        });
    }

    /** Isi baris mesin ke-$row (mulai dari 1) pada form Green BoM. */
    protected function fillMachine(Browser $browser, int $row, Machine $machine, string $hours, string $rate): void
    {
        $browser->with("#machineRows .machine-row:nth-child({$row})", function (Browser $line) use ($machine, $hours, $rate) {
            $line->select('[name$="[machine_id]"]', (string) $machine->id)
                ->type('[name$="[hours]"]', $hours)
                ->type('[name$="[rate_per_hour]"]', $rate);
        });
    }
}
