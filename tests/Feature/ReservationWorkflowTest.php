<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Product;
use App\Models\Reservation;

uses(RefreshDatabase::class);

it('reserves, confirms and cancels correctly', function () {
    // create product
    $product = Product::create([
        'sku' => 'T-100',
        'name' => 'Test Product',
        'stock' => 10,
        'cost_price' => 0,
        'selling_price' => 0,
        'status' => 'available',
    ]);

    $product->refresh();

    expect($product->reserved_quantity)->toBe(0);
    expect($product->available_stock)->toBe(10);

    // create reservation (pending) — should increment reserved_quantity
    $reservation = Reservation::create([
        'product_id' => $product->id,
        'quantity' => 3,
        'status' => 'pending',
    ]);
    $product->refresh();
    expect($product->reserved_quantity)->toBe(3);
    expect($product->available_stock)->toBe(7);
    expect($product->status)->toBe('reserved');

    // confirming the reservation creates a stock movement and reduces reserved_quantity
    $reservation->update(['status' => 'confirmed']);
    $product->refresh();

    $exists = \Illuminate\Support\Facades\DB::table('stock_movements')
        ->where(['product_id' => $product->id, 'type' => 'out', 'quantity' => 3])
        ->exists();

    expect($exists)->toBeTrue();

    expect($product->stock)->toBe(7); // 10 - 3
    expect($product->reserved_quantity)->toBe(0);
    expect($product->status)->toBe('to_be_shipped');

    // create another reservation and then cancel it
    $r2 = Reservation::create(['product_id'=>$product->id,'quantity'=>2,'status'=>'pending']);
    $product->refresh();
    expect($product->reserved_quantity)->toBe(2);

    $r2->update(['status'=>'cancelled']);
    $product->refresh();
    expect($product->reserved_quantity)->toBe(0);
    // status should remain 'to_be_shipped' because an earlier reservation was confirmed
    expect($product->status)->toBe('to_be_shipped');

    // test cancelling a confirmed reservation restores stock
    $r3 = Reservation::create(['product_id'=>$product->id,'quantity'=>2,'status'=>'pending']);
    $product->refresh();
    expect($product->reserved_quantity)->toBe(2);
    
    // confirm the reservation (stock should be reduced)
    $r3->update(['status'=>'confirmed']);
    $product->refresh();
    expect($product->stock)->toBe(5); // 7 - 2
    expect($product->reserved_quantity)->toBe(0);
    
    // cancel the confirmed reservation (stock should be restored)
    $r3->update(['status'=>'cancelled']);
    $product->refresh();
    expect($product->stock)->toBe(7); // 5 + 2 restored
    
    // verify stock movement was created for restoration
    $restoredMovement = \Illuminate\Support\Facades\DB::table('stock_movements')
        ->where(['product_id' => $product->id, 'type' => 'in', 'quantity' => 2])
        ->where('note', 'like', '%cancelled - stock restored%')
        ->exists();
    expect($restoredMovement)->toBeTrue();
});