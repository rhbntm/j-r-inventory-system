<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;
    
    protected function getStats(): array
    {
        $totalProducts = Product::count();
        $totalStock = Product::sum('stock');
        $lowStockCount = Product::where('stock', '<=', 5)->where('stock', '>', 0)->count();
        $outOfStockCount = Product::where('stock', '<=', 0)->count();
        $totalValue = Product::sum(\DB::raw('stock * cost_price'));

        return [
            Stat::make('Total Products', $totalProducts)
                ->description('All products in inventory')
                ->descriptionIcon('heroicon-m-cube')
                ->color('primary')
                ->chart([7, 12, 15, 18, 22, 25, $totalProducts]),

            Stat::make('Total Stock Units', number_format($totalStock))
                ->description('Total items across all products')
                ->descriptionIcon('heroicon-m-squares-2x2')
                ->color('info')
                ->chart([100, 150, 200, 180, 220, 250, $totalStock]),

            Stat::make('Inventory Value', '₱' . number_format($totalValue, 2))
                ->description('Total cost value of stock')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('success')
                ->chart([1000, 1500, 2000, 2500, 3000, 3500, $totalValue]),

            Stat::make('Low Stock Items', $lowStockCount)
                ->description($outOfStockCount . ' out of stock')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($lowStockCount > 0 ? 'warning' : 'success')
                ->chart([$lowStockCount + 5, $lowStockCount + 3, $lowStockCount + 2, $lowStockCount + 1, $lowStockCount]),
        ];
    }
}
