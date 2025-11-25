<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            $table->integer('reserved_quantity')->default(0)->after('stock');
        });

        // Backfill (safe) - ensure non-negative
        DB::statement("UPDATE products SET reserved_quantity = 0 WHERE reserved_quantity IS NULL");
    }

    public function down(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('reserved_quantity');
        });
    }
};
