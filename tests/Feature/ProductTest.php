<?php

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('can create a product with all attributes', function () {
    $product = Product::create([
        'sku' => 'TSH-BLK-M-001',
        'name' => 'Basic T-Shirt',
        'category' => 'Tops',
        'size' => 'M',
        'color' => 'Black',
        'fabric_type' => 'Cotton',
        'cost_price' => 150.00,
        'selling_price' => 299.00,
        'stock' => 0,
    ]);

    expect($product->sku)->toBe('TSH-BLK-M-001')
        ->and($product->name)->toBe('Basic T-Shirt')
        ->and($product->size)->toBe('M')
        ->and($product->color)->toBe('Black')
        ->and($product->fabric_type)->toBe('Cotton')
        ->and($product->status)->toBe('available') // Default status
        ->and($product->stock)->toBe(0);
});

test('product defaults to available status when created', function () {
    $product = Product::create([
        'sku' => 'TSH-001',
        'name' => 'Test Shirt',
        'selling_price' => 299.00,
        'stock' => 0,
    ]);

    expect($product->status)->toBe('available');
});

test('can update product attributes', function () {
    $product = Product::factory()->create([
        'name' => 'Old Name',
        'selling_price' => 299.00,
    ]);

    $product->update([
        'name' => 'New Name',
        'selling_price' => 399.00,
    ]);

    expect($product->fresh()->name)->toBe('New Name')
        ->and((float)$product->fresh()->selling_price)->toBe(399.00);
});

test('can delete a product', function () {
    $product = Product::factory()->create();
    $productId = $product->id;

    $product->delete();

    expect(Product::find($productId))->toBeNull();
});

test('calculates available stock correctly', function () {
    $product = Product::factory()->create([
        'stock' => 10,
        'reserved_quantity' => 3,
    ]);

    expect($product->available_stock)->toBe(7);
});

test('available stock never goes negative', function () {
    $product = Product::factory()->create([
        'stock' => 5,
        'reserved_quantity' => 10,
    ]);

    expect($product->available_stock)->toBe(0);
});

test('stock status is out_of_stock when available stock is zero', function () {
    $product = Product::factory()->create([
        'stock' => 0,
        'reserved_quantity' => 0,
    ]);

    expect($product->stock_status)->toBe('out_of_stock');
});

test('stock status is low_stock when available stock is 5 or less', function () {
    $product = Product::factory()->create([
        'stock' => 5,
        'reserved_quantity' => 0,
    ]);

    expect($product->stock_status)->toBe('low_stock');
});

test('stock status is in_stock when available stock is above 5', function () {
    $product = Product::factory()->create([
        'stock' => 10,
        'reserved_quantity' => 0,
    ]);

    expect($product->stock_status)->toBe('in_stock');
});

test('can adjust reserved quantity up', function () {
    $product = Product::factory()->create([
        'reserved_quantity' => 5,
    ]);

    $product->adjustReservedQuantity(3);

    expect($product->fresh()->reserved_quantity)->toBe(8);
});

test('can adjust reserved quantity down', function () {
    $product = Product::factory()->create([
        'reserved_quantity' => 5,
    ]);

    $product->adjustReservedQuantity(-2);

    expect($product->fresh()->reserved_quantity)->toBe(3);
});

test('reserved quantity never goes negative when adjusted', function () {
    $product = Product::factory()->create([
        'reserved_quantity' => 3,
    ]);

    $product->adjustReservedQuantity(-10);

    expect($product->fresh()->reserved_quantity)->toBe(0);
});

test('product has stock movements relationship', function () {
    $product = Product::factory()->create();

    expect($product->stockMovements())->toBeInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class);
});

test('product has reservations relationship', function () {
    $product = Product::factory()->create();

    expect($product->reservations())->toBeInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class);
});

test('status label returns correct human readable text', function () {
    $product = Product::factory()->create(['status' => 'available']);
    expect($product->status_label)->toBe('Available');

    $product->update(['status' => 'reserved']);
    expect($product->fresh()->status_label)->toBe('Reserved');

    $product->update(['status' => 'to_be_shipped']);
    expect($product->fresh()->status_label)->toBe('To Be Shipped');

    $product->update(['status' => 'discontinued']);
    expect($product->fresh()->status_label)->toBe('Discontinued');
});
