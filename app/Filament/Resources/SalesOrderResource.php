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
                        
                        Forms\Components\Select::make('reservation_id')
                            ->label('Link to Reservation (Optional)')
                            ->relationship('reservation', 'id')
                            ->getOptionLabelFromRecordUsing(fn ($record) => 
                                "Reservation #{$record->id} - {$record->customer_name} ({$record->product->sku})"
                            )
                            ->searchable(['id', 'customer_name'])
                            ->preload()
                            ->helperText('Link this order to an existing reservation')
                            ->columnSpanFull(),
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
                
                Forms\Components\Section::make('Order Items')
                    ->schema([
                        Forms\Components\Repeater::make('items')
                            ->relationship('items')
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
                                    ->getOptionLabelFromRecordUsing(fn (Product $record) => "{$record->sku} - {$record->name} (Stock: {$record->stock})")
                                    ->columnSpan(2),
                                
                                Forms\Components\TextInput::make('quantity')
                                    ->label('Qty')
                                    ->numeric()
                                    ->minValue(1)
                                    ->required()
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                        $sellingPrice = $get('selling_price') ?? 0;
                                        $subtotal = $sellingPrice * $state;
                                        $set('subtotal', number_format($subtotal, 2, '.', ''));
                                    })
                                    ->default(1),
                                
                                Forms\Components\TextInput::make('cost_price')
                                    ->label('Cost')
                                    ->numeric()
                                    ->prefix('₱')
                                    ->required()
                                    ->minValue(0)
                                    ->disabled()
                                    ->dehydrated(),
                                
                                Forms\Components\TextInput::make('selling_price')
                                    ->label('Price')
                                    ->numeric()
                                    ->prefix('₱')
                                    ->required()
                                    ->minValue(0)
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                        $quantity = $get('quantity') ?? 1;
                                        $subtotal = $state * $quantity;
                                        $set('subtotal', number_format($subtotal, 2, '.', ''));
                                    }),
                                
                                Forms\Components\Placeholder::make('subtotal_display')
                                    ->label('Subtotal')
                                    ->content(function (callable $get) {
                                        $quantity = $get('quantity') ?? 0;
                                        $sellingPrice = $get('selling_price') ?? 0;
                                        $subtotal = $quantity * $sellingPrice;
                                        return '₱' . number_format($subtotal, 2);
                                    }),
                                
                                Forms\Components\Hidden::make('subtotal')
                                    ->dehydrated(),
                            ])
                            ->columns(6)
                            ->minItems(1)
                            ->defaultItems(1)
                            ->addActionLabel('Add Another Product')
                            ->reorderable(false)
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => 
                                isset($state['product_id']) 
                                    ? Product::find($state['product_id'])?->name ?? 'Product' 
                                    : 'New Item'
                            ),
                    ]),
                
                Forms\Components\Section::make('Pricing Summary')
                    ->schema([
                        Forms\Components\Placeholder::make('total_amount_display')
                            ->label('Total Amount')
                            ->content(function (callable $get) {
                                $items = $get('items') ?? [];
                                $total = collect($items)->sum(function ($item) {
                                    return ($item['quantity'] ?? 0) * ($item['selling_price'] ?? 0);
                                });
                                return '₱' . number_format($total, 2);
                            }),
                        
                        Forms\Components\TextInput::make('platform_deduction')
                            ->label('Platform Deduction/Fees')
                            ->numeric()
                            ->prefix('₱')
                            ->default(0)
                            ->minValue(0)
                            ->reactive()
                            ->helperText('Platform commission, shipping fees, etc.'),
                        
                        Forms\Components\Placeholder::make('actual_income_display')
                            ->label('Actual Income')
                            ->content(function (callable $get) {
                                $items = $get('items') ?? [];
                                $total = collect($items)->sum(function ($item) {
                                    return ($item['quantity'] ?? 0) * ($item['selling_price'] ?? 0);
                                });
                                $platformDeduction = $get('platform_deduction') ?? 0;
                                $actualIncome = $total - $platformDeduction;
                                return '₱' . number_format($actualIncome, 2);
                            })
                            ->helperText('Calculated: Total Amount - Platform Deduction'),
                        
                        Forms\Components\Hidden::make('total_amount')
                            ->dehydrated(),
                        
                        Forms\Components\Hidden::make('actual_income')
                            ->dehydrated(),
                    ])
                    ->columns(3),
                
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
                
                Tables\Columns\TextColumn::make('items_count')
                    ->label('Items')
                    ->counts('items')
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->suffix(' items'),
                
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
                
                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('PHP')
                    ->sortable()
                    ->weight('bold'),
                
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
                    ->query(fn (Builder $query): Builder => $query->whereRaw('actual_income > 0')),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\Action::make('download_invoice')
                        ->label('Download PDF')
                        ->icon('heroicon-o-document-arrow-down')
                        ->color('info')
                        ->url(fn (SalesOrder $record): string => route('admin.sales-orders.invoice', $record))
                        ->openUrlInNewTab(),
                    Tables\Actions\DeleteAction::make(),
                ]),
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

                    Tables\Actions\BulkAction::make('recalculate_totals')
                        ->label('Recalculate Totals')
                        ->icon('heroicon-o-calculator')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            foreach ($records as $record) {
                                $record->recalculateTotals();
                            }
                        })
                        ->successNotificationTitle('Totals recalculated successfully'),
                    
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('order_date', 'desc');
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
