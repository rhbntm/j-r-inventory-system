<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id();
            
            // Product relationship
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            
            // Order information
            $table->string('order_id')->unique(); // Platform order ID (e.g., "251122EKFXXG38")
            $table->string('buyer_name');
            $table->string('platform')->default('shopee'); // shopee, lazada, etc.
            $table->enum('status', ['pending', 'shipping', 'delivered', 'cancelled', 'refunded'])->default('pending');
            
            // Quantities and pricing
            $table->integer('quantity')->unsigned();
            $table->decimal('cost_price', 10, 2); // Cost price per unit (from product)
            $table->decimal('selling_price', 10, 2); // Selling price per unit
            $table->decimal('platform_deduction', 10, 2)->default(0); // Platform fees/commission
            $table->decimal('actual_income', 10, 2); // Calculated: (selling_price * quantity) - platform_deduction
            
            // Additional information
            $table->text('notes')->nullable(); // For cancellation reasons, etc.
            $table->date('order_date');
            $table->date('delivered_date')->nullable();
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index('product_id');
            $table->index('order_id');
            $table->index('status');
            $table->index('order_date');
            $table->index('platform');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_orders');
    }
};
