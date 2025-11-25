<?php

namespace App\Filament\Widgets;

use App\Models\StockMovement;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Tables\Columns\TextColumn;

class RecentStockMovements extends BaseWidget
{
    protected static ?int $sort = 3;
    
    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                StockMovement::query()
                    ->with('product')
                    ->latest()
                    ->limit(10)
            )
            ->heading('📊 Recent Stock Movements')
            ->description('Last 10 stock changes across all products')
            ->columns([
                TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'in' ? 'success' : 'danger')
                    ->icon(fn (string $state): string => $state === 'in' ? 'heroicon-o-arrow-up' : 'heroicon-o-arrow-down')
                    ->formatStateUsing(fn (string $state): string => $state === 'in' ? 'Stock In' : 'Stock Out'),

                TextColumn::make('product.sku')
                    ->label('SKU')
                    ->weight('bold')
                    ->searchable(),

                TextColumn::make('product.name')
                    ->label('Product')
                    ->searchable()
                    ->description(fn (StockMovement $record): string => 
                        $record->product 
                            ? "{$record->product->size}, {$record->product->color}" 
                            : ''
                    ),

                TextColumn::make('quantity')
                    ->label('Quantity')
                    ->badge()
                    ->color(fn (StockMovement $record): string => 
                        $record->type === 'in' ? 'success' : 'danger'
                    )
                    ->formatStateUsing(fn (int $state, StockMovement $record): string => 
                        ($record->type === 'in' ? '+' : '-') . $state
                    ),

                TextColumn::make('product.stock')
                    ->label('Current Stock')
                    ->badge()
                    ->color(fn ($state): string => match (true) {
                        $state <= 0 => 'danger',
                        $state <= 5 => 'warning',
                        default => 'success',
                    }),

                TextColumn::make('note')
                    ->label('Note')
                    ->limit(30)
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();
                        return strlen($state) > 30 ? $state : null;
                    })
                    ->placeholder('No note'),

                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('M j, g:i A')
                    ->sortable()
                    ->description(fn (StockMovement $record): string => 
                        $record->created_at->diffForHumans()
                    ),
            ])
            ->emptyStateHeading('No Stock Movements Yet')
            ->emptyStateDescription('Stock movements will appear here once you start tracking inventory changes.')
            ->emptyStateIcon('heroicon-o-arrow-path')
            ->striped();
    }
}
