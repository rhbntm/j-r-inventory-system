<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReservationResource\Pages;
use App\Models\Reservation;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ReservationResource extends Resource
{
    protected static ?string $model = Reservation::class;

    protected static ?string $navigationIcon = 'heroicon-o-bookmark';
    
    protected static ?string $navigationGroup = 'Sales';
    
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Reservation Details')
                    ->schema([
                        Forms\Components\Select::make('product_id')
                            ->label('Product')
                            ->relationship('product', 'name')
                            ->searchable(['sku', 'name'])
                            ->preload()
                            ->required()
                            ->getOptionLabelFromRecordUsing(fn (Product $record) => "{$record->sku} - {$record->name} (Stock: {$record->stock})"),
                        
                        Forms\Components\TextInput::make('quantity')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->default(1),
                        
                        Forms\Components\Select::make('status')
                            ->options([
                                'pending' => 'Pending',
                                'confirmed' => 'Confirmed',
                                'cancelled' => 'Cancelled',
                            ])
                            ->default('pending')
                            ->required(),
                    ])
                    ->columns(3),
                
                Forms\Components\Section::make('Customer Information')
                    ->schema([
                        Forms\Components\TextInput::make('customer_name')
                            ->label('Customer Name')
                            ->required()
                            ->maxLength(255),
                        
                        Forms\Components\Textarea::make('note')
                            ->label('Notes')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('product.sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('product.name')
                    ->label('Product')
                    ->searchable()
                    ->limit(30),

                Tables\Columns\TextColumn::make('quantity')
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'confirmed',
                        'danger' => 'cancelled',
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Customer')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('note')->limit(50),

                Tables\Columns\IconColumn::make('converted')
                    ->label('Converted')
                    ->boolean()
                    ->getStateUsing(fn ($record) => $record->hasSalesOrder())
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->tooltip(function ($record) {
                        if ($record->hasSalesOrder()) {
                            $order = $record->salesOrders()->first();
                            return $order ? "Order #{$order->order_id}" : 'Converted';
                        }
                        return 'Not converted';
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('M d, Y h:i A')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'confirmed' => 'Confirmed',
                        'cancelled' => 'Cancelled',
                    ])
                    ->multiple(),
            ])
            ->actions([
                Tables\Actions\Action::make('convert_to_order')
                    ->label('Convert to Order')
                    ->icon('heroicon-o-shopping-cart')
                    ->color('success')
                    ->visible(fn ($record) => $record->status === 'confirmed' && !$record->hasSalesOrder())
                    ->form([
                        Forms\Components\TextInput::make('order_id')
                            ->label('Order ID')
                            ->required()
                            ->maxLength(255)
                            ->default(fn ($record) => 'RES-' . $record->id . '-' . now()->format('ymd')),
                        
                        Forms\Components\Select::make('platform')
                            ->label('Platform')
                            ->required()
                            ->options([
                                'shopee' => 'Shopee',
                                'lazada' => 'Lazada',
                                'facebook' => 'Facebook',
                                'instagram' => 'Instagram',
                                'tiktok' => 'TikTok',
                                'walk-in' => 'Walk-in',
                                'reservation' => 'Reservation',
                                'other' => 'Other',
                            ])
                            ->default('shopee')
                            ->searchable(),
                        
                        Forms\Components\TextInput::make('platform_deduction')
                            ->label('Platform Deduction Fee')
                            ->numeric()
                            ->prefix('₱')
                            ->default(0)
                            ->minValue(0)
                            ->step(0.01),
                    ])
                    ->modalHeading('Convert Reservation to Sales Order')
                    ->modalWidth('lg')
                    ->action(function ($record, array $data) {
                        $product = Product::find($record->product_id);
                        $totalAmount = $product->selling_price * $record->quantity;
                        $platformDeduction = $data['platform_deduction'] ?? 0;
                        $actualIncome = $totalAmount - $platformDeduction;
                        
                        $salesOrder = SalesOrder::create([
                            'reservation_id' => $record->id,
                            'order_id' => $data['order_id'],
                            'buyer_name' => $record->customer_name ?? 'Customer',
                            'platform' => $data['platform'],
                            'status' => 'pending',
                            'order_date' => now(),
                            'platform_deduction' => $platformDeduction,
                            'actual_income' => $actualIncome,
                            'total_amount' => $totalAmount,
                        ]);
                        
                        SalesOrderItem::create([
                            'sales_order_id' => $salesOrder->id,
                            'product_id' => $record->product_id,
                            'quantity' => $record->quantity,
                            'cost_price' => $product->cost_price,
                            'selling_price' => $product->selling_price,
                            'subtotal' => $totalAmount,
                        ]);
                        
                        $salesOrder->reservations()->attach($record->id);
                        $salesOrder->recalculateTotals();
                        
                        \Filament\Notifications\Notification::make()
                            ->success()
                            ->title('Sales order created')
                            ->body("Order #{$data['order_id']} created successfully")
                            ->send();
                    }),
                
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
            ->bulkActions([
                Tables\Actions\BulkAction::make('bulk_convert_to_order')
                    ->label('Convert Selected to One Order')
                    ->icon('heroicon-o-shopping-cart')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Convert Multiple Reservations to Sales Order')
                    ->modalDescription('Create one sales order with all selected reservations as line items')
                    ->form([
                        Forms\Components\TextInput::make('order_id')
                            ->label('Order ID')
                            ->required()
                            ->maxLength(255)
                            ->default(fn () => 'BULK-' . now()->format('ymd-His')),
                        
                        Forms\Components\Select::make('platform')
                            ->label('Platform')
                            ->required()
                            ->options([
                                'shopee' => 'Shopee',
                                'lazada' => 'Lazada',
                                'facebook' => 'Facebook',
                                'instagram' => 'Instagram',
                                'tiktok' => 'TikTok',
                                'walk-in' => 'Walk-in',
                                'reservation' => 'Reservation',
                                'other' => 'Other',
                            ])
                            ->default('shopee')
                            ->searchable(),
                        
                        Forms\Components\TextInput::make('platform_deduction')
                            ->label('Platform Deduction Fee')
                            ->numeric()
                            ->prefix('₱')
                            ->default(0)
                            ->minValue(0)
                            ->step(0.01),
                    ])
                    ->action(function ($records, array $data) {
                        $notConfirmed = $records->filter(fn($r) => $r->status !== 'confirmed');
                        if ($notConfirmed->count() > 0) {
                            \Filament\Notifications\Notification::make()
                                ->danger()
                                ->title('Cannot convert')
                                ->body('All selected reservations must be confirmed first')
                                ->send();
                            return;
                        }
                        
                        $alreadyConverted = $records->filter(fn($r) => $r->hasSalesOrder());
                        if ($alreadyConverted->count() > 0) {
                            \Filament\Notifications\Notification::make()
                                ->danger()
                                ->title('Cannot convert')
                                ->body('Some reservations have already been converted to orders')
                                ->send();
                            return;
                        }
                        
                        $firstReservation = $records->first();
                        $buyerName = $firstReservation->customer_name ?? 'Customer';
                        
                        $totalAmount = 0;
                        foreach ($records as $reservation) {
                            $product = Product::find($reservation->product_id);
                            $totalAmount += $product->selling_price * $reservation->quantity;
                        }
                        
                        $platformDeduction = $data['platform_deduction'] ?? 0;
                        $actualIncome = $totalAmount - $platformDeduction;
                        
                        $salesOrder = SalesOrder::create([
                            'reservation_id' => $firstReservation->id,
                            'order_id' => $data['order_id'],
                            'buyer_name' => $buyerName,
                            'platform' => $data['platform'],
                            'status' => 'pending',
                            'order_date' => now(),
                            'platform_deduction' => $platformDeduction,
                            'actual_income' => $actualIncome,
                            'total_amount' => $totalAmount,
                        ]);
                        
                        foreach ($records as $reservation) {
                            $product = Product::find($reservation->product_id);
                            $subtotal = $product->selling_price * $reservation->quantity;
                            
                            SalesOrderItem::create([
                                'sales_order_id' => $salesOrder->id,
                                'product_id' => $reservation->product_id,
                                'quantity' => $reservation->quantity,
                                'cost_price' => $product->cost_price,
                                'selling_price' => $product->selling_price,
                                'subtotal' => $subtotal,
                            ]);
                        }
                        
                        $salesOrder->recalculateTotals();
                        $salesOrder->reservations()->attach($records->pluck('id'));
                        
                        \Filament\Notifications\Notification::make()
                            ->success()
                            ->title('Sales order created')
                            ->body("Order #{$data['order_id']} created with {$records->count()} items")
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),
                
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReservations::route('/'),
            'create' => Pages\CreateReservation::route('/create'),
            'edit' => Pages\EditReservation::route('/{record}/edit'),
        ];
    }
}
