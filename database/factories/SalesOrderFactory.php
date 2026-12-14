<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\SalesOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalesOrder>
 */
class SalesOrderFactory extends Factory
{
    protected $model = SalesOrder::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'so_number' => 'SO-' . now()->format('Ymd') . '-' . $this->faker->unique()->numerify('###'),
            'customer_id' => Customer::factory(),
            'order_date' => now()->toDateString(),
            'status' => 'draft',
            'total_amount' => $this->faker->randomFloat(2, 500000, 15000000),
            'notes' => $this->faker->optional()->sentence(),
            'created_by' => null,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn () => ['status' => 'confirmed']);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => 'cancelled']);
    }
}
