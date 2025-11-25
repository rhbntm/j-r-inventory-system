<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Key Metrics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Total Products -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center">
                    <div class="p-3 bg-blue-100 dark:bg-blue-900 rounded-full">
                        <svg class="w-6 h-6 text-blue-600 dark:text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Total Products</p>
                        <p class="text-2xl font-semibold text-gray-900 dark:text-white">{{ $totalProducts }}</p>
                    </div>
                </div>
            </div>

            <!-- Total Stock In -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 dark:bg-green-900 rounded-full">
                        <svg class="w-6 h-6 text-green-600 dark:text-green-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Total Stock In</p>
                        <p class="text-2xl font-semibold text-gray-900 dark:text-white">{{ $totalStockIn }}</p>
                    </div>
                </div>
            </div>

            <!-- Total Stock Out -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center">
                    <div class="p-3 bg-red-100 dark:bg-red-900 rounded-full">
                        <svg class="w-6 h-6 text-red-600 dark:text-red-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Total Stock Out</p>
                        <p class="text-2xl font-semibold text-gray-900 dark:text-white">{{ $totalStockOut }}</p>
                    </div>
                </div>
            </div>

            <!-- Low Stock Alert -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center">
                    <div class="p-3 {{ $lowStockCount > 0 ? 'bg-yellow-100 dark:bg-yellow-900' : 'bg-gray-100 dark:bg-gray-900' }} rounded-full">
                        <svg class="w-6 h-6 {{ $lowStockCount > 0 ? 'text-yellow-600 dark:text-yellow-300' : 'text-gray-600 dark:text-gray-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Low Stock Items</p>
                        <p class="text-2xl font-semibold {{ $lowStockCount > 0 ? 'text-yellow-600 dark:text-yellow-300' : 'text-gray-900 dark:text-white' }}">{{ $lowStockCount }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Low Stock Alert Widget -->
        @if($lowStockItems->count() > 0)
            <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-4">
                <div class="flex items-center mb-3">
                    <svg class="w-5 h-5 text-yellow-600 dark:text-yellow-300 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                    <h3 class="text-lg font-semibold text-yellow-800 dark:text-yellow-200">Low Stock Alert - Immediate Action Required</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach($lowStockItems->take(6) as $product)
                        <div class="flex items-center justify-between bg-white dark:bg-gray-800 rounded p-3 border border-yellow-200 dark:border-yellow-700">
                            <div>
                                <p class="font-medium text-gray-900 dark:text-white">{{ $product->sku }}</p>
                                <p class="text-sm text-gray-600 dark:text-gray-400">{{ $product->name }} ({{ $product->size }}, {{ $product->color }})</p>
                            </div>
                            <div class="text-right">
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium {{ $product->stock <= 0 ? 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200' }}">
                                    {{ $product->stock }} left
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
                @if($lowStockItems->count() > 6)
                    <p class="text-sm text-yellow-700 dark:text-yellow-300 mt-3">
                        And {{ $lowStockItems->count() - 6 }} more items need restocking...
                    </p>
                @endif
            </div>
        @endif

        <!-- Recent Stock Movements -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow border border-gray-200 dark:border-gray-700">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Recent Stock Movements</h3>
            </div>
            <div class="p-6">
                @if($recentMovements->count() > 0)
                    <div class="space-y-3">
                        @foreach($recentMovements as $movement)
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="p-2 {{ $movement->type === 'in' ? 'bg-green-100 dark:bg-green-900' : 'bg-red-100 dark:bg-red-900' }} rounded-full">
                                        <svg class="w-4 h-4 {{ $movement->type === 'in' ? 'text-green-600 dark:text-green-300' : 'text-red-600 dark:text-red-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $movement->type === 'in' ? 'M7 11l5-5m0 0l5 5m-5-5v12' : 'M17 13l-5 5m0 0l-5-5m5 5V6' }}"></path>
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="font-medium text-gray-900 dark:text-white">{{ $movement->product->sku }} - {{ $movement->product->name }}</p>
                                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $movement->note ?? 'No note' }}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium {{ $movement->type === 'in' ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200' }}">
                                        {{ $movement->type === 'in' ? '+' : '-' }}{{ $movement->quantity }}
                                    </span>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $movement->created_at->diffForHumans() }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-gray-500 dark:text-gray-400 text-center py-8">No stock movements recorded yet</p>
                @endif
            </div>
        </div>

        <!-- Best Selling Products (Last 30 Days) -->
        @if($bestSellingProducts->count() > 0)
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow border border-gray-200 dark:border-gray-700">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Best Sellers (Last 30 Days)</h3>
                </div>
                <div class="p-6">
                    <div class="space-y-3">
                        @foreach($bestSellingProducts as $item)
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="flex-shrink-0 w-8 h-8 bg-purple-100 dark:bg-purple-900 rounded-full flex items-center justify-center">
                                        <span class="text-purple-600 dark:text-purple-300 font-semibold text-sm">{{ $loop->index + 1 }}</span>
                                    </div>
                                    <div>
                                        <p class="font-medium text-gray-900 dark:text-white">{{ $item->product->sku }}</p>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $item->product->name }} ({{ $item->product->size }}, {{ $item->product->color }})</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200">
                                        {{ $item->total_sold }} sold
                                    </span>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">₱{{ number_format($item->product->price * $item->total_sold, 2) }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <a href="{{ route('filament.admin.resources.products.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white rounded-lg p-6 text-center font-medium transition-colors">
                Add New Product
            </a>
            <a href="{{ route('filament.admin.resources.stock-movements.create') }}" class="bg-green-600 hover:bg-green-700 text-white rounded-lg p-6 text-center font-medium transition-colors">
                Record Stock Movement
            </a>
            <a href="{{ route('filament.admin.resources.products.index') }}" class="bg-gray-600 hover:bg-gray-700 text-white rounded-lg p-6 text-center font-medium transition-colors">
                View All Products
            </a>
        </div>
    </div>
</x-filament-panels::page>
