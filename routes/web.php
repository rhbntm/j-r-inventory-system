<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StockMovementController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Redirect /admin to /admin/dashboard removed to allow Filament to handle /admin
// Route::get('/admin', function () {
//    return redirect('/admin/dashboard');
// })->middleware(['auth', 'verified']);


Route::post('/admin/stock-movements/export', [StockMovementController::class, 'export'])
    ->name('admin.stock-movements.export')
    ->middleware(['auth', 'verified']);

Route::get('/admin/reports/print/valuation', function () {
    $products = \App\Models\Product::orderBy('stock', 'desc')->get();
    $totalCost = $products->sum(fn($p) => $p->stock * $p->cost_price);
    $totalValue = $products->sum(fn($p) => $p->stock * $p->selling_price);
    
    return view('filament.pages.reports.print-valuation', compact('products', 'totalCost', 'totalValue'));
})->middleware(['auth'])->name('reports.print.valuation');


Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // Invoice Routes
    Route::get('/admin/sales-orders/{order}/invoice', [\App\Http\Controllers\InvoiceController::class, 'download'])->name('admin.sales-orders.invoice');
});

require __DIR__.'/auth.php';
