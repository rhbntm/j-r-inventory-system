<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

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
        $quantity = fake()->numberBetween(1, 5);
        $costPrice = fake()->randomFloat(2, 50, 500);
        $sellingPrice = $costPrice * fake()->randomFloat(2, 1.2, 2.5); // 20-150% markup
        $totalSellingPrice = $sellingPrice * $quantity;
        
        // Platform deduction: 8-12% of total selling price
        $platformDeduction = $totalSellingPrice * fake()->randomFloat(2, 0.08, 0.12);
        $actualIncome = $totalSellingPrice - $platformDeduction;
        
        $orderDate = fake()->dateTimeBetween('-3 months', 'now');
        $status = fake()->randomElement(['pending', 'shipping', 'delivered', 'cancelled', 'refunded']);
        
        return [
            'product_id' => \App\Models\Product::factory(),
            'order_id' => $this->generateShopeeOrderId(),
            'buyer_name' => fake()->name(),
            'platform' => fake()->randomElement(['shopee', 'lazada', 'tiktok', 'facebook', 'instagram']),
            'status' => $status,
            'quantity' => $quantity,
            'cost_price' => $costPrice,
            'selling_price' => $sellingPrice,
            'platform_deduction' => $platformDeduction,
            'actual_income' => $actualIncome,
            'notes' => $status === 'cancelled' ? 'Customer requested cancellation' : null,
            'order_date' => $orderDate,
            'delivered_date' => $status === 'delivered' ? fake()->dateTimeBetween($orderDate, 'now') : null,
        ];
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
