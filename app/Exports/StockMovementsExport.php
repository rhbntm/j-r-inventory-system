<?php

namespace App\Exports;

use App\Models\StockMovement;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StockMovementsExport implements FromCollection, WithHeadings
{
    public function collection()
    {
        return StockMovement::latest()->take(100)->get([
            'id',
            'product_id',
            'type',
            'quantity',
            'note',
            'created_at',
        ])->map(function ($movement) {
            return [
                $movement->id,
                $movement->product->name ?? '-',
                ucfirst($movement->type),
                $movement->quantity,
                $movement->note,
                $movement->created_at->format('Y-m-d H:i:s'),
            ];
        });
    }

    public function headings(): array
    {
        return [
            'ID',
            'Product',
            'Type',
            'Quantity',
            'Note',
            'Date',
        ];
    }
}
