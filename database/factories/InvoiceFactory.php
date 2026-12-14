<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\SalesOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $issueDate = now();

        return [
            'invoice_number' => 'INV-' . $issueDate->format('Ymd') . '-' . $this->faker->unique()->numerify('###'),
            'sales_order_id' => SalesOrder::factory()->confirmed(),
            'delivery_id' => null,
            'issue_date' => $issueDate->toDateString(),
            'due_date' => $issueDate->copy()->addDays(14)->toDateString(),
            'total_amount' => $this->faker->randomFloat(2, 500000, 15000000),
            'payment_status' => 'unpaid',
            'paid_at' => null,
            'pdf_path' => null,
            'created_by' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'payment_status' => 'paid',
            'paid_at' => now()->toDateString(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'payment_status' => 'cancelled',
            'paid_at' => null,
        ]);
    }
}
