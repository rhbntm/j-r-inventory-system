<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SalesOrder extends Model
{
    use HasFactory;
    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_SHIPPING = 'shipping';
    const STATUS_DELIVERED = 'delivered';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'product_id',
        'order_id',
        'buyer_name',
        'platform',
        'status',
        'quantity',
        'cost_price',
        'selling_price',
        'platform_deduction',
        'actual_income',
        'notes',
        'order_date',
        'delivered_date',
    ];

    protected $casts = [
        'order_date' => 'date',
        'delivered_date' => 'date',
        'cost_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'platform_deduction' => 'decimal:2',
        'actual_income' => 'decimal:2',
    ];

    /**
     * Relationship: Sales order belongs to a product
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Accessor: Total cost (cost_price * quantity)
     */
    public function getTotalCostAttribute()
    {
        return $this->cost_price * $this->quantity;
    }

    /**
     * Accessor: Total selling price (selling_price * quantity)
     */
    public function getTotalSellingPriceAttribute()
    {
        return $this->selling_price * $this->quantity;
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
    protected static function boot()
    {
        parent::boot();

        // Auto-populate cost_price from product when creating
        static::creating(function ($salesOrder) {
            if (!$salesOrder->cost_price && $salesOrder->product) {
                $salesOrder->cost_price = $salesOrder->product->cost_price;
            }
            
            // Calculate actual_income if not set
            if (!$salesOrder->actual_income) {
                $salesOrder->actual_income = ($salesOrder->selling_price * $salesOrder->quantity) - $salesOrder->platform_deduction;
            }
        });

        // Recalculate actual_income when updating
        static::updating(function ($salesOrder) {
            $salesOrder->actual_income = ($salesOrder->selling_price * $salesOrder->quantity) - $salesOrder->platform_deduction;
        });
    }
}
