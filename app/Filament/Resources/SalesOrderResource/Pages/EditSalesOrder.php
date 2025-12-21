<?php

namespace App\Filament\Resources\SalesOrderResource\Pages;

use App\Filament\Resources\SalesOrderResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSalesOrder extends EditRecord
{
    protected static string $resource = SalesOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Recalculate total_amount from items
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

    protected function afterSave(): void
    {
        // Ensure totals are correct after items are saved
        $this->record->recalculateTotals();
    }
}
