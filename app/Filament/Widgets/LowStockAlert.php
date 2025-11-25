<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;

class LowStockAlert extends BaseWidget
{
    protected static ?int $sort = 2;
    
    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Product::query()
                    ->where('stock', '<=', 5)
                    ->orderBy('stock', 'asc')
            )
            ->heading('⚠️ Low Stock Alert - Immediate Action Required')
            ->description('Products with 5 or fewer items in stock')
            ->columns([
                TextColumn::make('sku')
                    ->label('SKU')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Product Name')
                    ->searchable()
                    ->description(fn (Product $record): string => 
                        "{$record->size}, {$record->color}" . 
                        ($record->fabric_type ? ", {$record->fabric_type}" : '')
                    ),

                TextColumn::make('category')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                TextColumn::make('stock')
                    ->label('Current Stock')
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state <= 0 => 'danger',
                        $state <= 3 => 'warning',
                        default => 'success',
                    })
                    ->icon(fn (int $state): string => match (true) {
                        $state <= 0 => 'heroicon-m-x-circle',
                        $state <= 3 => 'heroicon-m-exclamation-triangle',
                        default => 'heroicon-m-check-circle',
                    })
                    ->sortable(),

                TextColumn::make('selling_price')
                    ->label('Selling Price')
                    ->money('PHP')
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('stock_in')
                    ->label('Quick Restock')
                    ->icon('heroicon-o-arrow-up')
                    ->color('success')
                    ->form([
                        \Filament\Forms\Components\TextInput::make('quantity')
                            ->label('Quantity to Add')
                            ->numeric()
                            ->minValue(1)
                            ->required()
                            ->default(10),
                        \Filament\Forms\Components\Textarea::make('note')
                            ->label('Note (optional)')
                            ->placeholder('e.g., Restock from supplier'),
                    ])
                    ->action(function (Product $record, array $data): void {
                        \App\Models\StockMovement::create([
                            'product_id' => $record->id,
                            'type' => 'in',
                            'quantity' => $data['quantity'],
                            'note' => $data['note'] ?? 'Quick restock from dashboard',
                        ]);

                        \Filament\Notifications\Notification::make()
                            ->success()
                            ->title('Stock Added')
                            ->body("{$data['quantity']} units added to {$record->sku}")
                            ->send();
                    }),
            ])
            ->emptyStateHeading('🎉 All Products Well Stocked!')
            ->emptyStateDescription('No products with low stock levels.')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->striped()
            ->paginated([5, 10, 25]);
    }
}
