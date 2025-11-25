<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Product;
use App\Models\Reservation;

uses(RefreshDatabase::class);

it('prevents quantity updates that exceed available stock', function () {
    // create product
    $product = Product::create([
        'sku' => 'T-101',
        'name' => 'Test Product',
        'stock' => 5,
        'cost_price' => 0,
        'selling_price' => 0,
        'status' => 'available',
    ]);

    // create initial reservation
    $reservation = Reservation::create([
        'product_id' => $product->id,
        'quantity' => 2,
        'status' => 'pending',
    ]);

    $product->refresh();
    expect($product->available_stock)->toBe(3);

    // Try to update quantity to exceed available stock - should fail
    expect(function() use ($reservation) {
        $reservation->update(['quantity' => 6]);
    })->toThrow(Exception::class, 'Cannot update reservation quantity: insufficient available stock');

    // Valid quantity update should work
    $reservation->update(['quantity' => 3]);
    $product->refresh();
    expect($product->reserved_quantity)->toBe(3);
    expect($product->available_stock)->toBe(2);
});

it('allows quantity updates within available stock limits', function () {
    // create product
    $product = Product::create([
        'sku' => 'T-102',
        'name' => 'Test Product 2',
        'stock' => 10,
        'cost_price' => 0,
        'selling_price' => 0,
        'status' => 'available',
    ]);

    // create initial reservation
    $reservation = Reservation::create([
        'product_id' => $product->id,
        'quantity' => 3,
        'status' => 'pending',
    ]);

    $product->refresh();
    expect($product->available_stock)->toBe(7);

    // Valid quantity increase
    $reservation->update(['quantity' => 5]);
    $product->refresh();
    expect($product->reserved_quantity)->toBe(5);
    expect($product->available_stock)->toBe(5);

    // Valid quantity decrease
    $reservation->update(['quantity' => 2]);
    $product->refresh();
    expect($product->reserved_quantity)->toBe(2);
    expect($product->available_stock)->toBe(8);
});
