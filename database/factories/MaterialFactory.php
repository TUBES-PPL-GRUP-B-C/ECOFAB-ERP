<?php

namespace Database\Factories;

use App\Models\Material;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Material>
 */
class MaterialFactory extends Factory
{
    protected $model = Material::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categories = ['Rotan', 'Kayu', 'Bambu', 'Perekat', 'Aksesoris & Logam', 'Finishing'];
        $units = ['kg', 'liter', 'meter', 'pcs'];

        return [
            'sku'                => 'MAT-' . strtoupper($this->faker->unique()->bothify('???-###')),
            'name'               => 'Bahan ' . $this->faker->words(2, true),
            'category'           => $this->faker->randomElement($categories),
            'unit'               => $this->faker->randomElement($units),
            'min_stock'          => $this->faker->randomFloat(2, 10, 100),
            'unit_cost'          => $this->faker->randomFloat(2, 15000, 250000),
            'emission_factor_id' => null,
        ];
    }
}
