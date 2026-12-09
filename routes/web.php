<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\OwnerDashboardController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\AuthController;

/*
|--------------------------------------------------------------------------
| Web Routes - KUPI MALAKA & SIPIKA PORTAL
|--------------------------------------------------------------------------
|
| 1. Landing Page Publik Kupi Malaka (/)
| 2. Autentikasi Khusus SIPIKA (/login, /logout)
| 3. Menu Pemesanan Mandiri Pelanggan (/order, /menu)
| 4. Terminal Kasir Admin (/admin)
| 5. Dashboard Owner (/owner)
| 6. Midtrans Gateway (/payment/*)
|
*/

// --- 1. LANDING PAGE PUBLIK KUPI MALAKA ---
Route::get('/', [LandingController::class, 'index'])->name('landing');

// --- 2. AUTENTIKASI KHUSUS SIPIKA ---
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/forgot-password/google-verify', [AuthController::class, 'verifyGoogleForReset'])->name('password.google.verify');
Route::post('/forgot-password/verify-otp', [AuthController::class, 'verifyOtpForReset'])->name('password.google.otp');
Route::post('/forgot-password/reset', [AuthController::class, 'resetPasswordWithGoogle'])->name('password.google.reset');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/logout', [AuthController::class, 'logout']);

// --- 3. TAMPILAN PEMESANAN PELANGGAN (ORDER / MENU MANDIRI) ---
Route::get('/order', [CustomerController::class, 'index'])->name('customer.index');
Route::get('/menu', [CustomerController::class, 'index'])->name('customer.menu');
Route::post('/customer/orders', [CustomerController::class, 'createOrder'])->name('customer.orders.create');
Route::post('/customer/orders/{id}/simulate-payment', [CustomerController::class, 'simulatePayment'])->name('customer.orders.simulate-payment');
Route::post('/customer/orders/{id}/switch-to-cash', [CustomerController::class, 'switchToCash'])->name('customer.orders.switch-to-cash');
Route::get('/customer/orders/{id}/status', [MidtransController::class, 'checkStatus'])->name('customer.orders.status');

// --- 4. MIDTRANS PAYMENT ---
Route::post('/payment/qris/{orderId}', [MidtransController::class, 'generateQris'])->name('payment.qris');
Route::get('/payment/qris/{orderId}/download', [MidtransController::class, 'downloadQris'])->name('payment.qris.download');
Route::post('/payment/notification', [MidtransController::class, 'notification'])->name('payment.notification');

// --- 5. DASHBOARD ADMIN KASIR ---
Route::prefix('admin')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::post('/orders/create', [AdminDashboardController::class, 'createOrder'])->name('admin.orders.create');
    Route::post('/orders/{id}/confirm-payment', [AdminDashboardController::class, 'confirmPayment'])->name('admin.orders.confirm-payment');
    Route::post('/orders/{id}/complete', [AdminDashboardController::class, 'completeOrder'])->name('admin.orders.complete');
    Route::post('/orders/{id}/cancel', [AdminDashboardController::class, 'cancelOrder'])->name('admin.orders.cancel');
    Route::post('/menus/{id}/toggle-availability', [AdminDashboardController::class, 'toggleAvailability'])->name('admin.menus.toggle-availability');
});

// --- 6. DASHBOARD OWNER ---
Route::prefix('owner')->group(function () {
    Route::get('/', [OwnerDashboardController::class, 'index'])->name('owner.dashboard');
    Route::post('/menus/store', [OwnerDashboardController::class, 'storeMenu'])->name('owner.menus.store');
    Route::match(['put', 'post'], '/menus/{id}/update', [OwnerDashboardController::class, 'updateMenu'])->name('owner.menus.update');
    Route::match(['delete', 'post'], '/menus/{id}/delete', [OwnerDashboardController::class, 'deleteMenu'])->name('owner.menus.delete');

    // Belanja Harian (Pencatatan Belanja & Laporan)
    Route::post('/expenses/store', [OwnerDashboardController::class, 'storeExpense'])->name('owner.expenses.store');
    Route::get('/expenses/{id}/detail', [OwnerDashboardController::class, 'getExpenseDetail'])->name('owner.expenses.detail');
    Route::post('/expenses/{id}/update', [OwnerDashboardController::class, 'updateExpense'])->name('owner.expenses.update');
    Route::match(['delete', 'post'], '/expenses/{id}/delete', [OwnerDashboardController::class, 'deleteExpense'])->name('owner.expenses.delete');
    Route::get('/expenses/report/pdf', [OwnerDashboardController::class, 'printExpenseReport'])->name('owner.expenses.report');
    Route::get('/reports/sales/pdf', [OwnerDashboardController::class, 'printSalesReport'])->name('owner.reports.sales.pdf');

    // Pengelolaan Stok Bahan
    Route::post('/stocks/store', [OwnerDashboardController::class, 'storeIngredient'])->name('owner.stocks.store');
    Route::post('/stocks/{id}/update', [OwnerDashboardController::class, 'updateIngredient'])->name('owner.stocks.update');
    Route::match(['delete', 'post'], '/stocks/{id}/delete', [OwnerDashboardController::class, 'deleteIngredient'])->name('owner.stocks.delete');
    Route::post('/stocks/usage', [OwnerDashboardController::class, 'recordStockUsage'])->name('owner.stocks.usage');
});

// --- 7. KITCHEN DISPLAY SYSTEM (KDS) - DAPUR & BARISTA ---
Route::prefix('kitchen')->group(function () {
    Route::get('/', [KitchenController::class, 'index'])->name('kitchen.index');
    Route::get('/queue', [KitchenController::class, 'getActiveQueue'])->name('kitchen.queue');
    Route::post('/orders/{id}/report-issue', [KitchenController::class, 'reportIssue'])->name('kitchen.orders.report-issue');
    Route::post('/orders/{id}/mark-ready', [KitchenController::class, 'markReady'])->name('kitchen.orders.mark-ready');
    Route::post('/orders/reset-all', [KitchenController::class, 'resetAllOrders'])->name('kitchen.orders.reset-all');
});

// Fallback aliases for direct actions
Route::match(['put', 'post'], '/menus/{id}/update', [OwnerDashboardController::class, 'updateMenu']);
Route::match(['delete', 'post'], '/menus/{id}/delete', [OwnerDashboardController::class, 'deleteMenu']);
Route::match(['delete', 'post'], '/expenses/{id}/delete', [OwnerDashboardController::class, 'deleteExpense']);
Route::match(['delete', 'post'], '/stocks/{id}/delete', [OwnerDashboardController::class, 'deleteIngredient']);
