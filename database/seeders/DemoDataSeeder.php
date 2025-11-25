<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Reservation;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * Seed realistic demo data for training and testing.
     */
    public function run(): void
    {
        $this->command->info('Seeding demo products...');
        
        // Create realistic clothing products
        $products = [
            // T-Shirts
            [
                'sku' => 'TSH-BLK-M-001',
                'name' => 'Basic Cotton T-Shirt',
                'category' => 'Tops',
                'size' => 'M',
                'color' => 'Black',
                'fabric_type' => 'Cotton',
                'cost_price' => 120.00,
                'selling_price' => 299.00,
                'stock' => 0, // Will be set via stock movements
            ],
            [
                'sku' => 'TSH-WHI-L-002',
                'name' => 'Basic Cotton T-Shirt',
                'category' => 'Tops',
                'size' => 'L',
                'color' => 'White',
                'fabric_type' => 'Cotton',
                'cost_price' => 120.00,
                'selling_price' => 299.00,
                'stock' => 0,
            ],
            [
                'sku' => 'TSH-NAV-S-003',
                'name' => 'Premium Cotton T-Shirt',
                'category' => 'Tops',
                'size' => 'S',
                'color' => 'Navy',
                'fabric_type' => 'Cotton',
                'cost_price' => 150.00,
                'selling_price' => 349.00,
                'stock' => 0,
            ],
            
            // Dresses
            [
                'sku' => 'DRS-FLO-M-004',
                'name' => 'Floral Summer Dress',
                'category' => 'Dresses',
                'size' => 'M',
                'color' => 'Floral',
                'fabric_type' => 'Cotton',
                'cost_price' => 280.00,
                'selling_price' => 699.00,
                'stock' => 0,
            ],
            [
                'sku' => 'DRS-BLK-L-005',
                'name' => 'Little Black Dress',
                'category' => 'Dresses',
                'size' => 'L',
                'color' => 'Black',
                'fabric_type' => 'Polyester',
                'cost_price' => 320.00,
                'selling_price' => 799.00,
                'stock' => 0,
            ],
            
            // Jeans
            [
                'sku' => 'JNS-BLU-30-006',
                'name' => 'Skinny Jeans',
                'category' => 'Bottoms',
                'size' => '30',
                'color' => 'Blue',
                'fabric_type' => 'Denim',
                'cost_price' => 350.00,
                'selling_price' => 899.00,
                'stock' => 0,
            ],
            [
                'sku' => 'JNS-BLK-32-007',
                'name' => 'Skinny Jeans',
                'category' => 'Bottoms',
                'size' => '32',
                'color' => 'Black',
                'fabric_type' => 'Denim',
                'cost_price' => 350.00,
                'selling_price' => 899.00,
                'stock' => 0,
            ],
            
            // Jackets
            [
                'sku' => 'JKT-DEN-M-008',
                'name' => 'Denim Jacket',
                'category' => 'Outerwear',
                'size' => 'M',
                'color' => 'Blue',
                'fabric_type' => 'Denim',
                'cost_price' => 450.00,
                'selling_price' => 1199.00,
                'stock' => 0,
            ],
            [
                'sku' => 'JKT-LEA-L-009',
                'name' => 'Leather Jacket',
                'category' => 'Outerwear',
                'size' => 'L',
                'color' => 'Black',
                'fabric_type' => 'Leather',
                'cost_price' => 800.00,
                'selling_price' => 1999.00,
                'stock' => 0,
            ],
            
            // Accessories
            [
                'sku' => 'SCF-SLK-OS-010',
                'name' => 'Silk Scarf',
                'category' => 'Accessories',
                'size' => 'One Size',
                'color' => 'Multi',
                'fabric_type' => 'Silk',
                'cost_price' => 180.00,
                'selling_price' => 499.00,
                'stock' => 0,
            ],
        ];

        foreach ($products as $productData) {
            Product::create($productData);
        }

        $this->command->info('Created ' . count($products) . ' demo products.');
        
        // Create stock movements to simulate business activity
        $this->command->info('Seeding stock movements...');
        
        $allProducts = Product::all();
        
        // Simulate initial stock delivery (2 weeks ago)
        foreach ($allProducts as $product) {
            StockMovement::create([
                'product_id' => $product->id,
                'type' => 'in',
                'quantity' => rand(20, 50),
                'note' => 'Initial stock from supplier',
                'created_at' => now()->subDays(14),
            ]);
        }
        
        // Simulate first live selling session (10 days ago)
        $liveSession1Products = $allProducts->random(5);
        foreach ($liveSession1Products as $product) {
            StockMovement::create([
                'product_id' => $product->id,
                'type' => 'out',
                'quantity' => rand(5, 15),
                'note' => 'Sold during Shopee live session #1',
                'created_at' => now()->subDays(10),
            ]);
        }
        
        // Simulate second live selling session (7 days ago)
        $liveSession2Products = $allProducts->random(6);
        foreach ($liveSession2Products as $product) {
            StockMovement::create([
                'product_id' => $product->id,
                'type' => 'out',
                'quantity' => rand(3, 12),
                'note' => 'Sold during Shopee live session #2',
                'created_at' => now()->subDays(7),
            ]);
        }
        
        // Simulate restock (5 days ago)
        $restockProducts = $allProducts->random(4);
        foreach ($restockProducts as $product) {
            StockMovement::create([
                'product_id' => $product->id,
                'type' => 'in',
                'quantity' => rand(15, 30),
                'note' => 'Restocked from supplier',
                'created_at' => now()->subDays(5),
            ]);
        }
        
        // Simulate third live selling session (3 days ago)
        $liveSession3Products = $allProducts->random(7);
        foreach ($liveSession3Products as $product) {
            StockMovement::create([
                'product_id' => $product->id,
                'type' => 'out',
                'quantity' => rand(4, 10),
                'note' => 'Sold during Shopee live session #3',
                'created_at' => now()->subDays(3),
            ]);
        }
        
        // Simulate recent individual sales (yesterday)
        $recentSalesProducts = $allProducts->random(3);
        foreach ($recentSalesProducts as $product) {
            StockMovement::create([
                'product_id' => $product->id,
                'type' => 'out',
                'quantity' => rand(1, 3),
                'note' => 'Online order',
                'created_at' => now()->subDay(),
            ]);
        }
        
        $this->command->info('Created stock movement history.');
        
        // Create some reservations
        $this->command->info('Seeding reservations...');
        
        // Refresh products to get updated stock levels
        $allProducts = Product::all();
        $reservationProducts = $allProducts->filter(function ($product) {
            return $product->stock > 3;
        });
        
        if ($reservationProducts->count() > 0) {
            $productsToReserve = $reservationProducts->random(min(3, $reservationProducts->count()));
            foreach ($productsToReserve as $product) {
                Reservation::create([
                    'product_id' => $product->id,
                    'quantity' => rand(1, 2),
                    'status' => 'pending',
                    'note' => 'Reserved for customer via Shopee message',
                    'created_at' => now()->subHours(rand(2, 48)),
                ]);
            }
            $this->command->info('Created demo reservations.');
        } else {
            $this->command->info('Skipped reservations (insufficient stock on products).');
        }
        $this->command->info('Demo data seeding complete!');
        $this->command->info('');
        $this->command->info('Summary:');
        $this->command->info('- Products: ' . Product::count());
        $this->command->info('- Stock Movements: ' . StockMovement::count());
        $this->command->info('- Reservations: ' . Reservation::count());
        $this->command->info('- Low Stock Items: ' . Product::whereRaw('(stock - COALESCE(reserved_quantity, 0)) <= 5')->count());
    }
}
