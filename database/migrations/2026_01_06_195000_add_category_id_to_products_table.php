<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add category_id to products table
        if (!Schema::hasColumn('products', 'category_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            });
        }

        // 2. Migrate existing data
        $existingCategories = DB::table('products')
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category');

        foreach ($existingCategories as $categoryName) {
            // Some names might have prefixes like "A-Croptop", we keep as is or clean up?
            // User requested "remove all category and give user to be able to create new"
            // We migrate existing to not lose data.
            
            $slug = Str::slug($categoryName);
            
            // Check if category already exists (in case of slug collisions or previous runs)
            $categoryId = DB::table('categories')->where('slug', $slug)->value('id');
            
            if (!$categoryId) {
                $categoryId = DB::table('categories')->insertGetId([
                    'name' => $categoryName,
                    'slug' => $slug,
                    'color' => $this->getRandomColor(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Link products
            DB::table('products')
                ->where('category', $categoryName)
                ->update(['category_id' => $categoryId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropColumn('category_id');
        });
    }

    private function getRandomColor(): string
    {
        $colors = ['primary', 'success', 'warning', 'danger', 'info', 'gray'];
        return $colors[array_rand($colors)];
    }
};
