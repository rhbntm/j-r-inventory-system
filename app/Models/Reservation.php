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
    protected $fillable = ['product_id', 'customer_name', 'quantity', 'status', 'note'];

    /**
     * Activity log configuration
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['product_id', 'customer_name', 'quantity', 'status', 'note'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn(string $eventName) => "Reservation {$eventName}");
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Relationship: Reservation belongs to many sales orders (via pivot table)
     */
    public function salesOrders()
    {
        return $this->belongsToMany(SalesOrder::class, 'reservation_sales_order');
    }
    
    /**
     * Get the first/primary sales order for this reservation
     */
    public function salesOrder()
    {
        return $this->belongsToMany(SalesOrder::class, 'reservation_sales_order')->latest()->limit(1);
    }

    /**
     * Check if reservation has been converted to a sales order
     */
    public function hasSalesOrder(): bool
    {
        return $this->salesOrders()->exists();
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

            // Handle product changes (when user changes the product in edit form)
            $originalProductId = $reservation->getOriginal('product_id');
            $newProductId = $reservation->product_id;
            
            if ($originalProductId !== $newProductId && $reservation->status === 'pending') {
                // Get both products
                $oldProduct = Product::find($originalProductId);
                $newProduct = Product::find($newProductId);
                
                if (!$newProduct) {
                    throw new Exception('New product not found');
                }
                
                // Check if new product has enough available stock
                if ($newProduct->available_stock < $reservation->quantity) {
                    throw new Exception("Cannot change to this product: insufficient available stock. Available: {$newProduct->available_stock}, Needed: {$reservation->quantity}");
                }
                
                // Release reserved quantity from old product
                if ($oldProduct) {
                    $oldProduct->adjustReservedQuantity(-1 * $reservation->quantity);
                }
                
                // Reserve quantity on new product
                $newProduct->adjustReservedQuantity($reservation->quantity);
                
                // Update product reference
                $product = $newProduct;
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
                
                // If cancelling a confirmed reservation, restore the stock
                if ($reservation->getOriginal('status') === 'confirmed') {
                    // Create stock movement to restore stock
                    StockMovement::create([
                        'product_id' => $product->id,
                        'type' => 'in',
                        'quantity' => $reservation->quantity,
                        'note' => "Reservation #{$reservation->id} cancelled - stock restored",
                    ]);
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
            
            // If deleted while confirmed, restore the stock
            if ($reservation->status === 'confirmed') {
                // Create stock movement to restore stock
                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => 'in',
                    'quantity' => $reservation->quantity,
                    'note' => "Reservation #{$reservation->id} deleted - stock restored",
                ]);
            }

            $product->refresh();
            $product->evaluateStatusFromReservations();
        });
    }
}
