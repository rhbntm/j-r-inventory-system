<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class StockMovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'stockMovements';

    protected static ?string $title = 'Stock Movement History';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('type')
                    ->options([
                        'in' => 'Stock In',
                        'out' => 'Stock Out',
                    ])
                    ->required()
                    ->reactive()
                    ->afterStateUpdated(function ($state, Forms\Set $set, $get, $livewire) {
                        // Update quantity validation based on type
                        if ($state === 'out' && $livewire->ownerRecord) {
                            $product = $livewire->ownerRecord;
                            if ($product && $get('quantity') > $product->stock) {
                                $set('quantity', $product->stock);
                            }
                        }
                    }),

                Forms\Components\TextInput::make('quantity')
                    ->label('Quantity')
                    ->numeric()
                    ->required()
                    ->minValue(1)
                    ->maxValue(function (Forms\Get $get, $livewire) {
                        $product = $livewire->ownerRecord;
                        $type = $get('type');
                        
                        if ($type === 'out' && $product) {
                            return $product->stock;
                        }
                        
                        return null;
                    })
                    ->helperText(function ($livewire) {
                        $product = $livewire->ownerRecord;
                        if ($product) {
                            return "Current stock: {$product->stock}";
                        }
                        return null;
                    })
                    ->reactive(),

                Forms\Components\Textarea::make('note')
                    ->label('Note (optional)')
                    ->rows(3)
                    ->placeholder('e.g., "Sold during live session", "Restock from supplier"'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('note')
            ->columns([
                Tables\Columns\TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->color(fn ($state) => $state === 'in' ? 'success' : 'danger')
                    ->icon(fn ($state) => $state === 'in' ? 'heroicon-o-arrow-up' : 'heroicon-o-arrow-down')
                    ->formatStateUsing(fn($state) => $state === 'in' ? 'Stock In' : 'Stock Out')
                    ->sortable(),

                Tables\Columns\TextColumn::make('quantity')
                    ->sortable()
                    ->weight('bold')
                    ->color(fn ($record) => $record->type === 'in' ? 'success' : 'danger'),

                Tables\Columns\TextColumn::make('note')
                    ->limit(50)
                    ->tooltip(fn ($record) => $record->note ? $record->note : null)
                    ->placeholder('—'),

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
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data, $livewire): array {
                        // The product_id is automatically set by the relation manager
                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No stock movements yet')
            ->emptyStateDescription('Create your first stock movement to track inventory changes.')
            ->emptyStateIcon('heroicon-o-arrow-path');
    }
}
