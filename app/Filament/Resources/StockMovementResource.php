<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockMovementResource\Pages;
use App\Models\StockMovement;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StockMovementResource extends Resource
{
    protected static ?string $model = StockMovement::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-path';
    protected static ?string $navigationLabel = 'Stock Movements';
    protected static ?int $navigationSort = 2;
    

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('product_id')
                    ->relationship('product', 'name')
                    ->label('Product')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->sku} - {$record->name} ({$record->size}, {$record->color}) - Stock: {$record->stock}")
                    ->helperText('Search by SKU, name, size, or color. Current stock is shown in the dropdown.')
                    ->reactive()
                    ->afterStateUpdated(function ($state, Forms\Set $set) {
                        if ($state) {
                            $product = \App\Models\Product::find($state);
                            if ($product) {
                                // Optionally set a default note showing current stock
                            }
                        }
                    }),

                Forms\Components\Select::make('type')
                    ->options([
                        'in' => 'Stock In',
                        'out' => 'Stock Out',
                    ])
                    ->required()
                    ->reactive()
                    ->afterStateUpdated(function ($state, Forms\Set $set, $get) {
                        // Update quantity validation based on type
                        if ($state === 'out' && $get('product_id')) {
                            $product = \App\Models\Product::find($get('product_id'));
                            if ($product && $get('quantity') > $product->stock) {
                                $set('quantity', $product->stock);
                            }
                        }
                    }),

                Forms\Components\TextInput::make('quantity')
                    ->numeric()
                    ->required()
                    ->minValue(1)
                    ->maxValue(function (Forms\Get $get) {
                        $productId = $get('product_id');
                        $type = $get('type');
                        
                        if ($type === 'out' && $productId) {
                            $product = \App\Models\Product::find($productId);
                            return $product ? $product->stock : null;
                        }
                        
                        return null;
                    })
                    ->helperText(function (Forms\Get $get) {
                        $productId = $get('product_id');
                        $type = $get('type');
                        
                        if ($productId) {
                            $product = \App\Models\Product::find($productId);
                            if ($product) {
                                if ($type === 'out') {
                                    return "Current stock: {$product->stock}. Maximum quantity you can remove: {$product->stock}";
                                }
                                return "Current stock: {$product->stock}";
                            }
                        }
                        
                        return 'Enter the quantity for this stock movement.';
                    }),

                Forms\Components\Textarea::make('note')
                    ->label('Note (optional)')
                    ->rows(3)
                    ->placeholder('e.g., "Sold during live session", "Restock from supplier", "Damaged item"'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('product.sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                    
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Product')
                    ->sortable()
                    ->searchable()
                    ->description(fn ($record) => $record->product ? "{$record->product->size}, {$record->product->color}" : null),

                Tables\Columns\TextColumn::make('type')
                    ->label('Type')
                    ->sortable()
                    ->badge()
                    ->color(fn ($state) => $state === 'in' ? 'success' : 'danger')
                    ->icon(fn ($state) => $state === 'in' ? 'heroicon-o-arrow-up' : 'heroicon-o-arrow-down')
                    ->formatStateUsing(fn($state) => $state === 'in' ? 'Stock In' : 'Stock Out'),

                Tables\Columns\TextColumn::make('quantity')
                    ->sortable()
                    ->weight('bold')
                    ->color(fn ($record) => $record->type === 'in' ? 'success' : 'danger'),

                Tables\Columns\TextColumn::make('product.stock')
                    ->label('Current Stock')
                    ->sortable()
                    ->color(fn ($record) => match (true) {
                        !$record->product => 'gray',
                        $record->product->stock <= 0 => 'danger',
                        $record->product->stock <= 5 => 'warning',
                        default => 'success',
                    })
                    ->icon(fn ($record) => match (true) {
                        !$record->product => null,
                        $record->product->stock <= 0 => 'heroicon-o-x-circle',
                        $record->product->stock <= 5 => 'heroicon-o-exclamation-triangle',
                        default => 'heroicon-o-check-circle',
                    }),

                Tables\Columns\TextColumn::make('note')
                    ->limit(50)
                    ->tooltip(fn ($record) => $record->note ? $record->note : null)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Date & Time')
                    ->dateTime('M d, Y h:i A')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'in' => 'Stock In',
                        'out' => 'Stock Out',
                    ]),
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('created_from')
                            ->label('From'),
                        Forms\Components\DatePicker::make('created_until')
                            ->label('Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                ])
                    ->label('Actions')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->size('sm')
                    ->color('gray')
                    ->button(),
            ])
            ->defaultSort('created_at', 'desc');
    }


    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStockMovements::route('/'),
            'create' => Pages\CreateStockMovement::route('/create'),
            'edit' => Pages\EditStockMovement::route('/{record}/edit'),
        ];
    }
}
