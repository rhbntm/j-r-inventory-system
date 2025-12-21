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
        // For SQLite (testing), we need to recreate the table
        if (DB::getDriverName() === 'sqlite') {
            // SQLite doesn't support modifying enum columns directly
            // We'll skip this for testing since the enum values are handled in application logic
            return;
        }
        
        // For MySQL, modify the enum to add 'unavailable' status
        DB::statement("ALTER TABLE products MODIFY COLUMN status ENUM('available', 'reserved', 'to_be_shipped', 'unavailable', 'discontinued') NOT NULL DEFAULT 'available'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // For SQLite (testing), skip this
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        
        // Remove 'unavailable' from enum
        DB::statement("ALTER TABLE products MODIFY COLUMN status ENUM('available', 'reserved', 'to_be_shipped', 'discontinued') NOT NULL DEFAULT 'available'");
    }
};
