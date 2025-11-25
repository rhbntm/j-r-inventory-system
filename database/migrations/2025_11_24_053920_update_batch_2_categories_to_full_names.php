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
        // Mapping of single letters to full category names
        $categoryMap = [
            'A' => 'A-Croptop',
            'B' => 'B-Blouse',
            'C' => 'C-Skirt',
            'D' => 'D-Long-sleeve',
            'E' => 'E-Short',
            'F' => 'F-Terno',
            'G' => 'G-Sweater',
            'H' => 'H-Swimwear',
            'I' => 'I-Sando',
            'J' => 'J-Dress',
            'K' => 'K-T-shirt',
            'L' => 'L-Pants',
        ];

        // Update each single-letter category to its full name
        foreach ($categoryMap as $letter => $fullName) {
            DB::table('products')
                ->where('category', $letter)
                ->update(['category' => $fullName]);
        }
        
        // Also fix any variations found in the CSV
        // Fix "Long sleeve" to "D-Long-sleeve"
        DB::table('products')
            ->where('category', 'Long sleeve')
            ->update(['category' => 'D-Long-sleeve']);
            
        // Fix "DRESS" (all caps) to "J-Dress"
        DB::table('products')
            ->where('category', 'DRESS')
            ->update(['category' => 'J-Dress']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverse: convert full names back to single letters
        $categoryMap = [
            'A-Croptop' => 'A',
            'B-Blouse' => 'B',
            'C-Skirt' => 'C',
            'D-Long-sleeve' => 'D',
            'E-Short' => 'E',
            'F-Terno' => 'F',
            'G-Sweater' => 'G',
            'H-Swimwear' => 'H',
            'I-Sando' => 'I',
            'J-Dress' => 'J',
            'K-T-shirt' => 'K',
            'L-Pants' => 'L',
        ];

        foreach ($categoryMap as $fullName => $letter) {
            DB::table('products')
                ->where('category', $fullName)
                ->where('batch', 2)
                ->update(['category' => $letter]);
        }
    }
};
