<x-filament-panels::page>
    <div x-data="{ activeTab: 'valuation' }" class="space-y-4">
        <div class="border-b border-gray-200 dark:border-gray-700">
            <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                <button 
                    @click="activeTab = 'valuation'"
                    :class="{ 'border-primary-500 text-primary-600 dark:text-primary-400': activeTab === 'valuation', 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300': activeTab !== 'valuation' }"
                    class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-medium"
                >
                    Inventory Valuation
                </button>

                <button 
                    @click="activeTab = 'movements'"
                    :class="{ 'border-primary-500 text-primary-600 dark:text-primary-400': activeTab === 'movements', 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300': activeTab !== 'movements' }"
                    class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-medium"
                >
                    Stock Movement History
                </button>
            </nav>
        </div>

        <div x-show="activeTab === 'valuation'" class="space-y-4">
            @livewire(\App\Filament\Widgets\InventoryValuationWidget::class)
        </div>

        <div x-show="activeTab === 'movements'" class="space-y-4" x-cloak>
            @livewire(\App\Filament\Widgets\StockMovementHistoryWidget::class)
        </div>
    </div>
</x-filament-panels::page>
