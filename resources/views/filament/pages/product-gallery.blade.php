<x-filament-panels::page>
    {{-- Filters Section - Ultra Compact --}}
    <div class="mb-4 bg-white dark:bg-gray-800 rounded-lg shadow-sm p-3 border border-gray-200 dark:border-gray-700">
        <form wire:submit.prevent class="space-y-2">
            {{-- Search on its own row --}}
            <div>
                {{ $this->form->getComponent('search') }}
            </div>
            
            {{-- All filters centered in one horizontal line --}}
            <div class="flex items-center justify-center gap-2 flex-wrap">
                <div class="w-40">{{ $this->form->getComponent('category') }}</div>
                <div class="w-40">{{ $this->form->getComponent('batch') }}</div>
                <div class="w-32">{{ $this->form->getComponent('size') }}</div>
                <div class="w-40">{{ $this->form->getComponent('fabric_type') }}</div>
                <div class="w-40">{{ $this->form->getComponent('stock_status') }}</div>
            </div>
            
            {{-- Product count and clear button on separate line --}}
            <div class="flex items-center justify-center pt-1 border-t border-gray-200 dark:border-gray-700">
                <span class="text-xs text-gray-500 dark:text-gray-400">
                    {{ $this->getProducts()->count() }} {{ Str::plural('Product', $this->getProducts()->count()) }}
                </span>
                
                @if($search || $category || $batch || $size || $fabric_type || $stock_status)
                    <button 
                        type="button"
                        wire:click="$set('search', null); $set('category', null); $set('batch', null); $set('size', null); $set('fabric_type', null); $set('stock_status', null)"
                        class="text-xs text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300 font-medium absolute right-3"
                        title="Clear all filters"
                    >
                        ✕ Clear all
                    </button>
                @endif
            </div>
            
            {{-- Active filter tags (only show if filters active) --}}
            @if($search || $category || $batch || $size || $fabric_type || $stock_status)
                <div class="flex items-center gap-1.5 flex-wrap pt-1 border-t border-gray-200 dark:border-gray-700">
                    @if($search)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-primary-100 dark:bg-primary-900 text-primary-700 dark:text-primary-300 text-xs">
                            "{{ Str::limit($search, 15) }}"
                            <button type="button" wire:click="$set('search', null)" class="hover:text-primary-900 dark:hover:text-primary-100">×</button>
                        </span>
                    @endif
                    @if($category)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-purple-100 dark:bg-purple-900 text-purple-700 dark:text-purple-300 text-xs">
                            {{ substr($category, 2) }}
                            <button type="button" wire:click="$set('category', null)" class="hover:text-purple-900 dark:hover:text-purple-100">×</button>
                        </span>
                    @endif
                    @if($batch)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-300 text-xs">
                            {{ Str::limit($batch, 12) }}
                            <button type="button" wire:click="$set('batch', null)" class="hover:text-blue-900 dark:hover:text-blue-100">×</button>
                        </span>
                    @endif
                    @if($size)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-300 text-xs">
                            {{ $size }}
                            <button type="button" wire:click="$set('size', null)" class="hover:text-green-900 dark:hover:text-green-100">×</button>
                        </span>
                    @endif
                    @if($fabric_type)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-100 dark:bg-indigo-900 text-indigo-700 dark:text-indigo-300 text-xs">
                            {{ $fabric_type }}
                            <button type="button" wire:click="$set('fabric_type', null)" class="hover:text-indigo-900 dark:hover:text-indigo-100">×</button>
                        </span>
                    @endif
                    @if($stock_status)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-orange-100 dark:bg-orange-900 text-orange-700 dark:text-orange-300 text-xs">
                            {{ ucfirst(str_replace('_', ' ', $stock_status)) }}
                            <button type="button" wire:click="$set('stock_status', null)" class="hover:text-orange-900 dark:hover:text-orange-100">×</button>
                        </span>
                    @endif
                </div>
            @endif
        </form>
    </div>

    {{-- Products Grid --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 gap-4">
        @foreach($this->getProducts() as $product)
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm hover:shadow-md transition-shadow duration-200 overflow-hidden border border-gray-200 dark:border-gray-700">
                {{-- Product Image --}}
                <div class="aspect-square bg-gray-100 dark:bg-gray-900 relative group">
                    @if($product->image)
                        <img 
                            src="{{ asset('storage/' . $product->image) }}" 
                            alt="{{ $product->sku }}"
                            class="w-full h-full object-cover"
                            loading="lazy"
                        >
                    @else
                        <div class="w-full h-full flex items-center justify-center text-gray-400">
                            <svg class="w-16 h-16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                    @endif
                    
                    {{-- Quick view overlay on hover --}}
                    <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-30 transition-all duration-200 flex items-center justify-center opacity-0 group-hover:opacity-100">
                        <a href="{{ route('filament.admin.resources.products.edit', $product) }}" 
                           class="bg-white dark:bg-gray-800 text-gray-900 dark:text-white px-4 py-2 rounded-lg font-medium hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                            View Details
                        </a>
                    </div>
                </div>
                
                {{-- Product Info --}}
                <div class="p-3">
                    {{-- SKU --}}
                    <div class="font-bold text-lg text-gray-900 dark:text-white mb-1">
                        {{ $product->sku }}
                    </div>
                    
                    {{-- Stock Badge --}}
                    <div class="flex items-center gap-2">
                        @php
                            $stockColor = match(true) {
                                $product->stock <= 0 => 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
                                $product->stock <= 5 => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200',
                                default => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
                            };
                            $stockIcon = match(true) {
                                $product->stock <= 0 => '❌',
                                $product->stock <= 5 => '⚠️',
                                default => '✅',
                            };
                        @endphp
                        
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $stockColor }}">
                            {{ $stockIcon }} Stock: {{ $product->stock }}
                        </span>
                    </div>
                    
                    {{-- Status Badge (if reserved or to be shipped) --}}
                    @if($product->status !== 'available')
                        <div class="mt-2">
                            @php
                                $statusColor = match($product->status) {
                                    'reserved' => 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200',
                                    'to_be_shipped' => 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
                                    'discontinued' => 'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200',
                                    default => 'bg-gray-100 text-gray-800',
                                };
                                $statusLabel = match($product->status) {
                                    'reserved' => 'Reserved',
                                    'to_be_shipped' => 'To Ship',
                                    'discontinued' => 'Discontinued',
                                    default => ucfirst($product->status),
                                };
                            @endphp
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $statusColor }}">
                                {{ $statusLabel }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    
    @if($this->getProducts()->isEmpty())
        <div class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">No products</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Get started by adding a new product.</p>
        </div>
    @endif
</x-filament-panels::page>
