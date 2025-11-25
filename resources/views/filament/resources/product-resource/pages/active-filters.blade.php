@php
    $filters = [
        'category' => $filterState['category'] ?? null,
        'size' => $filterState['size'] ?? null,
        'fabric_type' => $filterState['fabric_type'] ?? null,
        'low_stock' => $filterState['low_stock'] ?? null,
        'out_of_stock' => $filterState['out_of_stock'] ?? null,
        'in_stock' => $filterState['in_stock'] ?? null,
    ];
    $hasActiveFilters = collect($filters)->filter()->isNotEmpty();
@endphp

@if($hasActiveFilters)
    <div class="fi-ta-ctn divide-y divide-gray-200 overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:divide-white/10 dark:bg-gray-900 dark:ring-white/10 mb-4">
        <div class="fi-ta-header-ctn px-6 py-3">
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300 flex items-center gap-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                        </svg>
                        Active Filters:
                    </span>
                    
                    @if($filters['category'])
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-purple-100 dark:bg-purple-900 text-purple-700 dark:text-purple-300 text-xs font-medium">
                            📦 {{ $filters['category'] }}
                        </span>
                    @endif
                    
                    @if($filters['size'])
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-300 text-xs font-medium">
                            📏 {{ $filters['size'] }}
                        </span>
                    @endif
                    
                    @if($filters['fabric_type'])
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-300 text-xs font-medium">
                            🧵 {{ $filters['fabric_type'] }}
                        </span>
                    @endif
                    
                    @if($filters['low_stock'])
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-yellow-100 dark:bg-yellow-900 text-yellow-700 dark:text-yellow-300 text-xs font-medium">
                            ⚠️ Low Stock
                        </span>
                    @endif
                    
                    @if($filters['out_of_stock'])
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-red-100 dark:bg-red-900 text-red-700 dark:text-red-300 text-xs font-medium">
                            ❌ Out of Stock
                        </span>
                    @endif
                    
                    @if($filters['in_stock'])
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-300 text-xs font-medium">
                            ✅ In Stock
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif
