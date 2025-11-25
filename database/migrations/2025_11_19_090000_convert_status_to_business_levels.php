<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // This migration is now a no-op since the initial migration creates the correct enum values
        // Keeping it for historical compatibility
        if (!Schema::hasTable('products') || !Schema::hasColumn('products', 'status')) {
            return;
        }
        
        // Ensure all products have a valid status
        DB::statement("UPDATE products SET status = 'available' WHERE status IS NULL OR status = ''");
    }

    public function down(): void
    {
        // No-op for rollback compatibility
    }
};
