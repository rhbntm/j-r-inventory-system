<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SalesOrderResource\Pages;
use App\Filament\Resources\SalesOrderResource\RelationManagers;
use App\Models\SalesOrder;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Support\Colors\Color;

class SalesOrderResource extends Resource
{
    protected static ?string $model = SalesOrder::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';
    
    protected static ?string $navigationGroup = 'Sales';
    
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Order Information')
                    ->schema([
                        Forms\Components\Select::make('product_id')
                            ->label('Product')
                            ->relationship('product', 'name')
                            ->searchable(['sku', 'name'])
                            ->preload()
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state) {
                                    $product = Product::find($state);
                                    if ($product) {
                                        $set('cost_price', $product->cost_price);
                                        $set('selling_price', $product->selling_price);
                                    }
                                }
                            })
                            ->getOptionLabelFromRecordUsing(fn (Product $record) => "{$record->sku} - {$record->name}")
                            ->columnSpan(2),
                        
                        Forms\Components\TextInput::make('order_id')
                            ->label('Order ID')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->placeholder('e.g., 251122EKFXXG38'),
                        
                        Forms\Components\TextInput::make('buyer_name')
                            ->label('Buyer Name')
                            ->required()
                            ->maxLength(255),
                    ])
                    ->columns(2),
                
                Forms\Components\Section::make('Platform & Status')
                    ->schema([
                        Forms\Components\Select::make('platform')
                            ->options([
                                'shopee' => 'Shopee',
                                'lazada' => 'Lazada',
                                'tiktok' => 'TikTok Shop',
                                'facebook' => 'Facebook Marketplace',
                                'instagram' => 'Instagram',
                                'other' => 'Other',
                            ])
                            ->default('shopee')
                            ->required(),
                        
                        Forms\Components\Select::make('status')
                            ->options([
                                SalesOrder::STATUS_PENDING => 'Pending',
                                SalesOrder::STATUS_SHIPPING => 'Shipping',
                                SalesOrder::STATUS_DELIVERED => 'Delivered',
                                SalesOrder::STATUS_CANCELLED => 'Cancelled',
                                SalesOrder::STATUS_REFUNDED => 'Refunded',
                            ])
                            ->default(SalesOrder::STATUS_PENDING)
                            ->required()
                            ->reactive(),
                    ])
                    ->columns(2),
                
                Forms\Components\Section::make('Pricing & Quantity')
                    ->schema([
                        Forms\Components\TextInput::make('quantity')
                            ->label('Quantity')
                            ->required()
                            ->numeric()
                            ->minValue(1)
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                $sellingPrice = $get('selling_price') ?? 0;
                                $platformDeduction = $get('platform_deduction') ?? 0;
                                $actualIncome = ($sellingPrice * $state) - $platformDeduction;
                                $set('actual_income', number_format($actualIncome, 2, '.', ''));
                            }),
                        
                        Forms\Components\TextInput::make('cost_price')
                            ->label('Cost Price (per unit)')
                            ->required()
                            ->numeric()
                            ->prefix('₱')
                            ->minValue(0),
                        
                        Forms\Components\TextInput::make('selling_price')
                            ->label('Selling Price (per unit)')
                            ->required()
                            ->numeric()
                            ->prefix('₱')
                            ->minValue(0)
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                $quantity = $get('quantity') ?? 1;
                                $platformDeduction = $get('platform_deduction') ?? 0;
                                $actualIncome = ($state * $quantity) - $platformDeduction;
                                $set('actual_income', number_format($actualIncome, 2, '.', ''));
                            }),
                        
                        Forms\Components\TextInput::make('platform_deduction')
                            ->label('Platform Deduction/Fees')
                            ->numeric()
                            ->prefix('₱')
                            ->default(0)
                            ->minValue(0)
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                $sellingPrice = $get('selling_price') ?? 0;
                                $quantity = $get('quantity') ?? 1;
                                $actualIncome = ($sellingPrice * $quantity) - $state;
                                $set('actual_income', number_format($actualIncome, 2, '.', ''));
                            })
                            ->helperText('Platform commission, shipping fees, etc.'),
                        
                        Forms\Components\TextInput::make('actual_income')
                            ->label('Actual Income')
                            ->numeric()
                            ->prefix('₱')
                            ->disabled()
                            ->dehydrated()
                            ->helperText('Calculated: (Selling Price × Quantity) - Platform Deduction'),
                    ])
                    ->columns(2),
                
                Forms\Components\Section::make('Dates & Notes')
                    ->schema([
                        Forms\Components\DatePicker::make('order_date')
                            ->label('Order Date')
                            ->required()
                            ->default(now())
                            ->maxDate(now()),
                        
                        Forms\Components\DatePicker::make('delivered_date')
                            ->label('Delivered Date')
                            ->nullable()
                            ->visible(fn (callable $get) => in_array($get('status'), [SalesOrder::STATUS_DELIVERED])),
                        
                        Forms\Components\Textarea::make('notes')
                            ->label('Notes')
                            ->rows(3)
                            ->columnSpanFull()
                            ->placeholder('Optional notes (e.g., cancellation reason, special instructions)'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order_id')
                    ->label('Order ID')
                    ->searchable()
                    ->copyable()
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('buyer_name')
                    ->label('Buyer')
                    ->searchable()
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('product.sku')
                    ->label('Product SKU')
                    ->searchable()
                    ->sortable()
                    ->url(fn (SalesOrder $record) => $record->product ? route('filament.admin.resources.products.edit', $record->product) : null),
                
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Product Name')
                    ->searchable()
                    ->limit(30)
                    ->tooltip(fn (SalesOrder $record) => $record->product?->name),
                
                Tables\Columns\TextColumn::make('platform')
                    ->badge()
                    ->colors([
                        'success' => 'shopee',
                        'warning' => 'lazada',
                        'info' => 'tiktok',
                        'primary' => 'facebook',
                        'danger' => 'instagram',
                    ])
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'warning' => SalesOrder::STATUS_PENDING,
                        'info' => SalesOrder::STATUS_SHIPPING,
                        'success' => SalesOrder::STATUS_DELIVERED,
                        'danger' => SalesOrder::STATUS_CANCELLED,
                        'gray' => SalesOrder::STATUS_REFUNDED,
                    ])
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('quantity')
                    ->label('Qty')
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),
                
                Tables\Columns\TextColumn::make('selling_price')
                    ->label('Price')
                    ->money('PHP')
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('actual_income')
                    ->label('Actual Income')
                    ->money('PHP')
                    ->sortable()
                    ->weight('bold')
                    ->color('success'),
                
                Tables\Columns\TextColumn::make('profit')
                    ->label('Profit')
                    ->money('PHP')
                    ->sortable()
                    ->color(fn ($state) => $state >= 0 ? 'success' : 'danger'),
                
                Tables\Columns\TextColumn::make('order_date')
                    ->label('Order Date')
                    ->date('M d, Y')
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        SalesOrder::STATUS_PENDING => 'Pending',
                        SalesOrder::STATUS_SHIPPING => 'Shipping',
                        SalesOrder::STATUS_DELIVERED => 'Delivered',
                        SalesOrder::STATUS_CANCELLED => 'Cancelled',
                        SalesOrder::STATUS_REFUNDED => 'Refunded',
                    ])
                    ->multiple(),
                
                SelectFilter::make('platform')
                    ->options([
                        'shopee' => 'Shopee',
                        'lazada' => 'Lazada',
                        'tiktok' => 'TikTok Shop',
                        'facebook' => 'Facebook',
                        'instagram' => 'Instagram',
                    ])
                    ->multiple(),
                
                Filter::make('order_date')
                    ->form([
                        Forms\Components\DatePicker::make('from')
                            ->label('From Date'),
                        Forms\Components\DatePicker::make('until')
                            ->label('Until Date'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('order_date', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('order_date', '<=', $date),
                            );
                    }),
                
                Filter::make('profitable')
                    ->label('Profitable Only')
                    ->query(fn (Builder $query): Builder => $query->whereRaw('actual_income > (cost_price * quantity)')),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('mark_as_delivered')
                        ->label('Mark as Delivered')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            foreach ($records as $record) {
                                $record->update([
                                    'status' => SalesOrder::STATUS_DELIVERED,
                                    'delivered_date' => now(),
                                ]);
                            }
                        }),
                    
                    Tables\Actions\BulkAction::make('mark_as_cancelled')
                        ->label('Mark as Cancelled')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            foreach ($records as $record) {
                                $record->update([
                                    'status' => SalesOrder::STATUS_CANCELLED,
                                ]);
                            }
                        }),
                    
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('order_date', 'desc');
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
            'index' => Pages\ListSalesOrders::route('/'),
            'create' => Pages\CreateSalesOrder::route('/create'),
            'edit' => Pages\EditSalesOrder::route('/{record}/edit'),
        ];
    }
}
