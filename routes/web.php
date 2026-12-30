<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('admin.login');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [DashboardAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [DashboardAuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [DashboardAuthController::class, 'logout'])->name('logout');

    Route::middleware('admin.web')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/books/create', [DashboardController::class, 'create'])->name('books.create');
        Route::post('/books', [BookController::class, 'storeBook'])->name('books.store');
        Route::get('/books/{id}/edit', [DashboardController::class, 'editBook'])->whereNumber('id')->name('books.edit');
        Route::put('/books/{id}', [BookController::class, 'editBook'])->whereNumber('id')->name('books.update');
        Route::delete('/books/{id}', [BookController::class, 'destroy'])->whereNumber('id')->name('books.destroy');
        Route::get('/orders', [\App\Http\Controllers\OrderController::class, 'adminIndex'])->name('orders.index');
        Route::get('/orders/{id}', [\App\Http\Controllers\OrderController::class, 'adminShow'])->whereNumber('id')->name('orders.show');
        Route::put('/orders/{id}', [\App\Http\Controllers\OrderController::class, 'adminUpdate'])->whereNumber('id')->name('orders.update');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');

        Route::get('/wallets', [WalletController::class, 'index'])->name('wallets');
        Route::post('/wallets/{user_id}/deposit', [WalletController::class, 'deposit'])->whereNumber('user_id')->name('wallets.deposit');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports');
    });
});
