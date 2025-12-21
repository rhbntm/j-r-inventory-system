<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This migration:
     * 1. Migrates existing sales_orders data to sales_order_items
     * 2. Adds total_amount column to sales_orders
     * 3. Removes product-specific columns from sales_orders
     */
    public function up(): void
    {
        // Step 1: Add total_amount column first (before removing other columns)
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->decimal('total_amount', 10, 2)->after('platform_deduction')->default(0);
        });
        
        // Step 2: Migrate existing data to sales_order_items
        // For each existing sales order, create a corresponding line item
        $salesOrders = DB::table('sales_orders')->get();
        
        foreach ($salesOrders as $order) {
            // Create line item from existing order data
            DB::table('sales_order_items')->insert([
                'sales_order_id' => $order->id,
                'product_id' => $order->product_id,
                'quantity' => $order->quantity,
                'cost_price' => $order->cost_price,
                'selling_price' => $order->selling_price,
                'subtotal' => $order->selling_price * $order->quantity,
                'created_at' => $order->created_at,
                'updated_at' => $order->updated_at,
            ]);
            
            // Update total_amount for this order
            $totalAmount = $order->selling_price * $order->quantity;
            DB::table('sales_orders')
                ->where('id', $order->id)
                ->update(['total_amount' => $totalAmount]);
        }
        
        // Step 3: Remove old columns from sales_orders table
        Schema::table('sales_orders', function (Blueprint $table) {
            // Drop foreign key first (required for MySQL)
            $table->dropForeign(['product_id']);
            // Then drop index
            $table->dropIndex(['product_id']);
            // Finally drop columns
            $table->dropColumn([
                'product_id',
                'quantity',
                'cost_price',
                'selling_price',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     * 
     * WARNING: This rollback will attempt to restore data but may fail
     * if orders now have multiple line items (which can't be represented
     * in the old single-product structure).
     */
    public function down(): void
    {
        // Step 1: Re-add the removed columns
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->foreignId('product_id')->after('id')->nullable()->constrained()->onDelete('cascade');
            $table->integer('quantity')->unsigned()->after('status')->nullable();
            $table->decimal('cost_price', 10, 2)->after('quantity')->nullable();
            $table->decimal('selling_price', 10, 2)->after('cost_price')->nullable();
        });
        
        // Step 2: Attempt to restore data from line items
        // NOTE: This only works if each order has exactly ONE line item
        $salesOrders = DB::table('sales_orders')->get();
        
        foreach ($salesOrders as $order) {
            // Get the first line item for this order
            $lineItem = DB::table('sales_order_items')
                ->where('sales_order_id', $order->id)
                ->first();
            
            if ($lineItem) {
                DB::table('sales_orders')
                    ->where('id', $order->id)
                    ->update([
                        'product_id' => $lineItem->product_id,
                        'quantity' => $lineItem->quantity,
                        'cost_price' => $lineItem->cost_price,
                        'selling_price' => $lineItem->selling_price,
                    ]);
            }
        }
        
        // Step 3: Remove total_amount column
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropColumn('total_amount');
        });
        
        // Step 4: Make columns non-nullable again
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable(false)->change();
            $table->integer('quantity')->unsigned()->nullable(false)->change();
            $table->decimal('cost_price', 10, 2)->nullable(false)->change();
            $table->decimal('selling_price', 10, 2)->nullable(false)->change();
        });
    }
};
