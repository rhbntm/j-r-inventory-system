<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('products')) {
            return;
        }

        if (Schema::hasColumn('products', 'status')) {
            // Backfill NULL statuses using stock thresholds
            DB::statement("UPDATE products SET status = CASE
                WHEN stock <= 0 THEN 'out_of_stock'
                WHEN stock <= 5 THEN 'low_stock'
                ELSE 'in_stock' END
                WHERE status IS NULL OR status = ''");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Nothing to rollback for a backfill
    }
};
