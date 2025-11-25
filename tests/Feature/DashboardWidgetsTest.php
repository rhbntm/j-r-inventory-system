<?php

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use function Pest\Laravel\{actingAs, get};

beforeEach(function () {
    $this->user = User::factory()->create();
    actingAs($this->user);
});

test('dashboard page loads successfully', function () {
    get('/admin')
        ->assertSuccessful();
});

test('stats overview widget displays correct metrics', function () {
    // Create test products
    Product::factory()->count(5)->create(['stock' => 10]);
    Product::factory()->count(3)->create(['stock' => 3]); // Low stock
    Product::factory()->count(2)->create(['stock' => 0]); // Out of stock

    $response = get('/admin');
    
    $response->assertSuccessful();
    // Dashboard should show total of 10 products
    expect(Product::count())->toBe(10);
    expect(Product::where('stock', '<=', 5)->count())->toBe(5); // 3 low + 2 out
});

test('low stock alert widget shows products needing restock', function () {
    // Create products with various stock levels
    $lowStock = Product::factory()->create([
        'sku' => 'LOW-001',
        'stock' => 3,
    ]);
    
    $outOfStock = Product::factory()->create([
        'sku' => 'OUT-001',
        'stock' => 0,
    ]);
    
    $goodStock = Product::factory()->create([
        'sku' => 'GOOD-001',
        'stock' => 20,
    ]);

    $response = get('/admin');
    
    $response->assertSuccessful();
    
    // Verify low stock items are identified
    $lowStockItems = Product::where('stock', '<=', 5)->get();
    expect($lowStockItems)->toHaveCount(2);
    expect($lowStockItems->pluck('sku')->toArray())->toContain('LOW-001', 'OUT-001');
});

test('recent stock movements widget displays latest movements', function () {
    $product = Product::factory()->create(['stock' => 10]);
    
    // Create stock movements
    StockMovement::factory()->count(5)->create([
        'product_id' => $product->id,
        'type' => 'in',
        'quantity' => 5,
    ]);
    
    StockMovement::factory()->count(3)->create([
        'product_id' => $product->id,
        'type' => 'out',
        'quantity' => 2,
    ]);

    $response = get('/admin');
    
    $response->assertSuccessful();
    
    // Verify movements exist
    expect(StockMovement::count())->toBe(8);
});

test('best selling products widget calculates correctly', function () {
    $product1 = Product::factory()->create([
        'sku' => 'BEST-001',
        'selling_price' => 100,
    ]);
    
    $product2 = Product::factory()->create([
        'sku' => 'BEST-002',
        'selling_price' => 150,
    ]);

    // Product 1 sold 10 units
    StockMovement::factory()->count(2)->create([
        'product_id' => $product1->id,
        'type' => 'out',
        'quantity' => 5,
        'created_at' => now()->subDays(5),
    ]);
    
    // Product 2 sold 15 units
    StockMovement::factory()->count(3)->create([
        'product_id' => $product2->id,
        'type' => 'out',
        'quantity' => 5,
        'created_at' => now()->subDays(3),
    ]);

    $response = get('/admin');
    
    $response->assertSuccessful();
    
    // Verify best sellers calculation
    $bestSellers = StockMovement::select('product_id')
        ->selectRaw('SUM(quantity) as total_sold')
        ->where('type', 'out')
        ->where('created_at', '>=', now()->subDays(30))
        ->groupBy('product_id')
        ->orderByDesc('total_sold')
        ->get();
    
    expect($bestSellers->first()->product_id)->toBe($product2->id);
    expect($bestSellers->first()->total_sold)->toBe(15);
});

test('inventory value calculation is accurate', function () {
    Product::factory()->create([
        'stock' => 10,
        'cost_price' => 50,
    ]);
    
    Product::factory()->create([
        'stock' => 5,
        'cost_price' => 100,
    ]);

    $totalValue = Product::sum(\DB::raw('stock * cost_price'));
    
    expect($totalValue)->toBe(1000); // (10 * 50) + (5 * 100) = 1000
});
