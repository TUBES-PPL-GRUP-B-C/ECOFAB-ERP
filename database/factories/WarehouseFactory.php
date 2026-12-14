<?php

namespace Database\Factories;

use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Warehouse>
 */
class WarehouseFactory extends Factory
{
    protected $model = Warehouse::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code'     => 'GDG-' . strtoupper($this->faker->unique()->bothify('??-###')),
            'name'     => 'Gudang ' . $this->faker->city(),
            'address'  => $this->faker->address(),
            'capacity' => $this->faker->randomFloat(2, 200, 3000),
            'status'   => 'active',
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => 'inactive']);
    }
}
