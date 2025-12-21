<?php

namespace App\Filament\Resources\SalesOrderResource\Pages;

use App\Filament\Resources\SalesOrderResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateSalesOrder extends CreateRecord
{
    protected static string $resource = SalesOrderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Calculate total_amount from items
        $totalAmount = 0;
        if (isset($data['items']) && is_array($data['items'])) {
            foreach ($data['items'] as $item) {
                $totalAmount += ($item['selling_price'] ?? 0) * ($item['quantity'] ?? 0);
            }
        }
        
        $data['total_amount'] = $totalAmount;
        $data['actual_income'] = $totalAmount - ($data['platform_deduction'] ?? 0);
        
        return $data;
    }

    protected function afterCreate(): void
    {
        // Ensure totals are correct after items are saved
        $this->record->recalculateTotals();
    }
}
