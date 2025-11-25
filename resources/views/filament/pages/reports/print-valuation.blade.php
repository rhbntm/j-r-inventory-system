<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Valuation Report - {{ date('Y-m-d') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            @page { margin: 1cm; }
            body { -webkit-print-color-adjust: exact; }
            .no-print { display: none; }
        }
    </style>
</head>
<body class="bg-white p-8 text-gray-900" onload="window.print()">
    <div class="max-w-5xl mx-auto">
        <!-- Header -->
        <div class="flex justify-between items-center mb-8 border-b pb-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Inventory Valuation Report</h1>
                <p class="text-sm text-gray-500">Generated on {{ date('F j, Y h:i A') }}</p>
            </div>
            <div class="text-right">
                <div class="text-sm font-semibold">Inventory System</div>
                <div class="text-xs text-gray-500">Internal Document</div>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-3 gap-6 mb-8">
            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                <div class="text-sm text-gray-500 mb-1">Total Items</div>
                <div class="text-2xl font-bold">{{ number_format($products->sum('stock')) }}</div>
            </div>
            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                <div class="text-sm text-gray-500 mb-1">Total Cost Value</div>
                <div class="text-2xl font-bold text-blue-600">₱{{ number_format($totalCost, 2) }}</div>
            </div>
            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                <div class="text-sm text-gray-500 mb-1">Potential Sales Value</div>
                <div class="text-2xl font-bold text-green-600">₱{{ number_format($totalValue, 2) }}</div>
            </div>
        </div>

        <!-- Table -->
        <table class="w-full text-sm text-left border-collapse">
            <thead>
                <tr class="bg-gray-100 border-b border-gray-300">
                    <th class="py-2 px-3 font-semibold">SKU</th>
                    <th class="py-2 px-3 font-semibold">Product Name</th>
                    <th class="py-2 px-3 font-semibold text-center">Stock</th>
                    <th class="py-2 px-3 font-semibold text-right">Cost</th>
                    <th class="py-2 px-3 font-semibold text-right">Price</th>
                    <th class="py-2 px-3 font-semibold text-right">Total Cost</th>
                    <th class="py-2 px-3 font-semibold text-right">Total Value</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @foreach($products as $product)
                <tr>
                    <td class="py-2 px-3 font-medium">{{ $product->sku }}</td>
                    <td class="py-2 px-3">{{ $product->name }}</td>
                    <td class="py-2 px-3 text-center">{{ $product->stock }}</td>
                    <td class="py-2 px-3 text-right">₱{{ number_format($product->cost_price, 2) }}</td>
                    <td class="py-2 px-3 text-right">₱{{ number_format($product->selling_price, 2) }}</td>
                    <td class="py-2 px-3 text-right">₱{{ number_format($product->stock * $product->cost_price, 2) }}</td>
                    <td class="py-2 px-3 text-right font-medium">₱{{ number_format($product->stock * $product->selling_price, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-gray-300 bg-gray-50 font-bold">
                    <td colspan="2" class="py-3 px-3 text-right">Totals:</td>
                    <td class="py-3 px-3 text-center">{{ number_format($products->sum('stock')) }}</td>
                    <td colspan="2"></td>
                    <td class="py-3 px-3 text-right">₱{{ number_format($totalCost, 2) }}</td>
                    <td class="py-3 px-3 text-right">₱{{ number_format($totalValue, 2) }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="mt-8 text-center text-xs text-gray-400 no-print">
            <button onclick="window.print()" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Print Report</button>
        </div>
    </div>
</body>
</html>
