<?php

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('stock-in movement increases product stock', function () {
    $product = Product::factory()->create(['stock' => 10]);

    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'in',
        'quantity' => 5,
        'note' => 'Supplier delivery',
    ]);

    expect($product->fresh()->stock)->toBe(15);
});

test('stock-out movement decreases product stock', function () {
    $product = Product::factory()->create(['stock' => 10]);

    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'out',
        'quantity' => 3,
        'note' => 'Sold during live session',
    ]);

    expect($product->fresh()->stock)->toBe(7);
});

test('multiple stock movements calculate correctly', function () {
    $product = Product::factory()->create(['stock' => 0]);

    // Stock in 20
    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'in',
        'quantity' => 20,
    ]);

    // Stock out 5
    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'out',
        'quantity' => 5,
    ]);

    // Stock in 10
    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'in',
        'quantity' => 10,
    ]);

    // Stock out 8
    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'out',
        'quantity' => 8,
    ]);

    // Expected: 0 + 20 - 5 + 10 - 8 = 17
    expect($product->fresh()->stock)->toBe(17);
});

test('updating stock movement type recalculates stock correctly', function () {
    $product = Product::factory()->create(['stock' => 10]);

    $movement = StockMovement::create([
        'product_id' => $product->id,
        'type' => 'in',
        'quantity' => 5,
    ]);

    expect($product->fresh()->stock)->toBe(15);

    // Change from 'in' to 'out'
    $movement->update(['type' => 'out']);

    // Should reverse the +5 and apply -5: 10 - 5 = 5
    expect($product->fresh()->stock)->toBe(5);
});

test('updating stock movement quantity recalculates stock correctly', function () {
    $product = Product::factory()->create(['stock' => 10]);

    $movement = StockMovement::create([
        'product_id' => $product->id,
        'type' => 'in',
        'quantity' => 5,
    ]);

    expect($product->fresh()->stock)->toBe(15);

    // Change quantity from 5 to 8
    $movement->update(['quantity' => 8]);

    // Should remove old +5 and add new +8: 10 + 8 = 18
    expect($product->fresh()->stock)->toBe(18);
});

test('deleting stock movement reverses its effect on stock', function () {
    $product = Product::factory()->create(['stock' => 10]);

    $movement = StockMovement::create([
        'product_id' => $product->id,
        'type' => 'in',
        'quantity' => 7,
    ]);

    expect($product->fresh()->stock)->toBe(17);

    $movement->delete();

    expect($product->fresh()->stock)->toBe(10);
});

test('stock movement with reserved note sets product status to reserved', function () {
    $product = Product::factory()->create(['status' => 'available']);

    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'out',
        'quantity' => 2,
        'note' => 'Reserved for customer John',
    ]);

    expect($product->fresh()->status)->toBe('reserved');
});

test('stock movement with shipping note sets product status to to_be_shipped', function () {
    $product = Product::factory()->create(['status' => 'available']);

    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'out',
        'quantity' => 1,
        'note' => 'To be shipped tomorrow',
    ]);

    expect($product->fresh()->status)->toBe('to_be_shipped');
});

test('discontinued product status is not changed by stock movements', function () {
    $product = Product::factory()->create(['status' => 'discontinued']);

    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'out',
        'quantity' => 1,
        'note' => 'Reserved for customer',
    ]);

    expect($product->fresh()->status)->toBe('discontinued');
});

test('stock movement belongs to product', function () {
    $product = Product::factory()->create();
    $movement = StockMovement::create([
        'product_id' => $product->id,
        'type' => 'in',
        'quantity' => 5,
    ]);

    expect($movement->product->id)->toBe($product->id);
});

test('product can have multiple stock movements', function () {
    $product = Product::factory()->create(['stock' => 0]);

    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'in',
        'quantity' => 10,
    ]);

    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'out',
        'quantity' => 3,
    ]);

    StockMovement::create([
        'product_id' => $product->id,
        'type' => 'in',
        'quantity' => 5,
    ]);

    expect($product->stockMovements()->count())->toBe(3)
        ->and($product->fresh()->stock)->toBe(12);
});

test('cannot create stock movement without product_id', function () {
    expect(fn() => StockMovement::create([
        'type' => 'in',
        'quantity' => 5,
    ]))->toThrow(\Illuminate\Database\QueryException::class);
});

test('stock movement stores note correctly', function () {
    $product = Product::factory()->create();

    $movement = StockMovement::create([
        'product_id' => $product->id,
        'type' => 'in',
        'quantity' => 10,
        'note' => 'Received from Supplier ABC',
    ]);

    expect($movement->note)->toBe('Received from Supplier ABC');
});

test('deleting all reservation movements reverts status to available', function () {
    $product = Product::factory()->create(['status' => 'available', 'stock' => 10]);

    $movement1 = StockMovement::create([
        'product_id' => $product->id,
        'type' => 'out',
        'quantity' => 2,
        'note' => 'Reserved for customer',
    ]);

    expect($product->fresh()->status)->toBe('reserved');

    $movement1->delete();

    expect($product->fresh()->status)->toBe('available');
});
