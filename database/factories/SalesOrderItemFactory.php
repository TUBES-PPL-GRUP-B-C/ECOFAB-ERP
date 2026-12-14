<?php

namespace Database\Factories;

use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalesOrderItem>
 */
class SalesOrderItemFactory extends Factory
{
    protected $model = SalesOrderItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $qty = $this->faker->numberBetween(1, 20);
        $unitPrice = $this->faker->randomElement([650000, 850000, 1250000]);

        return [
            'sales_order_id' => SalesOrder::factory(),
            'product_id' => null,
            'product_name' => $this->faker->randomElement([
                'Kursi Rotan Sirkular',
                'Meja Jati Eco-Design',
                'Rak Bambu Minimalis',
            ]),
            'qty' => $qty,
            'unit_price' => $unitPrice,
            'subtotal' => round($qty * $unitPrice, 2),
        ];
    }
}
