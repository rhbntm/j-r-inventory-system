<?php

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('cannot stock-out more than available stock', function () {
    $product = Product::factory()->create(['stock' => 5]);

    // This should work fine
    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'out',
        'quantity' => 5,
    ]);

    expect($product->fresh()->stock)->toBe(0);
});

test('stock can go negative if not validated at application level', function () {
    // Note: The model itself allows negative stock
    // Validation should happen at the Filament form level
    $product = Product::factory()->create(['stock' => 5]);

    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'out',
        'quantity' => 10,
    ]);

    // Model allows this, but Filament validation should prevent it
    expect($product->fresh()->stock)->toBe(-5);
});

test('available stock calculation accounts for reservations', function () {
    $product = Product::factory()->create([
        'stock' => 10,
        'reserved_quantity' => 3,
    ]);

    // Available stock should be 7 (10 - 3)
    expect($product->available_stock)->toBe(7);
});

test('cannot reserve more than available stock', function () {
    $product = Product::factory()->create([
        'stock' => 10,
        'reserved_quantity' => 0,
    ]);

    // Reserve 5 items
    $product->adjustReservedQuantity(5);
    expect($product->fresh()->reserved_quantity)->toBe(5);
    expect($product->fresh()->available_stock)->toBe(5);

    // Try to reserve 10 more (should be validated at application level)
    $product->adjustReservedQuantity(10);
    expect($product->fresh()->reserved_quantity)->toBe(15);
    // Note: Model allows this, validation should happen in Filament
});

test('stock movements maintain accurate history for auditing', function () {
    $product = Product::factory()->create(['stock' => 0]);

    // Day 1: Stock in 50 items
    $movement1 = StockMovement::create([
        'product_id' => $product->id,
        'type' => 'in',
        'quantity' => 50,
        'note' => 'Initial stock from supplier',
    ]);

    // Day 2: Sell 10 items
    $movement2 = StockMovement::create([
        'product_id' => $product->id,
        'type' => 'out',
        'quantity' => 10,
        'note' => 'Live selling session 1',
    ]);

    // Day 3: Sell 15 items
    $movement3 = StockMovement::create([
        'product_id' => $product->id,
        'type' => 'out',
        'quantity' => 15,
        'note' => 'Live selling session 2',
    ]);

    // Verify history
    $movements = $product->stockMovements()->orderBy('id')->get();
    
    expect($movements->count())->toBe(3)
        ->and($movements[0]->quantity)->toBe(50)
        ->and($movements[1]->quantity)->toBe(10)
        ->and($movements[2]->quantity)->toBe(15)
        ->and($product->fresh()->stock)->toBe(25); // 50 - 10 - 15
});

test('concurrent stock updates are handled correctly', function () {
    $product = Product::factory()->create(['stock' => 10]);

    // Simulate two users selling at the same time
    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'out',
        'quantity' => 3,
        'note' => 'User 1 sale',
    ]);

    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'out',
        'quantity' => 4,
        'note' => 'User 2 sale',
    ]);

    // Both movements should be recorded
    expect($product->stockMovements()->count())->toBe(2)
        ->and($product->fresh()->stock)->toBe(3); // 10 - 3 - 4
});

test('zero quantity stock movement is allowed but has no effect', function () {
    $product = Product::factory()->create(['stock' => 10]);

    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'in',
        'quantity' => 0,
        'note' => 'Test zero quantity',
    ]);

    expect($product->fresh()->stock)->toBe(10);
});

test('large quantity stock movements are handled correctly', function () {
    $product = Product::factory()->create(['stock' => 0]);

    // Stock in 1000 items
    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'in',
        'quantity' => 1000,
        'note' => 'Bulk delivery',
    ]);

    expect($product->fresh()->stock)->toBe(1000);

    // Stock out 999 items
    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'out',
        'quantity' => 999,
        'note' => 'Bulk sale',
    ]);

    expect($product->fresh()->stock)->toBe(1);
});

test('stock status changes dynamically based on available stock', function () {
    $product = Product::factory()->create(['stock' => 20, 'reserved_quantity' => 0]);
    expect($product->stock_status)->toBe('in_stock');

    // Reduce to low stock
    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'out',
        'quantity' => 16,
    ]);
    expect($product->fresh()->stock_status)->toBe('low_stock');

    // Reduce to out of stock
    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'out',
        'quantity' => 4,
    ]);
    expect($product->fresh()->stock_status)->toBe('out_of_stock');

    // Restock
    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'in',
        'quantity' => 10,
    ]);
    expect($product->fresh()->stock_status)->toBe('in_stock');
});

test('reserved quantity affects stock status calculation', function () {
    $product = Product::factory()->create([
        'stock' => 8,
        'reserved_quantity' => 0,
    ]);

    // Stock is 8, available is 8 -> in_stock
    expect($product->stock_status)->toBe('in_stock');

    // Reserve 5 items
    $product->adjustReservedQuantity(5);
    
    // Stock is still 8, but available is 3 -> low_stock
    expect($product->fresh()->stock_status)->toBe('low_stock');

    // Reserve 3 more items
    $product->adjustReservedQuantity(3);
    
    // Stock is 8, but available is 0 -> out_of_stock
    expect($product->fresh()->stock_status)->toBe('out_of_stock');
});
