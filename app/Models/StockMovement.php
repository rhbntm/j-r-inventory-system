<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class StockMovement extends Model
{
    use HasFactory, LogsActivity;
    protected $fillable = ['product_id', 'type', 'quantity', 'note'];

    /**
     * Activity log configuration
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['product_id', 'type', 'quantity', 'note'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn(string $eventName) => "Stock movement {$eventName}");
    }

    protected static function booted()
    {
        static::created(function ($movement) {
            $product = $movement->product;

            if ($movement->type === 'in') {
                $product->increment('stock', $movement->quantity);
            } else {
                $product->decrement('stock', $movement->quantity);
            }
            // Refresh product and update product-level status
            $product->refresh();

            // Do not override if product has been manually set to 'discontinued'
            if ($product->status === 'discontinued') {
                return;
            }

            // If stock reaches 0 or less, mark as unavailable
            if ($product->stock <= 0) {
                $product->update(['status' => 'unavailable']);
                return;
            }

            // If any out movements include a 'reserved' note, mark reserved.
            if ($movement->type === 'out' && $movement->note && stripos($movement->note, 'reserved') !== false) {
                $product->update(['status' => 'reserved']);
                return;
            }

            // If any out movements indicate shipping, mark to_be_shipped.
            if ($movement->type === 'out' && $movement->note && (stripos($movement->note, 'ship') !== false || stripos($movement->note, 'to be shipped') !== false || stripos($movement->note, 'to ship') !== false)) {
                $product->update(['status' => 'to_be_shipped']);
                return;
            }
        });

        static::updated(function ($movement) {
            $originalType = $movement->getOriginal('type');
            $originalQty = $movement->getOriginal('quantity');
            $product = $movement->product;

            // Remove original effect
            if ($originalType === 'in') {
                $product->decrement('stock', $originalQty);
            } else {
                $product->increment('stock', $originalQty);
            }

            // Apply new effect
            if ($movement->type === 'in') {
                $product->increment('stock', $movement->quantity);
            } else {
                $product->decrement('stock', $movement->quantity);
            }

            // After adjusting, refresh and re-evaluate product-level status only for reservation/shipping markers.
            $product->refresh();

            if ($product->status === 'discontinued') {
                return;
            }

            $movements = $product->stockMovements()->get();

            $hasReserved = $movements->contains(function ($m) {
                return $m->type === 'out' && $m->note && stripos($m->note, 'reserved') !== false;
            });

            $hasToBeShipped = $movements->contains(function ($m) {
                return $m->type === 'out' && $m->note && (
                    stripos($m->note, 'ship') !== false || stripos($m->note, 'to be shipped') !== false || stripos($m->note, 'to ship') !== false
                );
            });

            if ($hasReserved) {
                $product->update(['status' => 'reserved']);
            } elseif ($hasToBeShipped) {
                $product->update(['status' => 'to_be_shipped']);
            } else {
                // No reservation/shipping markers remain -> revert to 'available' unless discontinued
                $product->update(['status' => 'available']);
            }
        });

        static::deleted(function ($movement) {
            $product = $movement->product;

            if ($movement->type === 'in') {
                $product->decrement('stock', $movement->quantity);
            } else {
                $product->increment('stock', $movement->quantity);
            }

            // After deletion, refresh and re-evaluate product-level status only for reservation/shipping markers.
            $product->refresh();

            if ($product->status === 'discontinued') {
                return;
            }

            $movements = $product->stockMovements()->get();

            $hasReserved = $movements->contains(function ($m) {
                return $m->type === 'out' && $m->note && stripos($m->note, 'reserved') !== false;
            });

            $hasToBeShipped = $movements->contains(function ($m) {
                return $m->type === 'out' && $m->note && (
                    stripos($m->note, 'ship') !== false || stripos($m->note, 'to be shipped') !== false || stripos($m->note, 'to ship') !== false
                );
            });

            if ($hasReserved) {
                $product->update(['status' => 'reserved']);
            } elseif ($hasToBeShipped) {
                $product->update(['status' => 'to_be_shipped']);
            } else {
                $product->update(['status' => 'available']);
            }
        });
    }


    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
