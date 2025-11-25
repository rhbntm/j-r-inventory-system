<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class InventoryValuationWidget extends BaseWidget
{
    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Product::query()
            )
            ->headerActions([
                Tables\Actions\Action::make('print')
                    ->label('Print Report')
                    ->icon('heroicon-o-printer')
                    ->url(route('reports.print.valuation'))
                    ->openUrlInNewTab(),
            ])
            ->heading('Inventory Valuation Report')
            ->description('Current stock value based on cost and selling price')
            ->columns([
                Tables\Columns\TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('name')
                    ->label('Product Name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('stock')
                    ->label('Stock')
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('cost_price')
                    ->label('Cost Price')
                    ->money('PHP')
                    ->sortable(),

                Tables\Columns\TextColumn::make('selling_price')
                    ->label('Selling Price')
                    ->money('PHP')
                    ->sortable(),

                Tables\Columns\TextColumn::make('total_cost')
                    ->label('Total Cost Value')
                    ->money('PHP')
                    ->state(function (Product $record): float {
                        return $record->stock * $record->cost_price;
                    })
                    ->summarize(
                        Tables\Columns\Summarizers\Summarizer::make()
                            ->label('Total')
                            ->money('PHP')
                            ->using(fn ($query) => $query->get()->sum(fn ($record) => $record->stock * $record->cost_price))
                    ),

                Tables\Columns\TextColumn::make('total_value')
                    ->label('Total Sales Value')
                    ->money('PHP')
                    ->state(function (Product $record): float {
                        return $record->stock * $record->selling_price;
                    })
                    ->summarize(
                        Tables\Columns\Summarizers\Summarizer::make()
                            ->label('Total')
                            ->money('PHP')
                            ->using(fn ($query) => $query->get()->sum(fn ($record) => $record->stock * $record->selling_price))
                    ),
                
                Tables\Columns\TextColumn::make('potential_profit')
                    ->label('Potential Profit')
                    ->money('PHP')
                    ->state(function (Product $record): float {
                        return $record->stock * ($record->selling_price - $record->cost_price);
                    })
                    ->summarize(
                        Tables\Columns\Summarizers\Summarizer::make()
                            ->label('Total')
                            ->money('PHP')
                            ->using(fn ($query) => $query->get()->sum(fn ($record) => $record->stock * ($record->selling_price - $record->cost_price)))
                    )
                    ->color('success'),
            ])
            ->defaultSort('stock', 'desc')
            ->striped();
    }
}
