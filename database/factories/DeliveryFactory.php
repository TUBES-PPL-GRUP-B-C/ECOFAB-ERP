<?php

namespace Database\Factories;

use App\Models\Delivery;
use App\Models\SalesOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Delivery>
 */
class DeliveryFactory extends Factory
{
    protected $model = Delivery::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'delivery_number' => 'SJ-' . now()->format('Ymd') . '-' . $this->faker->unique()->numerify('###'),
            'sales_order_id' => SalesOrder::factory()->confirmed(),
            'warehouse_id' => null,
            'delivery_date' => now()->toDateString(),
            'status' => 'draft',
            'ship_address' => $this->faker->address(),
            'driver' => $this->faker->name(),
            'vehicle_no' => strtoupper($this->faker->bothify('E #### ??')),
            'stock_deducted_at' => null,
            'created_by' => null,
        ];
    }

    public function shipped(): static
    {
        return $this->state(fn () => ['status' => 'shipped']);
    }

    public function delivered(): static
    {
        return $this->state(fn () => ['status' => 'delivered']);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => 'cancelled']);
    }
}
