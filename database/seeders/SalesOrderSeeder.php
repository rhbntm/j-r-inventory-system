<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SalesOrderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get existing products
        $products = \App\Models\Product::all();
        
        if ($products->isEmpty()) {
            $this->command->warn('No products found. Please seed products first.');
            return;
        }
        
        $this->command->info('Creating sample sales orders...');
        
        // Create delivered orders (10 orders)
        foreach ($products->take(10) as $product) {
            \App\Models\SalesOrder::factory()
                ->delivered()
                ->create(['product_id' => $product->id]);
        }
        
        // Create pending/shipping orders (10 orders)
        foreach ($products->skip(5)->take(10) as $product) {
            \App\Models\SalesOrder::factory()
                ->pending()
                ->create(['product_id' => $product->id]);
        }
        
        // Create a few cancelled orders (5 orders)
        for ($i = 0; $i < 5; $i++) {
            \App\Models\SalesOrder::factory()
                ->cancelled()
                ->create([
                    'product_id' => $products->random()->id,
                ]);
        }
        
        $this->command->info('Sample sales orders created successfully!');
    }
}
