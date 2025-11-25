<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\SalesOrderItem;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SalesOrder>
 */
class SalesOrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $orderDate = fake()->dateTimeBetween('-3 months', 'now');
        $status = fake()->randomElement(['pending', 'shipping', 'delivered', 'cancelled', 'refunded']);
        
        // We'll calculate total_amount and actual_income after items are created
        $platformDeduction = fake()->randomFloat(2, 10, 100);
        
        return [
            'order_id' => $this->generateShopeeOrderId(),
            'buyer_name' => fake()->name(),
            'platform' => fake()->randomElement(['shopee', 'lazada', 'tiktok', 'facebook', 'instagram']),
            'status' => $status,
            'platform_deduction' => $platformDeduction,
            'total_amount' => 0, // Will be calculated after items are created
            'actual_income' => 0, // Will be calculated after items are created
            'notes' => $status === 'cancelled' ? 'Customer requested cancellation' : null,
            'order_date' => $orderDate,
            'delivered_date' => $status === 'delivered' ? fake()->dateTimeBetween($orderDate, 'now') : null,
        ];
    }
    
    /**
     * Configure the model factory.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (\App\Models\SalesOrder $salesOrder) {
            // Create 1-3 random line items
            $itemCount = fake()->numberBetween(1, 3);
            
            for ($i = 0; $i < $itemCount; $i++) {
                SalesOrderItem::factory()->create([
                    'sales_order_id' => $salesOrder->id,
                ]);
            }
            
            // Recalculate totals from line items
            $salesOrder->recalculateTotals();
        });
    }
    
    /**
     * Generate a Shopee-style order ID
     */
    private function generateShopeeOrderId(): string
    {
        $date = fake()->dateTimeBetween('-3 months', 'now')->format('ymd');
        $random = strtoupper(fake()->bothify('??######??'));
        return $date . $random;
    }
    
    /**
     * State for delivered orders
     */
    public function delivered(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'delivered',
            'delivered_date' => fake()->dateTimeBetween($attributes['order_date'], 'now'),
        ]);
    }
    
    /**
     * State for pending orders
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'delivered_date' => null,
        ]);
    }
    
    /**
     * State for cancelled orders
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
            'delivered_date' => null,
            'notes' => fake()->randomElement([
                'Customer requested cancellation',
                'Out of stock',
                'Wrong item ordered',
                'Duplicate order',
            ]),
        ]);
    }
}
