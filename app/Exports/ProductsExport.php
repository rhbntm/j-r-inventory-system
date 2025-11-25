<?php

namespace App\Exports;

use App\Models\Product;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ProductsExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection()
    {
        return Product::with('stockMovements')->get();
    }

    public function headings(): array
    {
        return [
            'SKU',
            'Name',
            'Status',
            'Category',
            'Size',
            'Color',
            'Fabric Type',
            'Cost Price',
            'Selling Price',
            'Current Stock',
            'Total Stock In',
            'Total Stock Out',
            'Created At',
        ];
    }

    public function map($product): array
    {
        $totalIn = $product->stockMovements()->where('type', 'in')->sum('quantity');
        $totalOut = $product->stockMovements()->where('type', 'out')->sum('quantity');

        // Prefer an explicit DB `status` (product-level business state) when present.
        if (!empty($product->status)) {
            $map = [
                'available' => 'Available',
                'reserved' => 'Reserved',
                'to_be_shipped' => 'To Be Shipped',
                'discontinued' => 'Discontinued',
            ];

            $status = $map[$product->status] ?? ucfirst(str_replace('_', ' ', $product->status));
        } else {
            // Determine status using eager-loaded stockMovements when available.
            $movements = $product->relationLoaded('stockMovements') ? $product->stockMovements : $product->stockMovements()->get();

            $hasReserved = $movements->contains(function ($m) {
                return $m->type === 'out' && $m->note && stripos($m->note, 'reserved') !== false;
            });

            $hasToBeShipped = $movements->contains(function ($m) {
                return $m->type === 'out' && $m->note && (
                    stripos($m->note, 'ship') !== false || stripos($m->note, 'to be shipped') !== false || stripos($m->note, 'to ship') !== false
                );
            });

            if ($hasReserved) {
                $status = 'Reserved';
            } elseif ($hasToBeShipped) {
                $status = 'To Be Shipped';
            } else {
                // Fall back to available when no movement indicates reservation/shipping.
                $status = 'Available';
            }
        }

        return [
            $product->sku,
            $product->name,
            $status,
            $product->category ?? '-',
            $product->size ?? '-',
            $product->color ?? '-',
            $product->fabric_type ?? '-',
            number_format($product->cost_price, 2),
            number_format($product->selling_price, 2),
            $product->stock,
            $totalIn,
            $totalOut,
            $product->created_at->format('Y-m-d H:i:s'),
        ];
    }
}

