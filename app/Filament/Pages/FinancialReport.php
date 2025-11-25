<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class FinancialReport extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    
    protected static ?string $navigationGroup = 'Sales';
    
    protected static ?int $navigationSort = 2;
    
    protected static ?string $title = 'Financial Report';

    protected static string $view = 'filament.pages.financial-report';
    
    public $dateFrom;
    public $dateTo;
    public $selectedPeriod = 'this_month';
    
    public function mount(): void
    {
        $this->setDateRange();
    }
    
    public function setDateRange(): void
    {
        switch ($this->selectedPeriod) {
            case 'today':
                $this->dateFrom = now()->startOfDay();
                $this->dateTo = now()->endOfDay();
                break;
            case 'this_week':
                $this->dateFrom = now()->startOfWeek();
                $this->dateTo = now()->endOfWeek();
                break;
            case 'last_week':
                $this->dateFrom = now()->subWeek()->startOfWeek();
                $this->dateTo = now()->subWeek()->endOfWeek();
                break;
            case 'this_month':
                $this->dateFrom = now()->startOfMonth();
                $this->dateTo = now()->endOfMonth();
                break;
            case 'last_month':
                $this->dateFrom = now()->subMonth()->startOfMonth();
                $this->dateTo = now()->subMonth()->endOfMonth();
                break;
            case 'custom':
                // Keep existing dates
                break;
            default:
                $this->dateFrom = now()->startOfMonth();
                $this->dateTo = now()->endOfMonth();
        }
    }
    
    public function updatedSelectedPeriod(): void
    {
        $this->setDateRange();
    }
    
    public function getOrders()
    {
        return \App\Models\SalesOrder::query()
            ->with('items.product')
            ->when($this->dateFrom, fn($q) => $q->whereDate('order_date', '>=', $this->dateFrom))
            ->when($this->dateTo, fn($q) => $q->whereDate('order_date', '<=', $this->dateTo))
            ->orderBy('order_date', 'desc')
            ->get();
    }
    
    public function getSummaryStats()
    {
        $orders = $this->getOrders();
        
        $deliveredOrders = $orders->where('status', 'delivered');
        
        // Calculate total items sold across all line items
        $totalItemsSold = $deliveredOrders->sum(function($order) {
            return $order->items->sum('quantity');
        });
        
        return [
            'total_orders' => $orders->count(),
            'delivered_orders' => $deliveredOrders->count(),
            'total_items_sold' => $totalItemsSold,
            'total_revenue' => $deliveredOrders->sum('actual_income'),
            'total_cost' => $deliveredOrders->sum('total_cost'),
            'total_profit' => $deliveredOrders->sum('profit'),
            'platform_deductions' => $deliveredOrders->sum('platform_deduction'),
            'average_profit_margin' => $deliveredOrders->avg('profit_margin'),
        ];
    }
    
    public function exportToCsv()
    {
        $orders = $this->getOrders();
        $stats = $this->getSummaryStats();
        
        $filename = 'financial_report_' . now()->format('Y-m-d') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];
        
        $callback = function() use ($orders, $stats) {
            $file = fopen('php://output', 'w');
            
            // Report title
            fputcsv($file, ['FINANCIAL REPORT']);
            fputcsv($file, ['Period: ' . $this->dateFrom->format('M d, Y') . ' - ' . $this->dateTo->format('M d, Y')]);
            fputcsv($file, []);
            
            // Headers
            fputcsv($file, [
                'Buyer Name',
                'Order ID',
                'Status',
                'Platform',
                'Product SKU',
                'Product Name',
                'Quantity',
                'Unit Price',
                'Subtotal',
                'Total Amount',
                'Platform Deduction',
                'Actual Income',
                'Profit',
                'Order Date',
            ]);
            
            // Data rows - one row per line item
            foreach ($orders as $order) {
                if ($order->items->count() > 0) {
                    foreach ($order->items as $item) {
                        fputcsv($file, [
                            $order->buyer_name,
                            $order->order_id,
                            $order->status,
                            $order->platform,
                            $item->product?->sku ?? 'N/A',
                            $item->product?->name ?? 'N/A',
                            $item->quantity,
                            number_format($item->selling_price, 2),
                            number_format($item->subtotal, 2),
                            number_format($order->total_amount, 2),
                            number_format($order->platform_deduction, 2),
                            number_format($order->actual_income, 2),
                            number_format($order->profit, 2),
                            $order->order_date->format('Y-m-d'),
                        ]);
                    }
                } else {
                    // Order with no items (shouldn't happen, but handle gracefully)
                    fputcsv($file, [
                        $order->buyer_name,
                        $order->order_id,
                        $order->status,
                        $order->platform,
                        'N/A',
                        'No items',
                        0,
                        0,
                        0,
                        number_format($order->total_amount, 2),
                        number_format($order->platform_deduction, 2),
                        number_format($order->actual_income, 2),
                        number_format($order->profit, 2),
                        $order->order_date->format('Y-m-d'),
                    ]);
                }
            }
            
            // Summary
            fputcsv($file, []);
            fputcsv($file, ['SUMMARY']);
            fputcsv($file, ['Total Orders', $stats['total_orders']]);
            fputcsv($file, ['Delivered Orders', $stats['delivered_orders']]);
            fputcsv($file, ['Total Items Sold', $stats['total_items_sold']]);
            fputcsv($file, ['Total Revenue', number_format($stats['total_revenue'], 2)]);
            fputcsv($file, ['Total Cost', number_format($stats['total_cost'], 2)]);
            fputcsv($file, ['Total Profit', number_format($stats['total_profit'], 2)]);
            fputcsv($file, ['Platform Deductions', number_format($stats['platform_deductions'], 2)]);
            fputcsv($file, ['Average Profit Margin', number_format($stats['average_profit_margin'], 2) . '%']);
            
            fclose($file);
        };
        
        return response()->stream($callback, 200, $headers);
    }
}
