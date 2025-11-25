<?php

namespace App\Filament\Pages;

use App\Models\Product;
use Filament\Pages\Page;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

class ProductGallery extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-photo';
    protected static ?string $navigationLabel = 'Gallery';
    protected static ?int $navigationSort = 5;
    protected static string $view = 'filament.pages.product-gallery';

    // Filter properties
    public ?string $category = null;
    public ?string $batch = null;
    public ?string $size = null;
    public ?string $color = null;
    public ?string $fabric_type = null;
    public ?string $stock_status = null;
    public ?string $search = null;

    protected function getFormSchema(): array
    {
        return [
            TextInput::make('search')
                ->placeholder('Search by SKU or name...')
                ->prefixIcon('heroicon-o-magnifying-glass')
                ->hiddenLabel()
                ->live(debounce: 500),

            Select::make('category')
                ->options(
                    collect(\App\Filament\Resources\ProductResource::SKU_CATEGORY_MAP)
                        ->mapWithKeys(fn($value) => [$value => substr($value, 2)])
                        ->toArray()
                )
                ->placeholder('All Categories')
                ->prefixIcon('heroicon-o-tag')
                ->hiddenLabel()
                ->live(),

            Select::make('batch')
                ->options(function () {
                    return Product::whereNotNull('batch')
                        ->distinct()
                        ->pluck('batch', 'batch')
                        ->toArray();
                })
                ->placeholder('All Batches')
                ->prefixIcon('heroicon-o-cube')
                ->hiddenLabel()
                ->live(),

            Select::make('size')
                ->options(\App\Filament\Resources\ProductResource::SIZE_OPTIONS)
                ->placeholder('All Sizes')
                ->prefixIcon('heroicon-o-arrows-pointing-out')
                ->hiddenLabel()
                ->live(),

            Select::make('fabric_type')
                ->options(\App\Filament\Resources\ProductResource::FABRIC_TYPES)
                ->placeholder('All Fabrics')
                ->prefixIcon('heroicon-o-swatch')
                ->hiddenLabel()
                ->live(),

            Select::make('stock_status')
                ->options([
                    'in_stock' => '✅ In Stock',
                    'low_stock' => '⚠️ Low Stock',
                    'out_of_stock' => '❌ Out of Stock',
                ])
                ->placeholder('All Stock Levels')
                ->prefixIcon('heroicon-o-chart-bar')
                ->hiddenLabel()
                ->live(),
        ];
    }

    public function getProducts()
    {
        $query = Product::query();

        // Search filter
        if ($this->search) {
            $query->where(function ($q) {
                $q->where('sku', 'like', '%' . $this->search . '%')
                  ->orWhere('name', 'like', '%' . $this->search . '%');
            });
        }

        // Category filter
        if ($this->category) {
            $query->where('category', $this->category);
        }

        // Batch filter
        if ($this->batch) {
            $query->where('batch', $this->batch);
        }

        // Size filter
        if ($this->size) {
            $query->where('size', $this->size);
        }

        // Fabric Type filter
        if ($this->fabric_type) {
            $query->where('fabric_type', $this->fabric_type);
        }

        // Stock status filter
        if ($this->stock_status) {
            match ($this->stock_status) {
                'in_stock' => $query->where('stock', '>', \App\Filament\Resources\ProductResource::LOW_STOCK_THRESHOLD),
                'low_stock' => $query->where('stock', '>', 0)->where('stock', '<=', \App\Filament\Resources\ProductResource::LOW_STOCK_THRESHOLD),
                'out_of_stock' => $query->where('stock', '<=', 0),
                default => null,
            };
        }

        return $query->orderBy('sku')->get();
    }
}

