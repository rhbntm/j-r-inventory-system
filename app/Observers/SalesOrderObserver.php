<?php

namespace App\Observers;

use App\Models\SalesOrder;

class SalesOrderObserver
{
    /**
     * Handle the SalesOrder "created" event.
     * Note: We don't deduct stock on creation, only when delivered.
     */
    public function created(SalesOrder $salesOrder): void
    {
        // Stock is deducted only when status changes to 'delivered'
        // This is handled in the updated() method
    }

    /**
     * Handle the SalesOrder "updated" event.
     * This handles stock deduction/restoration based on status changes.
     */
    public function updated(SalesOrder $salesOrder): void
    {
        // Check if status has changed
        if ($salesOrder->isDirty('status')) {
            $oldStatus = $salesOrder->getOriginal('status');
            $newStatus = $salesOrder->status;
            
            // Handle status change to 'delivered' - deduct stock
            if ($newStatus === SalesOrder::STATUS_DELIVERED && $oldStatus !== SalesOrder::STATUS_DELIVERED) {
                $this->deductStock($salesOrder);
            }
            
            // Handle status change to 'cancelled' or 'refunded' - restore stock
            if (in_array($newStatus, [SalesOrder::STATUS_CANCELLED, SalesOrder::STATUS_REFUNDED])) {
                // Only restore if previously delivered
                if ($oldStatus === SalesOrder::STATUS_DELIVERED) {
                    $this->restoreStock($salesOrder);
                }
            }
            
            // Handle status change FROM 'cancelled' or 'refunded' back to active status
            if (in_array($oldStatus, [SalesOrder::STATUS_CANCELLED, SalesOrder::STATUS_REFUNDED]) 
                && $newStatus === SalesOrder::STATUS_DELIVERED) {
                // Deduct stock again
                $this->deductStock($salesOrder);
            }
        }
    }

    /**
     * Handle the SalesOrder "deleted" event.
     * Restore stock if the order was delivered.
     */
    public function deleted(SalesOrder $salesOrder): void
    {
        // If deleting a delivered order, restore the stock
        if ($salesOrder->status === SalesOrder::STATUS_DELIVERED) {
            $this->restoreStock($salesOrder);
        }
    }

    /**
     * Handle the SalesOrder "restored" event.
     */
    public function restored(SalesOrder $salesOrder): void
    {
        // If restoring a delivered order, deduct stock again
        if ($salesOrder->status === SalesOrder::STATUS_DELIVERED) {
            $this->deductStock($salesOrder);
        }
    }

    /**
     * Handle the SalesOrder "force deleted" event.
     */
    public function forceDeleted(SalesOrder $salesOrder): void
    {
        // Similar to deleted
        if ($salesOrder->status === SalesOrder::STATUS_DELIVERED) {
            $this->restoreStock($salesOrder);
        }
    }
    
    /**
     * Deduct stock from product and create stock movement log
     */
    private function deductStock(SalesOrder $salesOrder): void
    {
        $product = $salesOrder->product;
        
        if (!$product) {
            return;
        }
        
        // Deduct from product stock
        $product->decrement('stock', $salesOrder->quantity);
        
        // Create stock movement log
        \App\Models\StockMovement::create([
            'product_id' => $salesOrder->product_id,
            'type' => 'out',
            'quantity' => $salesOrder->quantity,
            'note' => "Sales Order #{$salesOrder->order_id} - Delivered to {$salesOrder->buyer_name}",
        ]);
    }
    
    /**
     * Restore stock to product and create stock movement log
     */
    private function restoreStock(SalesOrder $salesOrder): void
    {
        $product = $salesOrder->product;
        
        if (!$product) {
            return;
        }
        
        // Restore to product stock
        $product->increment('stock', $salesOrder->quantity);
        
        // Create stock movement log
        \App\Models\StockMovement::create([
            'product_id' => $salesOrder->product_id,
            'type' => 'in',
            'quantity' => $salesOrder->quantity,
            'note' => "Sales Order #{$salesOrder->order_id} - {$salesOrder->status} (stock restored)",
        ]);
    }
}
