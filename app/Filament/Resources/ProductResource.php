<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource\RelationManagers;
use App\Models\Product;
use App\Models\StockMovement;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;
use Illuminate\Database\Eloquent\Builder;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;
    protected static ?string $navigationIcon = 'heroicon-o-cube';
    protected static ?string $navigationLabel = 'Products';
    protected static ?int $navigationSort = 1;

    // Constants for status and configuration
    public const LOW_STOCK_THRESHOLD = 5;
    private const MAX_IMAGE_SIZE = 5120; // 5MB
    private const IMAGE_DIR = 'products';

    private const PRODUCT_STATUS_OPTIONS = [
        'available' => 'Available',
        'reserved' => 'Reserved',
        'to_be_shipped' => 'To Be Shipped',
        'unavailable' => 'Unavailable',
        'discontinued' => 'Discontinued',
    ];

    private const STOCK_STATUS_OPTIONS = [
        'in_stock' => 'In Stock',
        'low_stock' => 'Low Stock',
        'out_of_stock' => 'Out Of Stock',
    ];

    // SKU Category Mapping (prefix => category name)
    public const SKU_CATEGORY_MAP = [
        'A' => 'A-Croptop',
        'B' => 'B-Blouse',
        'C' => 'C-Skirt',
        'D' => 'D-Long-sleeve',
        'E' => 'E-Short',
        'F' => 'F-Terno',
        'G' => 'G-Sweater',
        'H' => 'H-Swimwear',
        'I' => 'I-Sando', 
        'J' => 'J-Dress',
        'K' => 'K-T-shirt',
        'L' => 'L-Pants',
        'M' => 'M-Test',
        'N' => 'N-Test2'

        // Add more mappings as needed: 'M' => 'Category Name', etc.
    ];

    public const SIZE_OPTIONS = [
        'XS' => 'XS',
        'S' => 'S',
        'M' => 'M',
        'L' => 'L',
        'XL' => 'XL',
        'XXL' => 'XXL',
        'S-M' => 'S-M',
        'M-L' => 'M-L',
        'M-S' => 'M-S',
        'L-XL' => 'L-XL',
        'S-XL' => 'S-XL',
        'Free Size' => 'Free Size',
    ];

    public const FABRIC_TYPES = [
        'Cotton' => 'Cotton',
        'Polyester' => 'Polyester',
        'Silk' => 'Silk',
        'Denim' => 'Denim',
        'Linen' => 'Linen',
        'Spandex' => 'Spandex',
        'Rayon' => 'Rayon',
        'Nylon' => 'Nylon',
        'Polyester, Elastene' => 'Polyester, Elastene',
        'Viscose, Polyester' => 'Viscose, Polyester',
    ];


    public static function form(Form $form): Form
    {
        return $form->schema([
            // Basic Product Information
            Forms\Components\TextInput::make('sku')
                ->label('SKU')
                ->required()
                ->unique(ignoreRecord: true)
                ->live()
                ->afterStateUpdated(fn(Forms\Set $set, ?string $state) => 
                    $set('category', self::extractCategoryFromSku($state))
                ),

            Forms\Components\TextInput::make('name')
                ->required(),

                Forms\Components\Select::make('category')
                    ->label('Category')
                    ->options(self::SKU_CATEGORY_MAP)
                    ->required()
                    ->searchable()
                    ->preload(),

                Forms\Components\TextInput::make('batch')
                    ->label('Batch')
                    ->maxLength(50)
                    ->placeholder('e.g., Batch 1, Nov 2025')
                    ->helperText('Optional: Group products by batch/shipment'),

            // Product Attributes
            Forms\Components\Select::make('size')
                ->options(self::SIZE_OPTIONS)
                ->searchable()
                ->preload()
                ->createOptionForm([
                    Forms\Components\TextInput::make('size')
                        ->required(),
                ])
                ->createOptionUsing(fn (array $data) => $data['size']),

            Forms\Components\TextInput::make('color'),

            Forms\Components\Select::make('fabric_type')
                ->label('Fabric Type')
                ->options(self::FABRIC_TYPES)
                ->searchable()
                ->preload()
                ->createOptionForm([
                    Forms\Components\TextInput::make('fabric_type')
                        ->required(),
                ])
                ->createOptionUsing(fn (array $data) => $data['fabric_type']),

            // Product Image
            Forms\Components\FileUpload::make('image')
                ->label('Product Image')
                ->image()
                ->imageEditor()
                ->imageEditorAspectRatios([
                    null,
                    '16:9',
                    '4:3',
                    '1:1',
                ])
                ->directory(self::IMAGE_DIR)
                ->visibility('public')
                ->maxSize(self::MAX_IMAGE_SIZE)
                ->helperText('Upload a product image. Maximum size: 5MB. Supported formats: JPG, PNG, GIF, WebP.')
                ->columnSpanFull(),

            // Pricing
            Forms\Components\TextInput::make('cost_price')
                ->numeric()
                ->required(),

            Forms\Components\TextInput::make('selling_price')
                ->numeric()
                ->required(),

            // Stock & Status
            Forms\Components\TextInput::make('stock')
                ->numeric()
                ->minValue(0)
                ->default(0)
                ->required(fn(?Product $record): bool => $record === null)
                ->helperText('⚠️ Manual editing overrides movement history. Use only for corrections.'),

            Forms\Components\Select::make('status')
                ->label('Status')
                ->options(self::PRODUCT_STATUS_OPTIONS)
                ->default('available')
                ->required()
                ->helperText('Select the availability/status for this product.'),
        ]);
    }



    public static function table(Table $table): Table
    {
        return $table
            ->striped()
            ->columns(self::getTableColumns())
            ->filters(self::getTableFilters(), layout: Tables\Enums\FiltersLayout::AboveContent)
            ->actions(self::getTableActions(), position: Tables\Enums\ActionsPosition::BeforeColumns)
            ->bulkActions([
                Tables\Actions\BulkAction::make('bulk_stock_in')
                    ->label('Bulk Stock In')
                    ->icon('heroicon-o-arrow-trending-up')
                    ->color('success')
                    ->form([
                        Forms\Components\TextInput::make('quantity')
                            ->label('Quantity per product')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->default(1)
                            ->helperText('This quantity will be added to each selected product'),
                        Forms\Components\Textarea::make('note')
                            ->label('Note (optional)')
                            ->rows(2)
                            ->placeholder('Enter reason for bulk stock increase...'),
                    ])
                    ->action(function (\Illuminate\Support\Collection $records, array $data) {
                        foreach ($records as $record) {
                            self::createStockMovement($record, 'in', $data);
                        }
                    })
                    ->deselectRecordsAfterCompletion()
                    ->successNotificationTitle('✅ Bulk stock added successfully'),

                Tables\Actions\BulkAction::make('bulk_stock_out')
                    ->label('Bulk Stock Out')
                    ->icon('heroicon-o-arrow-trending-down')
                    ->color('danger')
                    ->form([
                        Forms\Components\TextInput::make('quantity')
                            ->label('Quantity per product')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->default(1)
                            ->helperText('This quantity will be removed from each selected product'),
                        Forms\Components\Textarea::make('note')
                            ->label('Note (optional)')
                            ->rows(2)
                            ->placeholder('Enter reason for bulk stock decrease...'),
                    ])
                    ->action(function (\Illuminate\Support\Collection $records, array $data) {
                        foreach ($records as $record) {
                            if ($data['quantity'] > $record->stock) {
                                throw new \Exception("Cannot remove {$data['quantity']} units from {$record->sku} - only {$record->stock} available.");
                            }
                            self::createStockMovement($record, 'out', $data);
                        }
                    })
                    ->deselectRecordsAfterCompletion()
                    ->successNotificationTitle('✅ Bulk stock removed successfully'),

                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([15, 25, 50, 100])
            ->searchPlaceHolder('Search by SKU, name, or color...')
            ->persistSearchInSession();
    }


    public static function getRelations(): array
    {
        return [
            RelationManagers\StockMovementsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }

    // ===== HELPER METHODS =====

    private static function getStockHelperText(?Product $record): string
    {
        return $record
            ? 'Stock is automatically calculated from stock movements. Use Quick Actions in the table to adjust stock.'
            : 'Set the initial stock for this product. After creation, use Quick Actions or stock movements to adjust.';
    }

    private static function getStockColor(Product $record): string
    {
        return match (true) {
            $record->stock <= 0 => 'danger',
            $record->stock <= self::LOW_STOCK_THRESHOLD => 'warning',
            default => 'success',
        };
    }

    private static function getStockIcon(Product $record): string
    {
        return match (true) {
            $record->stock <= 0 => 'heroicon-o-x-circle',
            $record->stock <= self::LOW_STOCK_THRESHOLD => 'heroicon-o-exclamation-triangle',
            default => 'heroicon-o-check-circle',
        };
    }

    private static function getProductStatusColor(string $state): string
    {
        return match ($state) {
            'available' => 'success',
            'reserved' => 'warning',
            'to_be_shipped' => 'primary',
            'unavailable' => 'danger',
            'discontinued' => 'danger',
            default => 'gray',
        };
    }

    private static function getStockStatusColor(string $state): string
    {
        return match ($state) {
            'in_stock' => 'success',
            'low_stock' => 'warning',
            'out_of_stock' => 'danger',
            default => 'gray',
        };
    }

    /**
     * @return array<Tables\Columns\Column>
     */
    private static function getTableColumns(): array
    {
        return [
            Tables\Columns\ImageColumn::make('image')
                ->label('Image')
                ->circular()
                ->size(60)
                ->toggleable(isToggledHiddenByDefault: false),

            Tables\Columns\TextColumn::make('sku')
                ->label('SKU')
                ->searchable()
                ->sortable()
                ->weight('bold')
                ->copyable()
                ->copyableState(fn ($state): string => $state),

            Tables\Columns\TextColumn::make('name')
                ->label('Product Name')
                ->searchable()
                ->sortable()
                ->weight('bold')
                ->toggleable(isToggledHiddenByDefault: false)
                ->tooltip(fn ($state): ?string => strlen($state) > 40 ? $state : null),

            Tables\Columns\TextColumn::make('category')
                ->label('Category')
                ->sortable()
                ->badge()
                ->formatStateUsing(fn (string $state): string => substr($state, 2)) // Remove "A-", "B-", etc.
                ->color(fn (string $state): string => match (substr($state, 2)) {
                    'Croptop' => 'purple',
                    'Blouse' => 'pink',
                    'Skirt' => 'blue',
                    'Dress' => 'green',
                    'Pants' => 'orange',
                    'Long-sleeve' => 'indigo',
                    'Short' => 'yellow',
                    'Terno' => 'rose',
                    'Sweater' => 'cyan',
                    'Swimwear' => 'teal',
                    'Sando' => 'lime',
                    'T-shirt' => 'amber',
                    'Test' => 'fuchsia',
                    'Test2' => 'violet',
                    default => 'gray',
                })
                ->searchable(),

            Tables\Columns\TextColumn::make('batch')
                ->label('Batch')
                ->badge()
                ->color('info')
                ->sortable()
                ->searchable()
                ->toggleable(isToggledHiddenByDefault: false)
                ->placeholder('—'),

            Tables\Columns\TextColumn::make('size')
                ->label('Size')
                ->badge()
                ->color('info')
                ->toggleable(isToggledHiddenByDefault: true),

            Tables\Columns\TextColumn::make('color')
                ->label('Color')
                ->badge()
                ->color('warning')
                ->toggleable(isToggledHiddenByDefault: false),

            Tables\Columns\TextColumn::make('fabric_type')
                ->label('Fabric')
                ->badge()
                ->color('success')
                ->toggleable(isToggledHiddenByDefault: false)
                ->visibleFrom('md'),

            Tables\Columns\TextColumn::make('cost_price')
                ->label('Cost Price')
                ->money('PHP')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),

            Tables\Columns\TextColumn::make('selling_price')
                ->label('Selling Price')
                ->money('PHP')
                ->sortable()
                ->weight('bold')
                ->color('success'),

            Tables\Columns\TextColumn::make('stock')
                ->label('Stock')
                ->sortable()
                ->weight('bold')
                ->color(fn(Product $record) => self::getStockColor($record))
                ->icon(fn(Product $record) => self::getStockIcon($record))
                ->tooltip(fn(Product $record) => match (true) {
                    $record->stock <= 0 => 'Out of Stock',
                    $record->stock <= self::LOW_STOCK_THRESHOLD => 'Low Stock',
                    default => 'In Stock',
                }),

            Tables\Columns\BadgeColumn::make('status')
                ->label('Product Status')
                ->formatStateUsing(fn(string $state) => self::PRODUCT_STATUS_OPTIONS[$state] ?? 'Unknown')
                ->color(fn(string $state) => match ($state) {
                    'available' => 'success',
                    'reserved' => 'warning',
                    'to_be_shipped' => 'info',
                    'unavailable' => 'danger',
                    'discontinued' => 'danger',
                    default => 'gray',
                })
                ->sortable(),

            Tables\Columns\TextColumn::make('created_at')
                ->label('Created')
                ->dateTime('M d, Y h:i A')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: false),
        ];
    }

    /**
     * @return array<Tables\Filters\Filter>
     */
    private static function getTableFilters(): array
    {
        return [
            // Product Attribute Filters - grouped together
            Tables\Filters\SelectFilter::make('category')
                ->label('📦 Category')
                ->options(
                    collect(self::SKU_CATEGORY_MAP)
                        ->mapWithKeys(fn($value) => [$value => substr($value, 2)])
                        ->toArray()
                )
                ->searchable()
                ->preload()
                ->indicator('Category'),

            Tables\Filters\SelectFilter::make('batch')
                ->label('📦 Batch')
                ->options(fn() => Product::whereNotNull('batch')
                    ->distinct()
                    ->pluck('batch', 'batch')
                    ->toArray())
                ->searchable()
                ->preload()
                ->indicator('Batch'),

            Tables\Filters\SelectFilter::make('size')
                ->label('📏 Size')
                ->options(self::SIZE_OPTIONS)
                ->searchable()
                ->preload()
                ->indicator('Size'),

            Tables\Filters\SelectFilter::make('fabric_type')
                ->label(' Fabric Type')
                ->options(self::FABRIC_TYPES)
                ->searchable()
                ->preload()
                ->indicator('Fabric'),

            // Stock level filters - organized together
            Tables\Filters\Filter::make('low_stock')
                ->label('⚠️ Low Stock')
                ->query(fn(Builder $query): Builder => $query->where('stock', '<=', self::LOW_STOCK_THRESHOLD))
                ->toggle()
                ->indicator('Low Stock'),

            Tables\Filters\Filter::make('out_of_stock')
                ->label('❌ Out of Stock')
                ->query(fn(Builder $query): Builder => $query->where('stock', '<=', 0))
                ->toggle()
                ->indicator('Out of Stock'),

            Tables\Filters\Filter::make('in_stock')
                ->label('✅ In Stock')
                ->query(fn(Builder $query): Builder => $query->where('stock', '>', self::LOW_STOCK_THRESHOLD))
                ->toggle()
                ->indicator('In Stock'),
        ];
    }

    /**
     * @return array<Action>
     */
    private static function getTableActions(): array
    {
        return [
            // Mine/Reserve - Icon only, left side for quick access
            Action::make('reserve')
                ->icon('heroicon-o-shopping-bag')
                ->color('warning')
                ->tooltip('Mine / Reserve for Customer')
                ->iconButton() // Icon-only button
                ->form([
                    Forms\Components\TextInput::make('quantity')
                        ->label('Quantity')
                        ->numeric()
                        ->required()
                        ->minValue(1)
                        ->maxValue(fn(Product $record) => $record->available_stock)
                        ->default(1)
                        ->helperText(fn(Product $record) => "Available to reserve: {$record->available_stock}"),
                    
                    Forms\Components\TextInput::make('customer_name')
                        ->label('Customer Name')
                        ->required()
                        ->maxLength(255)
                        ->placeholder('e.g., Maria Santos, John Doe')
                        ->helperText('Enter the customer\'s name'),
                    
                    Forms\Components\Textarea::make('note')
                        ->label('Additional Notes (Optional)')
                        ->rows(2)
                        ->placeholder('e.g., Will pick up Saturday, wants gift wrap')
                        ->helperText('Optional: Add any special instructions'),
                ])
                ->action(function (Product $record, array $data) {
                    \App\Models\Reservation::create([
                        'product_id' => $record->id,
                        'quantity' => $data['quantity'],
                        'customer_name' => $data['customer_name'],
                        'status' => 'pending',
                        'note' => $data['note'] ?? null,
                    ]);
                })
                ->successNotificationTitle('✅ Item Reserved (Mined)'),

            // All other actions grouped on the right
            Tables\Actions\ActionGroup::make([
                // Stock In
                Action::make('stock_in')
                    ->label('Stock In')
                    ->icon('heroicon-o-arrow-trending-up')
                    ->color('success')
                    ->form([
                        Forms\Components\TextInput::make('quantity')
                            ->label('Quantity')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->default(1),
                        Forms\Components\Textarea::make('note')
                            ->label('Note (optional)')
                            ->rows(2)
                            ->placeholder('Enter reason for stock increase...'),
                    ])
                    ->action(fn(Product $record, array $data) => self::createStockMovement($record, 'in', $data))
                    ->successNotificationTitle('✅ Stock added successfully'),

                // Stock Out
                Action::make('stock_out')
                    ->label('Stock Out')
                    ->icon('heroicon-o-arrow-trending-down')
                    ->color('danger')
                    ->form([
                        Forms\Components\TextInput::make('quantity')
                            ->label('Quantity')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->maxValue(fn(Product $record) => $record->stock)
                            ->default(1)
                            ->helperText(fn(Product $record) => "Available: {$record->stock} units"),
                        Forms\Components\Textarea::make('note')
                            ->label('Note (optional)')
                            ->rows(2)
                            ->placeholder('Enter reason for stock decrease...'),
                    ])
                    ->action(fn(Product $record, array $data) => self::createStockMovement($record, 'out', $data))
                    ->successNotificationTitle('✅ Stock removed successfully'),

                // View/Edit/Delete
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
                ->icon('heroicon-m-ellipsis-vertical')
                ->tooltip('Actions')
                ->size('sm')
                ->color('gray'),
        ];
    }

    private static function createStockMovement(Product $record, string $type, array $data): void
    {
        if ($type === 'out' && $data['quantity'] > $record->stock) {
            throw new \Exception('Cannot remove more stock than available.');
        }

        StockMovement::create([
            'product_id' => $record->id,
            'type' => $type,
            'quantity' => $data['quantity'],
            'note' => $data['note'] ?? null,
        ]);
    }

    /**
     * Extract category from SKU based on prefix letter(s).
     * E.g., "A1" -> "Croptop", "B50" -> "Blouse", "C99" -> "Skirt"
     */
    private static function extractCategoryFromSku(?string $sku): ?string
    {
        if (!$sku) {
            return null;
        }

        // Get the first character (letter)
        $prefix = strtoupper(substr($sku, 0, 1));

        return self::SKU_CATEGORY_MAP[$prefix] ?? null;
    }
}
