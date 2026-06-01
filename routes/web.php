<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// Products
Route::get('/products', [DashboardController::class, 'products'])->name('products');
Route::post('/products', [DashboardController::class, 'storeProduct'])->name('products.store');
Route::put('/products/{id}', [DashboardController::class, 'updateProduct'])->name('products.update');
Route::delete('/products/{id}', [DashboardController::class, 'deleteProduct'])->name('products.destroy');
Route::post('/products/generate', [DashboardController::class, 'generateProducts'])->name('products.generate');
Route::post('/products/bulk-import', [DashboardController::class, 'bulkImport'])->name('products.import');

// Orders
Route::get('/orders/export', [DashboardController::class, 'exportOrders'])->name('orders.export');
Route::get('/captured-orders', [DashboardController::class, 'capturedOrders'])->name('orders.captured');
