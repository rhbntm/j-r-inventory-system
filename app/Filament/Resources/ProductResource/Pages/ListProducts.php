<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Exports\ProductsExport;
use App\Models\Product;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected $listeners = ['refresh_products_list' => '$refresh'];

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Widgets\AutoRefreshWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('export')
                ->label('📥 Export to Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('info')
                ->action(function () {
                    return Excel::download(new ProductsExport, 'products-' . now()->format('Y-m-d-His') . '.xlsx');
                })
                ->requiresConfirmation(false),
            
            Actions\CreateAction::make()
                ->label('➕ Create Product')
                ->icon('heroicon-o-plus'),
        ];
    }

    public function getTitle(): string
    {
        return '📦 Products';
    }

    public function getSubHeading(): ?string
    {
        $total = Product::count();
        $lowStock = Product::where('stock', '<=', 5)->where('stock', '>', 0)->count();
        $outOfStock = Product::where('stock', '<=', 0)->count();
        
        return "Total: {$total} | Low Stock: {$lowStock} | Out of Stock: {$outOfStock}";
    }
}
