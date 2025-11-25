<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\StockMovement;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Exception;

class Reservation extends Model
{
    use HasFactory, LogsActivity;
    protected $fillable = ['product_id', 'quantity', 'status', 'note'];

    /**
     * Activity log configuration
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['product_id', 'quantity', 'status', 'note'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn(string $eventName) => "Reservation {$eventName}");
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    protected static function booted()
    {
        // When creating a reservation, reserve the quantity on the product (pending)
        static::creating(function ($reservation) {
            $product = Product::find($reservation->product_id);
            if (! $product) {
                throw new Exception('Product not found for reservation');
            }

            if ($product->status === 'discontinued') {
                throw new Exception('Cannot create reservation for discontinued product');
            }

            // Ensure enough available stock to reserve
            if ($product->available_stock < $reservation->quantity) {
                throw new Exception('Cannot create reservation: insufficient available stock');
            }

            // Increment reserved_quantity
            $product->adjustReservedQuantity($reservation->quantity);
        });

        static::created(function ($reservation) {
            // After created, set product-level status to reserved (if not discontinued)
            $product = $reservation->product;
            if ($product && $product->status !== 'discontinued') {
                $product->update(['status' => 'reserved']);
            }
        });

        // When reservation is updated, handle transitions
        static::updated(function ($reservation) {
            $product = $reservation->product;
            if (! $product) {
                return;
            }

            // Validate quantity changes to prevent exceeding available stock
            $originalQuantity = $reservation->getOriginal('quantity');
            $newQuantity = $reservation->quantity;
            
            if ($originalQuantity !== $newQuantity && $reservation->status === 'pending') {
                $currentReserved = $product->reserved_quantity - $originalQuantity;
                $availableForReservation = $product->stock - $currentReserved;
                
                if ($newQuantity > $availableForReservation) {
                    throw new Exception("Cannot update reservation quantity: insufficient available stock. Available: {$availableForReservation}, Requested: {$newQuantity}");
                }
                
                // Adjust reserved quantity based on the difference
                $difference = $newQuantity - $originalQuantity;
                $product->adjustReservedQuantity($difference);
            }

            // If confirmed, create an outgoing stock movement and mark to_be_shipped
            if ($reservation->getOriginal('status') !== 'confirmed' && $reservation->status === 'confirmed') {
                // Confirming a reservation: ensure enough actual stock is available.
                if ($product->stock < $reservation->quantity) {
                    throw new Exception('Cannot confirm reservation: insufficient stock on product');
                }

                // Create stock movement to remove stock
                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => 'out',
                    'quantity' => $reservation->quantity,
                    'note' => "Reservation #{$reservation->id} confirmed",
                ]);

                // Decrement reserved quantity (if it was previously reserved)
                if ($product->reserved_quantity >= $reservation->quantity) {
                    $product->adjustReservedQuantity(-1 * $reservation->quantity);
                }

                if ($product->status !== 'discontinued') {
                    $product->update(['status' => 'to_be_shipped']);
                }

                return;
            }

            // If cancelled, re-evaluate product status from remaining reservations
            if ($reservation->getOriginal('status') !== 'cancelled' && $reservation->status === 'cancelled') {
                // If cancelling a pending reservation, release reserved_quantity
                if ($reservation->getOriginal('status') === 'pending') {
                    $product->adjustReservedQuantity(-1 * $reservation->quantity);
                }

                $product->refresh();
                $product->evaluateStatusFromReservations();
            }
        });

        // On deletion, re-evaluate product status
        static::deleted(function ($reservation) {
            $product = $reservation->product;
            if (! $product) {
                return;
            }

            // If deleted while pending, release reserved_quantity
            if ($reservation->status === 'pending') {
                $product->adjustReservedQuantity(-1 * $reservation->quantity);
            }

            $product->refresh();
            $product->evaluateStatusFromReservations();
        });
    }
}
