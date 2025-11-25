<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReservationResource\Pages;
use App\Models\Reservation;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;

class ReservationResource extends Resource
{
    protected static ?string $model = Reservation::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?string $navigationLabel = 'Reservations';
    protected static ?int $navigationSort = 3;

    public static function form(Forms\Form $form): Forms\Form
    {
        return $form->schema([
            Forms\Components\Select::make('product_id')
                ->options(function () {
                    return \App\Models\Product::pluck('sku', 'id')->toArray();
                })
                ->searchable()
                ->required()
                ->disabled(fn ($context) => $context === 'edit')
                ->helperText(fn ($context) => $context === 'edit' ? 'Product cannot be changed when editing' : 'Select a product to reserve'),

            Forms\Components\Fieldset::make('Product Information')
                ->schema([
                    Forms\Components\Placeholder::make('product_image_display')
                        ->label('Product Image')
                        ->content(function ($get) {
                            $productId = $get('product_id');
                            if ($productId) {
                                $product = \App\Models\Product::find($productId);
                                if ($product && $product->image) {
                                    $imagePath = asset('storage/' . $product->image);
                                    $productUrl = url('/admin/products/' . $productId . '/edit');
                                    return "📷 Image: " . basename($product->image) . "\n🔗 View product: {$productUrl}";
                                }
                            }
                            return "❌ No image available";
                        }),
                ])
                ->columns(1),

            Forms\Components\TextInput::make('quantity')
                ->numeric()
                ->minValue(1)
                ->required()
                ->helperText('Enter quantity to reserve'),

            Forms\Components\Select::make('status')
                ->options([
                    'pending' => 'Pending',
                    'confirmed' => 'Confirmed',
                    'cancelled' => 'Cancelled',
                ])
                ->default('pending')
                ->required(),

            Forms\Components\Textarea::make('note')->rows(3),
        ]);
    }

    public static function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->poll('10s')
            ->columns([
            Tables\Columns\TextColumn::make('id')->sortable(),

            Tables\Columns\ImageColumn::make('product.image')
                ->label('Image')
                ->size(40)
                ->circular()
                ->defaultImageUrl(url('/placeholder-product.png')),

            Tables\Columns\TextColumn::make('product.sku')
                ->label('Product SKU')
                ->sortable()
                ->searchable(),

            Tables\Columns\TextColumn::make('quantity')->sortable(),

            // ✅ FIXED BadgeColumn (no enum(), Filament v3 compatible)
            Tables\Columns\SelectColumn::make('status')
                ->label('Status')
                ->options([
                    'pending' => 'Pending',
                    'confirmed' => 'Confirmed',
                    'cancelled' => 'Cancelled',
                ])
                ->selectablePlaceholder(false),

            Tables\Columns\TextColumn::make('note')->limit(50),

            Tables\Columns\TextColumn::make('created_at')
                ->label('Created')
                ->dateTime('M d, Y h:i A')
                ->sortable(),
        ])
        ->filters([])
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
        ->bulkActions([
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
