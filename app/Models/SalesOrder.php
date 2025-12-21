<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class SalesOrder extends Model
{
    use HasFactory, LogsActivity;
    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_SHIPPING = 'shipping';
    const STATUS_DELIVERED = 'delivered';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'reservation_id',
        'order_id',
        'buyer_name',
        'platform',
        'status',
        'platform_deduction',
        'actual_income',
        'total_amount',
        'notes',
        'order_date',
        'delivered_date',
    ];

    protected $casts = [
        'order_date' => 'date',
        'delivered_date' => 'date',
        'platform_deduction' => 'decimal:2',
        'actual_income' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    /**
     * Relationship: Sales order has many line items
     */
    public function items()
    {
        return $this->hasMany(SalesOrderItem::class);
    }

    /**
     * Relationship: Sales order belongs to a reservation (optional, legacy)
     */
    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }
    
    /**
     * Relationship: Sales order belongs to many reservations (via pivot table)
     */
    public function reservations()
    {
        return $this->belongsToMany(Reservation::class, 'reservation_sales_order');
    }

    /**
     * Activity log configuration
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['reservation_id', 'order_id', 'buyer_name', 'platform', 'status', 'total_amount', 'platform_deduction', 'actual_income'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn(string $eventName) => "Sales order {$eventName}");
    }

    /**
     * Accessor: Total cost (sum of all line items' cost)
     */
    public function getTotalCostAttribute()
    {
        return $this->items->sum(function ($item) {
            return $item->cost_price * $item->quantity;
        });
    }

    /**
     * Accessor: Total selling price (sum of all line items' subtotal)
     */
    public function getTotalSellingPriceAttribute()
    {
        return $this->items->sum('subtotal');
    }

    /**
     * Accessor: Profit (actual_income - total_cost)
     */
    public function getProfitAttribute()
    {
        return $this->actual_income - $this->total_cost;
    }

    /**
     * Accessor: Profit margin percentage
     */
    public function getProfitMarginAttribute()
    {
        if ($this->total_selling_price == 0) {
            return 0;
        }
        return ($this->profit / $this->total_selling_price) * 100;
    }

    /**
     * Boot method to handle model events
     */
    protected static function booted()
    {
        parent::boot();

        // Calculate total_amount and actual_income when creating
        static::creating(function ($salesOrder) {
            // These will be calculated after items are saved
            // See SalesOrderResource for the actual calculation logic
        });

        // Recalculate actual_income when updating
        static::updating(function ($salesOrder) {
            if ($salesOrder->isDirty('total_amount') || $salesOrder->isDirty('platform_deduction')) {
                $salesOrder->actual_income = $salesOrder->total_amount - $salesOrder->platform_deduction;
            }
        });
    }

    /**
     * Helper method: Recalculate totals from line items
     */
    public function recalculateTotals()
    {
        $this->total_amount = $this->items->sum('subtotal');
        $this->actual_income = $this->total_amount - $this->platform_deduction;
        $this->save();
    }
}
