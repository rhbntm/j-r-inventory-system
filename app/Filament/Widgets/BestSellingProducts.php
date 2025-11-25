<?php

namespace App\Filament\Widgets;

use App\Models\StockMovement;
use App\Models\Product;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;

class BestSellingProducts extends BaseWidget
{
    protected static ?int $sort = 4;
    
    protected int | string | array $columnSpan = 'full';

    public ?string $timeRange = '30'; // Default to 30 days

    protected function getTableQuery(): Builder
    {
        $days = (int) $this->timeRange;
        
        return StockMovement::query()
            ->select('product_id')
            ->selectRaw('SUM(quantity) as total_sold')
            ->selectRaw('COUNT(*) as transaction_count')
            ->where('type', 'out')
            ->where('created_at', '>=', now()->subDays($days))
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->limit(10)
            ->with('product');
    }

    public function getTableRecordKey($record): string
    {
        return (string) $record->product_id;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->heading('🏆 Best Selling Products')
            ->description('Top 10 products by units sold in the selected period')
            ->columns([
                TextColumn::make('rank')
                    ->label('#')
                    ->state(function ($rowLoop) {
                        return $rowLoop->iteration;
                    })
                    ->badge()
                    ->color(fn ($state): string => match ($state) {
                        1 => 'warning',
                        2 => 'gray',
                        3 => 'orange',
                        default => 'primary',
                    })
                    ->icon(fn ($state): string => match ($state) {
                        1 => 'heroicon-m-trophy',
                        2 => 'heroicon-m-star',
                        3 => 'heroicon-m-star',
                        default => '',
                    }),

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

                TextColumn::make('product.category')
                    ->label('Category')
                    ->badge()
                    ->color('info'),

                TextColumn::make('total_sold')
                    ->label('Units Sold')
                    ->badge()
                    ->color('success')
                    ->sortable(),

                TextColumn::make('transaction_count')
                    ->label('Transactions')
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                TextColumn::make('revenue')
                    ->label('Revenue')
                    ->state(fn (StockMovement $record): float => 
                        $record->product 
                            ? $record->total_sold * $record->product->selling_price 
                            : 0
                    )
                    ->money('PHP')
                    ->sortable(),

                TextColumn::make('product.stock')
                    ->label('Stock Left')
                    ->badge()
                    ->color(fn ($state): string => match (true) {
                        $state <= 0 => 'danger',
                        $state <= 5 => 'warning',
                        default => 'success',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('time_range')
                    ->label('Time Period')
                    ->options([
                        '7' => 'Last 7 Days',
                        '30' => 'Last 30 Days',
                        '60' => 'Last 60 Days',
                        '90' => 'Last 90 Days',
                    ])
                    ->default('30')
                    ->query(function (Builder $query, array $data) {
                        if (isset($data['value'])) {
                            $this->timeRange = $data['value'];
                            return $this->getTableQuery();
                        }
                        return $query;
                    }),
            ])
            ->emptyStateHeading('No Sales Data Yet')
            ->emptyStateDescription('Sales data will appear here once you start recording stock-out movements.')
            ->emptyStateIcon('heroicon-o-chart-bar')
            ->striped();
    }
}
