<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Cache;

class AdminDashboard extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-home';
    protected static string $view = 'filament.pages.admin-dashboard';

    protected static ?string $navigationLabel = 'Dashboard';
    protected static ?int $navigationSort = -1; // Always show first

    // Important: set slug for the page
    protected static ?string $slug = 'dashboard'; // This makes route 'filament.admin.pages.dashboard'

    public $totalProducts;
    public $recentMovements;
    public $totalStockIn;
    public $totalStockOut;
    public $lowStockCount;
    public $lowStockItems;
    public $bestSellingProducts;

    public function mount(): void
    {
        $this->totalProducts = Cache::remember('total_products', 60, function () {
            return Product::count();
        });

        $this->totalStockIn = Cache::remember('total_stock_in', 60, function () {
            return StockMovement::where('type', 'in')->sum('quantity');
        });

        $this->totalStockOut = Cache::remember('total_stock_out', 60, function () {
            return StockMovement::where('type', 'out')->sum('quantity');
        });

        $this->lowStockCount = Cache::remember('low_stock_count', 60, function () {
            return Product::where('stock', '<=', 5)->count();
        });

        $this->lowStockItems = Cache::remember('low_stock_items', 60, function () {
            return Product::where('stock', '<=', 5)
                ->orderBy('stock', 'asc')
                ->get();
        });

        $this->recentMovements = StockMovement::with('product')
            ->latest()
            ->take(10)
            ->get();

        $this->bestSellingProducts = Cache::remember('best_selling_products', 60, function () {
            return StockMovement::select('product_id')
                ->selectRaw('SUM(quantity) as total_sold')
                ->where('type', 'out')
                ->where('created_at', '>=', now()->subDays(30))
                ->groupBy('product_id')
                ->orderByDesc('total_sold')
                ->limit(5)
                ->with('product')
                ->get();
        });
    }

    public function getTotalProducts(): int
    {
        return $this->totalProducts;
    }
}
