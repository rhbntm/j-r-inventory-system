<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Product extends Model
{
    use HasFactory, LogsActivity;
    protected $fillable = [
        'sku',
        'name',
        'category',
        'category_id',
        'batch',
        'size',
        'color',
        'fabric_type',
        'image',
        'cost_price',
        'selling_price',
        'stock', // always current thanks to StockMovement booted()
        'reserved_quantity',
        'status',
    ];

    /**
     * Activity log configuration
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['sku', 'name', 'category', 'batch', 'size', 'color', 'fabric_type', 'cost_price', 'selling_price', 'stock', 'status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn(string $eventName) => "Product {$eventName}");
    }

    /**
     * Human readable status label for UI/export.
     */
    public function getStatusLabelAttribute()
    {
        $map = [
            'available' => 'Available',
            'reserved' => 'Reserved',
            'to_be_shipped' => 'To Be Shipped',
            'unavailable' => 'Unavailable',
            'discontinued' => 'Discontinued',
        ];

        return $map[$this->status] ?? 'Unknown';
    }

    /**
     * Derived stock status (inventory-focused): out_of_stock | low_stock | in_stock
     */
    public function getStockStatusAttribute(): string
    {
        // Use available stock (stock minus reserved) to determine inventory health
        $available = $this->available_stock;

        if ($available <= 0) {
            return 'out_of_stock';
        }

        if ($available <= 5) {
            return 'low_stock';
        }

        return 'in_stock';
    }


    /**
     * Available stock after subtracting reserved quantity.
     */
    public function getAvailableStockAttribute(): int
    {
        $available = $this->stock - ($this->reserved_quantity ?? 0);
        return $available > 0 ? (int) $available : 0;
    }

    /**
     * Adjust reserved quantity by delta (positive or negative). Ensures non-negative.
     */
    public function adjustReservedQuantity(int $delta): void
    {
        $new = max(0, ($this->reserved_quantity ?? 0) + $delta);
        $this->update(['reserved_quantity' => $new]);
    }

    /**
     * Total quantity added to stock (all stock-in movements).
     * This is a calculated field from stock_movements table.
     */
    public function getTotalStockInAttribute(): int
    {
        return $this->stockMovements()
            ->where('type', 'in')
            ->sum('quantity') ?? 0;
    }

    /**
     * Total quantity removed from stock (all stock-out movements).
     * This is a calculated field from stock_movements table.
     */
    public function getTotalStockOutAttribute(): int
    {
        return $this->stockMovements()
            ->where('type', 'out')
            ->sum('quantity') ?? 0;
    }

    protected static function booted()
    {
        // Default new products to 'available' as product-level status
        static::creating(function ($product) {
            if (empty($product->status)) {
                $product->status = 'available';
            }
        });
    }

    // Relationship to stock movements
    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function salesOrders()
    {
        return $this->hasMany(SalesOrder::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function salesOrderItems()
    {
        return $this->hasMany(SalesOrderItem::class);
    }

    /**
     * Evaluate and set product-level status from existing reservations.
     * Priority: if any reservation is 'confirmed' -> 'to_be_shipped'
     * else if any reservation is 'pending' -> 'reserved'
     * else -> 'available' (unless discontinued or unavailable)
     */
    public function evaluateStatusFromReservations()
    {
        // Don't auto-update status for discontinued or unavailable products
        // These are manual statuses that should not be changed by the reservation system
        if (in_array($this->status, ['discontinued', 'unavailable'])) {
            return;
        }

        $hasConfirmed = $this->reservations()->where('status', 'confirmed')->exists();
        if ($hasConfirmed) {
            $this->update(['status' => 'to_be_shipped']);
            return;
        }

        $hasPending = $this->reservations()->where('status', 'pending')->exists();
        if ($hasPending) {
            $this->update(['status' => 'reserved']);
            return;
        }

        $this->update(['status' => 'available']);
    }

    // currentStock() is no longer needed:
    // public function currentStock(): int
    // {
    //     return $this->stockMovements()->sum(
    //         \DB::raw("CASE WHEN type='in' THEN quantity ELSE -quantity END")
    //     );
    // }
}
