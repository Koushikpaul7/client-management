<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\CustomAuthController;
use App\Http\Controllers\BulkActionController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientMailController;
use App\Http\Controllers\CustomFieldController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return session()->has('user_id')
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Guest Authentication Routes
Route::get('/login', [CustomAuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [CustomAuthController::class, 'login']);

// Authenticated Custom Middleware Routes
Route::middleware(['custom.auth'])->group(function () {
    Route::post('/logout', [CustomAuthController::class, 'logout'])->name('logout');

    // Command Center Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Bulk Operations Action Toolbar
    Route::post('/bulk-actions', [BulkActionController::class, 'execute'])->name('bulk-actions.execute');

    // Client Management & Mail Dispatch
    Route::post('clients/{client}/send-mail', [ClientMailController::class, 'sendMail'])->name('clients.send-mail');
    Route::resource('clients', ClientController::class);

    // Order Management & Lifecycle
    Route::patch('orders/{order}/toggle-status', [OrderController::class, 'toggleStatus'])->name('orders.toggle-status');
    Route::resource('orders', OrderController::class);

    // Dynamic Custom Fields Engine
    Route::resource('custom-fields', CustomFieldController::class)->except(['create', 'edit', 'show']);
    Route::get('order-custom-values/{customValue}/decrypt', [OrderController::class, 'decryptCustomValue'])->name('order-custom-values.decrypt');

    // Invoicing & Partial Payments Ledger
    Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])->name('invoices.pdf');
    Route::post('invoices/{invoice}/payments', [PaymentController::class, 'store'])->name('invoices.payments.store');
    Route::delete('payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
    Route::resource('invoices', InvoiceController::class);

    // Super Admin Protected Routes
    Route::middleware(['check.role:super_admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
    });
});
