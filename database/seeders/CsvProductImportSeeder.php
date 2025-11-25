<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\File;
use Carbon\Carbon;

class CsvProductImportSeeder extends Seeder
{
    private const SKU_CATEGORY_MAP = [
        'A' => 'Croptop',
        'B' => 'Blouse',
        'C' => 'Skirt',
        'D' => 'Long-sleeve',
        'E' => 'Short',
        'F' => 'Terno',
        'G' => 'Sweater',
        'H' => 'Swimwear',
        'I' => 'Sando', 
        'J' => 'Dress',
        'K' => 'T-shirt',
        'L' => 'Pants',
    ];

    public function run(): void
    {
        $csvPath = base_path('ai.context/products-2025-11-20-112811.csv');

        if (!File::exists($csvPath)) {
            $this->command->error("CSV file not found at: $csvPath");
            return;
        }

        $data = array_map('str_getcsv', file($csvPath));
        $header = array_shift($data); // Remove header row

        // Map header names to indices
        $headerMap = array_flip($header);

        $count = 0;

        foreach ($data as $row) {
            // Skip empty rows
            if (empty($row) || empty($row[0])) {
                continue;
            }

            // Extract data using header map
            $sku = $row[$headerMap['SKU']] ?? null;
            $name = $row[$headerMap['Name']] ?? 'Unknown Product';
            $statusRaw = $row[$headerMap['Status']] ?? 'Available';
            $categoryRaw = $row[$headerMap['Category']] ?? null;
            $size = $row[$headerMap['Size']] ?? null;
            $color = $row[$headerMap['Color']] ?? null;
            $fabric = $row[$headerMap['Fabric Type']] ?? null;
            $costPrice = $this->parsePrice($row[$headerMap['Cost Price']] ?? 0);
            $sellingPrice = $this->parsePrice($row[$headerMap['Selling Price']] ?? 0);
            $currentStock = $row[$headerMap['Current Stock']] ?? null;
            $createdAt = $row[$headerMap['Created At']] ?? now();

            // Normalize Data
            $status = strtolower($statusRaw) === 'reserved' ? 'reserved' : 'available';
            
            // Normalize Category
            $category = $categoryRaw;
            if (isset(self::SKU_CATEGORY_MAP[$categoryRaw])) {
                $category = self::SKU_CATEGORY_MAP[$categoryRaw];
            } elseif (strlen($categoryRaw) == 1 && isset(self::SKU_CATEGORY_MAP[$categoryRaw])) {
                 $category = self::SKU_CATEGORY_MAP[$categoryRaw];
            }

            // Handle Stock
            // If current stock is empty, treat as 0
            $stock = is_numeric($currentStock) ? (int)$currentStock : 0;

            // Create Product
            $product = Product::create([
                'sku' => $sku,
                'name' => $name,
                'status' => $status,
                'category' => $category,
                'size' => $size,
                'color' => $color,
                'fabric_type' => $fabric,
                'cost_price' => $costPrice,
                'selling_price' => $sellingPrice,
                'stock' => 0, // Initialize at 0, let StockMovement increment it
                'created_at' => Carbon::parse($createdAt),
                'updated_at' => Carbon::parse($createdAt),
            ]);

            // Create Initial Stock Movement if stock > 0
            if ($stock > 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => 'in',
                    'quantity' => $stock,
                    'note' => 'Initial import from CSV',
                    'created_at' => Carbon::parse($createdAt),
                ]);
            }

            $count++;
        }

        $this->command->info("Successfully imported $count products from CSV.");
    }

    private function parsePrice($price)
    {
        return (float) preg_replace('/[^0-9.]/', '', $price);
    }
}
