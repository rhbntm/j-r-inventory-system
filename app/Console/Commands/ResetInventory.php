<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetInventory extends Command
{
    protected $signature = 'inventory:reset';
    protected $description = 'Truncate products and stock movements, then re-seed from CSV';

    public function handle()
    {
        if (!$this->confirm('This will DELETE ALL products and stock movements. Are you sure?')) {
            return;
        }

        $this->info('Truncating tables...');
        Schema::disableForeignKeyConstraints();
        DB::table('stock_movements')->truncate();
        DB::table('products')->truncate();
        Schema::enableForeignKeyConstraints();

        $this->info('Re-seeding from CSV...');
        $this->call('db:seed', ['--class' => 'CsvProductImportSeeder']);

        $this->info('Inventory reset complete!');
    }
}
