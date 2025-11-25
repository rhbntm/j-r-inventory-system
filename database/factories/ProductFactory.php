<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $categories = ['Tops', 'Bottoms', 'Dresses', 'Outerwear', 'Accessories'];
        $sizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
        $colors = ['Black', 'White', 'Navy', 'Red', 'Blue', 'Gray', 'Pink', 'Green', 'Beige'];
        $fabricTypes = ['Cotton', 'Polyester', 'Denim', 'Linen', 'Silk', 'Wool', 'Blend'];

        $category = $this->faker->randomElement($categories);
        $size = $this->faker->randomElement($sizes);
        $color = $this->faker->randomElement($colors);
        $fabricType = $this->faker->randomElement($fabricTypes);

        // Generate SKU based on attributes
        $sku = strtoupper(substr($category, 0, 3)) . '-' . 
               strtoupper(substr($color, 0, 3)) . '-' . 
               $size . '-' . 
               $this->faker->unique()->numberBetween(1000, 9999);

        return [
            'sku' => $sku,
            'name' => $this->faker->words(2, true) . ' ' . $category,
            'category' => $category,
            'size' => $size,
            'color' => $color,
            'fabric_type' => $fabricType,
            'cost_price' => $this->faker->randomFloat(2, 100, 500),
            'selling_price' => $this->faker->randomFloat(2, 200, 800),
            'stock' => $this->faker->numberBetween(0, 50),
            'reserved_quantity' => 0,
            // Don't set status here - let the model's booted() method set it to 'available'
        ];
    }

    /**
     * Indicate that the product is out of stock.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => 0,
        ]);
    }

    /**
     * Indicate that the product has low stock.
     */
    public function lowStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => $this->faker->numberBetween(1, 5),
        ]);
    }

    /**
     * Indicate that the product is in stock.
     */
    public function inStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => $this->faker->numberBetween(10, 100),
        ]);
    }

    /**
     * Indicate that the product is reserved.
     */
    public function reserved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'reserved',
            'reserved_quantity' => $this->faker->numberBetween(1, 5),
        ]);
    }

    /**
     * Indicate that the product is discontinued.
     */
    public function discontinued(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'discontinued',
        ]);
    }
}
