<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminApiAuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\EmailOtpController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\WalletController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware(['auth:sanctum', 'AuthCustomer']);

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/admin/login', [AdminApiAuthController::class, 'login']);
Route::post('/verify-email-otp', [EmailOtpController::class, 'verify']);
Route::post('/resend-email-otp', [EmailOtpController::class, 'resend']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware(['auth:sanctum', 'AuthCustomer']);
Route::post('/admin/logout', [AdminApiAuthController::class, 'logout'])
    ->middleware(['auth:sanctum', 'admin.api']);

// Admin routes
Route::middleware(['auth:sanctum', 'admin.api'])->group(function () {
    Route::post('/book', [BookController::class, 'storeBook']);
    Route::put('/book/{id}', [BookController::class, 'editBook'])->whereNumber('id');
    Route::delete('/book/{id}', [BookController::class, 'destroy'])->whereNumber('id');
    Route::get('/admin/orders', [OrderController::class, 'getAllOrders']);
    Route::put('/admin/orders/{id}', [OrderController::class, 'updateOrderStatus'])->whereNumber('id');
    Route::get('/admin/reports/borrowing', [ReportController::class, 'borrowingStatistics']);
    Route::get('/admin/reports/most-borrowed', [ReportController::class, 'mostBorrowedBooks']);
    Route::get('/admin/reports/revenue', [ReportController::class, 'revenueAndPayments']);
});

// Authenticated user routes (Browse, Search, Details, Orders)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/search/{name}', [CategoryController::class, 'searchByName']);
    Route::get('/categories/{id}/books', [BookController::class, 'getBooksByCategory'])->whereNumber('id');

    Route::get('/books/all', [BookController::class, 'getAllBooks']);
    Route::get('/books/search', [BookController::class, 'search']);
    Route::get('/books/search/{title}', [BookController::class, 'getBookByTitle']);
    Route::get('/books/{id}', [BookController::class, 'show'])->whereNumber('id');   //return books with its categories

    Route::get('/orders', [OrderController::class, 'getUserOrders'])
        ->middleware('AuthCustomer');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

});

// Customer routes (Cart, Checkout, Wallet, Favorites)
Route::middleware(['auth:sanctum', 'AuthCustomer'])->group(function () {
    Route::prefix('cart')->group(function () {
        Route::get('/', [CartController::class, 'index']);
        Route::post('/{book_id}', [CartController::class, 'addToCart']);
        Route::put('/{book_id}', [CartController::class, 'editQuantity']);
        Route::put('/{book_id}/return-date', [CartController::class, 'setReturnDate']);
        Route::delete('/{book_id}', [CartController::class, 'removeFromCart']);
        Route::delete('/', [CartController::class, 'clearCart']);
    });

    Route::post('/confirmOrder', [OrderController::class, 'confirmOrder']);

    Route::get('/wallet', [WalletController::class, 'customerBalance']);
    Route::get('/wallet/transactions', [WalletController::class, 'customerTransactions']);

    Route::prefix('favorites')->group(function () {
        Route::get('/', [FavoriteController::class, 'index']);
        Route::post('/{book_id}', [FavoriteController::class, 'add'])->whereNumber('book_id');
        Route::delete('/{book_id}', [FavoriteController::class, 'remove'])->whereNumber('book_id');
    });

    Route::get('/profile', [ProfileController::class, 'showMyProfile']);
    Route::post('/profile', [ProfileController::class, 'updateProfile']);
});
