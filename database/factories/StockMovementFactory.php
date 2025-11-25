<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

class StockMovementFactory extends Factory
{
    protected $model = StockMovement::class;

    public function definition(): array
    {
        $types = ['in', 'out'];
        $type = $this->faker->randomElement($types);

        $notes = [
            'in' => [
                'Supplier delivery',
                'Restocked from warehouse',
                'New inventory arrival',
                'Bulk order received',
            ],
            'out' => [
                'Sold during live session',
                'Customer purchase',
                'Online order',
                'Walk-in sale',
            ],
        ];

        return [
            'product_id' => Product::factory(),
            'type' => $type,
            'quantity' => $this->faker->numberBetween(1, 20),
            'note' => $this->faker->randomElement($notes[$type]),
        ];
    }

    /**
     * Indicate that this is a stock-in movement.
     */
    public function stockIn(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'in',
            'note' => $this->faker->randomElement([
                'Supplier delivery',
                'Restocked from warehouse',
                'New inventory arrival',
            ]),
        ]);
    }

    /**
     * Indicate that this is a stock-out movement.
     */
    public function stockOut(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'out',
            'note' => $this->faker->randomElement([
                'Sold during live session',
                'Customer purchase',
                'Online order',
            ]),
        ]);
    }
}
