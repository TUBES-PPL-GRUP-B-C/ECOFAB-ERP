<?php

namespace Tests\Unit;

use App\Services\CarbonCalculatorService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CarbonCalculatorServiceTest extends TestCase
{
    public function test_calculate_bom_emissions_calculates_materials_and_machines_correctly(): void
    {
        $service = new CarbonCalculatorService();

        // 10 kg rotan (faktor 0.5 kg CO2/kg, harga 15.000)
        // 2 liter lem (faktor 1.2 kg CO2/liter, harga 50.000)
        $materials = [
            ['quantity' => 10, 'factor' => 0.5, 'cost' => 15000],
            ['quantity' => 2, 'factor' => 1.2, 'cost' => 50000],
        ];

        // Mesin 1.5 jam, daya 2.0 kWh, faktor listrik 0.8 kg CO2/kWh, tarif 20.000/jam
        $machines = [
            ['hours' => 1.5, 'power_kwh' => 2.0, 'factor' => 0.8, 'cost' => 20000],
        ];

        // Rumus emisi bahan: (10 * 0.5) + (2 * 1.2) = 5.0 + 2.4 = 7.4
        // Rumus emisi mesin: (1.5 * 2.0 * 0.8) = 2.4
        // Total emisi: 7.4 + 2.4 = 9.8 kg CO2e
        // Biaya bahan: (10 * 15000) + (2 * 50000) = 150.000 + 100.000 = 250.000
        // Biaya mesin: 1.5 * 20000 = 30.000
        // Total biaya: 280.000

        $result = $service->calculateBomEmissions($materials, $machines, 1.0);

        $this->assertEquals(9.8, $result['total_emission']);
        $this->assertEquals(9.8, $result['emission_per_unit']);
        $this->assertEquals(280000.0, $result['total_cost']);
        $this->assertEquals(280000.0, $result['cost_per_unit']);
    }

    public function test_calculate_bom_emissions_with_multiple_output_units(): void
    {
        $service = new CarbonCalculatorService();

        $materials = [
            ['quantity' => 20, 'factor' => 1.0, 'cost' => 10000],
        ];
        $machines = [];

        // Total emisi 20 kg untuk 4 unit output -> 5.0 kg / unit
        $result = $service->calculateBomEmissions($materials, $machines, 4.0);

        $this->assertEquals(20.0, $result['total_emission']);
        $this->assertEquals(5.0, $result['emission_per_unit']);
        $this->assertEquals(200000.0, $result['total_cost']);
        $this->assertEquals(50000.0, $result['cost_per_unit']);
    }

    public function test_binary_float_noise_is_removed_by_rounding(): void
    {
        $line = (new CarbonCalculatorService())->materialLine(3, 0.1, 0.1);

        // 3 × 0.1 di float = 0.30000000000000004
        $this->assertSame(0.3, $line['emission']);
        $this->assertSame(0.3, $line['cost']);
    }

    public function test_rounding_is_half_up_at_storage_scale(): void
    {
        $service = new CarbonCalculatorService();

        $this->assertSame(0.0001, $service->materialLine(0.00005, 1, 0)['emission']);
        $this->assertSame(0.0, $service->materialLine(0.00004, 1, 0)['emission']);
        $this->assertSame(0.01, $service->materialLine(1, 0, 0.005)['cost']);
        $this->assertSame(0.0, $service->materialLine(1, 0, 0.004)['cost']);
    }

    public function test_values_below_storage_scale_become_zero(): void
    {
        $line = (new CarbonCalculatorService())->materialLine(0.0001, 0.00001, 0.001);

        $this->assertSame(0.0, $line['emission']);
        $this->assertSame(0.0, $line['cost']);
    }

    public function test_total_equals_sum_of_rounded_line_subtotals(): void
    {
        $materials = array_fill(0, 3, ['quantity' => 1, 'factor' => 0.33333, 'cost' => 0.333]);

        $result = (new CarbonCalculatorService())->calculateBom($materials, [], 1);

        // Tiap baris 0.3333 kg & Rp0.33, jadi total mengikuti rincian: 0.9999 dan 0.99.
        $this->assertSame([0.3333, 0.3333, 0.3333], array_column($result['materials'], 'emission'));
        $this->assertSame(0.9999, $result['total_emission']);
        $this->assertSame(0.99, $result['total_cost']);
    }

    public function test_machine_line_uses_hours_times_kw_times_kwh_factor(): void
    {
        $line = (new CarbonCalculatorService())->machineLine(1.25, 7.5, 0.87, 15000);

        $this->assertSame(9.375, $line['energy_kwh']);
        $this->assertSame(8.1563, $line['emission']); // 9.375 × 0.87 = 8.15625 → 8.1563
        $this->assertSame(18750.0, $line['cost']);
    }

    public function test_legacy_power_kwh_key_matches_power_kw(): void
    {
        $service = new CarbonCalculatorService();

        $legacy = $service->calculateBom([], [['hours' => 2, 'power_kwh' => 1.5, 'factor' => 0.8, 'cost' => 0]], 1);
        $current = $service->calculateBom([], [['hours' => 2, 'power_kw' => 1.5, 'factor' => 0.8, 'cost' => 0]], 1);

        $this->assertSame(2.4, $legacy['total_emission']);
        $this->assertSame($current['total_emission'], $legacy['total_emission']);
    }

    public function test_per_unit_with_fractional_and_non_terminating_output(): void
    {
        $service = new CarbonCalculatorService();

        $thirds = $service->calculateBom([['quantity' => 10, 'factor' => 1, 'cost' => 10]], [], 3);
        $this->assertSame(3.3333, $thirds['emission_per_unit']);
        $this->assertSame(33.33, $thirds['cost_per_unit']);

        $half = $service->calculateBom([['quantity' => 1, 'factor' => 1, 'cost' => 1]], [], 0.5);
        $this->assertSame(2.0, $half['emission_per_unit']);
        $this->assertSame(2.0, $half['cost_per_unit']);
    }

    public function test_empty_recipe_and_zero_quantities_give_zero(): void
    {
        $service = new CarbonCalculatorService();

        $empty = $service->calculateBom([], [], 1);
        $zeros = $service->calculateBom(
            [['quantity' => 0, 'factor' => 2.5, 'cost' => 1000]],
            [['hours' => 0, 'power_kw' => 5, 'factor' => 0.8, 'cost' => 20000]],
            1
        );

        foreach ([$empty, $zeros] as $result) {
            $this->assertSame(0.0, $result['total_emission']);
            $this->assertSame(0.0, $result['total_cost']);
            $this->assertSame(0.0, $result['emission_per_unit']);
        }
    }

    public function test_largest_form_inputs_keep_four_decimal_precision(): void
    {
        // Batas kolom: jumlah DECIMAL(12,4), faktor DECIMAL(15,5).
        $result = (new CarbonCalculatorService())->calculateBom(
            [['quantity' => 99999999.9999, 'factor' => 0.00001, 'cost' => 0]],
            [],
            1
        );

        $this->assertSame(1000.0, $result['total_emission']);

        // 99999999.9999 × 1.23456 = 123455999.999876544 → 123455999.9999
        $this->assertSame(123455999.9999, (new CarbonCalculatorService())->materialLine(99999999.9999, 1.23456, 0)['emission']);
        $this->assertSame(12345678.1234, (new CarbonCalculatorService())->materialLine(12345678.1234, 1, 0)['emission']);
    }

    public function test_work_order_actual_uses_the_same_formula(): void
    {
        $service = new CarbonCalculatorService();
        $materials = [['quantity' => 4, 'factor' => 1.25, 'cost' => 500]];
        $machines = [['hours' => 1, 'power_kwh' => 2, 'factor' => 0.5, 'cost' => 100]];

        $this->assertSame(
            $service->calculateBomEmissions($materials, $machines, 2),
            $service->calculateWorkOrderActual($materials, $machines, 2)
        );
    }

    #[DataProvider('invalidInputs')]
    public function test_invalid_inputs_are_rejected(callable $call): void
    {
        $this->expectException(InvalidArgumentException::class);

        $call(new CarbonCalculatorService());
    }

    public static function invalidInputs(): array
    {
        return [
            'jumlah negatif' => [fn ($s) => $s->materialLine(-1, 1, 0)],
            'faktor negatif' => [fn ($s) => $s->materialLine(1, -0.5, 0)],
            'biaya negatif' => [fn ($s) => $s->materialLine(1, 1, -100)],
            'jam negatif' => [fn ($s) => $s->machineLine(-2, 1, 1, 0)],
            'daya negatif' => [fn ($s) => $s->machineLine(1, -1, 1, 0)],
            'faktor tak hingga' => [fn ($s) => $s->materialLine(1, INF, 0)],
            'faktor NaN' => [fn ($s) => $s->materialLine(1, NAN, 0)],
            'output nol' => [fn ($s) => $s->calculateBom([], [], 0)],
            'output negatif' => [fn ($s) => $s->calculateBomEmissions([], [], -1)],
        ];
    }
}
