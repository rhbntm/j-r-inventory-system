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
        Schema::create('sales_order_items', function (Blueprint $table) {
            $table->id();
            
            // Foreign keys
            $table->foreignId('sales_order_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->constrained()->onDelete('restrict');
            
            // Item details (snapshot at time of order)
            $table->integer('quantity')->unsigned();
            $table->decimal('cost_price', 10, 2); // Cost price per unit at time of order
            $table->decimal('selling_price', 10, 2); // Selling price per unit at time of order
            $table->decimal('subtotal', 10, 2); // Calculated: selling_price * quantity
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index('sales_order_id');
            $table->index('product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_order_items');
    }
};
