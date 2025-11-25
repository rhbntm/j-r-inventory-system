<x-filament-panels::page>
    {{-- Date Range Filter --}}
    <div class="mb-6">
        <x-filament::card>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Period
                    </label>
                    <select wire:model.live="selectedPeriod" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                        <option value="today">Today</option>
                        <option value="this_week">This Week</option>
                        <option value="last_week">Last Week</option>
                        <option value="this_month">This Month</option>
                        <option value="last_month">Last Month</option>
                        <option value="custom">Custom Range</option>
                    </select>
                </div>
                
                @if($selectedPeriod === 'custom')
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        From Date
                    </label>
                    <input type="date" wire:model.live="dateFrom" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        To Date
                    </label>
                    <input type="date" wire:model.live="dateTo" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                </div>
                @endif
                
                <div class="flex items-end">
                    <x-filament::button wire:click="exportToCsv" color="success" class="w-full">
                        <x-heroicon-o-arrow-down-tray class="w-5 h-5 mr-2" />
                        Export to CSV
                    </x-filament::button>
                </div>
            </div>
        </x-filament::card>
    </div>

    {{-- Summary Statistics --}}
    @php
        $stats = $this->getSummaryStats();
    @endphp
    
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        {{-- Total Orders --}}
        <x-filament::card>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Orders</p>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $stats['total_orders'] }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $stats['delivered_orders'] }} delivered</p>
                </div>
                <div class="p-3 bg-blue-100 dark:bg-blue-900 rounded-full">
                    <x-heroicon-o-shopping-cart class="w-8 h-8 text-blue-600 dark:text-blue-400" />
                </div>
            </div>
        </x-filament::card>

        {{-- Total Items Sold --}}
        <x-filament::card>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Items Sold</p>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total_items_sold']) }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Delivered items</p>
                </div>
                <div class="p-3 bg-purple-100 dark:bg-purple-900 rounded-full">
                    <x-heroicon-o-cube class="w-8 h-8 text-purple-600 dark:text-purple-400" />
                </div>
            </div>
        </x-filament::card>

        {{-- Total Revenue --}}
        <x-filament::card>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Revenue</p>
                    <p class="text-3xl font-bold text-green-600 dark:text-green-400">₱{{ number_format($stats['total_revenue'], 2) }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">After deductions</p>
                </div>
                <div class="p-3 bg-green-100 dark:bg-green-900 rounded-full">
                    <x-heroicon-o-currency-dollar class="w-8 h-8 text-green-600 dark:text-green-400" />
                </div>
            </div>
        </x-filament::card>

        {{-- Total Profit --}}
        <x-filament::card>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Profit</p>
                    <p class="text-3xl font-bold {{ $stats['total_profit'] >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                        ₱{{ number_format($stats['total_profit'], 2) }}
                    </p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        {{ number_format($stats['average_profit_margin'], 1) }}% margin
                    </p>
                </div>
                <div class="p-3 {{ $stats['total_profit'] >= 0 ? 'bg-green-100 dark:bg-green-900' : 'bg-red-100 dark:bg-red-900' }} rounded-full">
                    <x-heroicon-o-chart-bar class="w-8 h-8 {{ $stats['total_profit'] >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}" />
                </div>
            </div>
        </x-filament::card>
    </div>

    {{-- Additional Stats Row --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <x-filament::card>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Platform Deductions</p>
                    <p class="text-2xl font-bold text-orange-600 dark:text-orange-400">₱{{ number_format($stats['platform_deductions'], 2) }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Total fees & commissions</p>
                </div>
                <div class="p-3 bg-orange-100 dark:bg-orange-900 rounded-full">
                    <x-heroicon-o-minus-circle class="w-8 h-8 text-orange-600 dark:text-orange-400" />
                </div>
            </div>
        </x-filament::card>

        <x-filament::card>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Cost</p>
                    <p class="text-2xl font-bold text-gray-700 dark:text-gray-300">₱{{ number_format($stats['total_cost'], 2) }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Cost of goods sold</p>
                </div>
                <div class="p-3 bg-gray-100 dark:bg-gray-700 rounded-full">
                    <x-heroicon-o-banknotes class="w-8 h-8 text-gray-600 dark:text-gray-400" />
                </div>
            </div>
        </x-filament::card>
    </div>

    {{-- Detailed Orders Table --}}
    <x-filament::card>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Order ID</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Buyer</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Items</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Platform</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Total</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Income</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Profit</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($this->getOrders() as $order)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                        <td class="px-4 py-3 whitespace-nowrap font-mono text-xs">{{ $order->order_id }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $order->buyer_name }}</td>
                        <td class="px-4 py-3">
                            @if($order->items->count() > 0)
                                <div class="text-sm">
                                    @foreach($order->items as $item)
                                        <div class="flex items-center gap-2 {{ !$loop->last ? 'mb-1' : '' }}">
                                            <span class="font-medium text-gray-900 dark:text-white">{{ $item->product?->sku }}</span>
                                            <span class="text-gray-500 dark:text-gray-400">×{{ $item->quantity }}</span>
                                            <span class="text-xs text-gray-400">{{ Str::limit($item->product?->name, 20) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-gray-400 text-sm">No items</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                {{ $order->platform === 'shopee' ? 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200' : '' }}
                                {{ $order->platform === 'lazada' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200' : '' }}
                                {{ $order->platform === 'tiktok' ? 'bg-pink-100 text-pink-800 dark:bg-pink-900 dark:text-pink-200' : '' }}">
                                {{ ucfirst($order->platform) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                {{ $order->status === 'delivered' ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : '' }}
                                {{ $order->status === 'pending' ? 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200' : '' }}
                                {{ $order->status === 'shipping' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200' : '' }}
                                {{ $order->status === 'cancelled' ? 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200' : '' }}
                                {{ $order->status === 'refunded' ? 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200' : '' }}">
                                {{ ucfirst($order->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap font-semibold">
                            ₱{{ number_format($order->total_amount, 2) }}
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap font-semibold text-green-600 dark:text-green-400">
                            ₱{{ number_format($order->actual_income, 2) }}
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap font-semibold {{ $order->profit >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                            ₱{{ number_format($order->profit, 2) }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm">{{ $order->order_date->format('M d, Y') }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                            No orders found for the selected period.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::card>
</x-filament-panels::page>
