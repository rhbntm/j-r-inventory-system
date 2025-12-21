<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SalesOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'sales_order_id',
        'product_id',
        'quantity',
        'cost_price',
        'selling_price',
        'subtotal',
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    /**
     * Relationship: Line item belongs to a sales order
     */
    public function salesOrder()
    {
        return $this->belongsTo(SalesOrder::class);
    }

    /**
     * Relationship: Line item belongs to a product
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Boot method to handle model events
     */
    protected static function booted()
    {
        parent::boot();

        // Auto-calculate subtotal when creating
        static::creating(function ($item) {
            // Auto-populate cost_price from product if not set
            if (!$item->cost_price && $item->product) {
                $item->cost_price = $item->product->cost_price;
            }
            
            // Auto-populate selling_price from product if not set
            if (!$item->selling_price && $item->product) {
                $item->selling_price = $item->product->selling_price;
            }

            // Calculate subtotal after prices are set
            if (!$item->subtotal) {
                $item->subtotal = ($item->selling_price ?? 0) * $item->quantity;
            }
        });

        // Recalculate subtotal when updating
        static::updating(function ($item) {
            $item->subtotal = $item->selling_price * $item->quantity;
        });
    }
}
