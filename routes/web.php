<?php

use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ShiftController as AdminShiftController;
use App\Http\Controllers\Admin\StockController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Cashier\OrderController as CashierOrderController;
use App\Http\Controllers\Cashier\ShiftController as CashierShiftController;
use App\Http\Controllers\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Storefront\Auth\AuthController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\OrderController;
use App\Http\Controllers\Storefront\PaymentProofController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
Route::get('/orders/{publicId}/status', [OrderController::class, 'status'])->name('orders.status');

// Unggah bukti bayar dari halaman pelanggan. Dibatasi 20x/menit supaya
// berkas 4 MB tidak bisa diunggah berulang kali tanpa henti.
Route::post('/orders/{publicId}/payment-proof', [PaymentProofController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('orders.payment-proof');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate'])->name('login.store');
    Route::get('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/register', [AuthController::class, 'store'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:customer'])->prefix('akun')->name('customer.')->group(function () {
    Route::get('/', [CustomerOrderController::class, 'index'])->name('orders');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [StockController::class, 'index'])->name('dashboard');
    Route::post('/products', [StockController::class, 'store'])->name('products.store');
    Route::get('/products/{product}/edit', [StockController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [StockController::class, 'updateProduct'])->name('products.update');
    Route::delete('/products/{product}', [StockController::class, 'destroyProduct'])->name('products.destroy');
    Route::post('/products/{product}/stock', [StockController::class, 'update'])->name('stock.update');

    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');

    Route::get('/shifts', [AdminShiftController::class, 'index'])->name('shifts.index');
    Route::post('/shifts', [AdminShiftController::class, 'store'])->name('shifts.store');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
});

Route::middleware(['auth', 'role:cashier'])->prefix('cashier')->name('cashier.')->group(function () {
    Route::get('/shift', [CashierShiftController::class, 'index'])->name('shift.index');
    Route::post('/shift', [CashierShiftController::class, 'store'])->name('shift.store');
    Route::post('/shift/{shift}/close', [CashierShiftController::class, 'close'])->name('shift.close');

    Route::middleware('shift.open')->group(function () {
        Route::get('/', [CashierOrderController::class, 'index'])->name('dashboard');
        Route::post('/orders', [CashierOrderController::class, 'store'])->name('orders.store');
        Route::post('/orders/{order}/confirm', [CashierOrderController::class, 'confirm'])->name('orders.confirm');
        Route::post('/orders/{order}/payment', [CashierOrderController::class, 'verifyPayment'])->name('orders.verify-payment');
        Route::post('/orders/{order}/complete', [CashierOrderController::class, 'complete'])->name('orders.complete');
    });
});
