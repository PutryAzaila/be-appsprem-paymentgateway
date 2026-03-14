<?php

use App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Api\Public;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Two areas:
|   /api/...           → Public API (no auth required except webhook)
|   /api/admin/...     → Admin API (requires Sanctum token + is_admin)
|
*/

// ─────────────────────────────────────────────
// PUBLIC API
// ─────────────────────────────────────────────
Route::prefix('public')->name('public.')->group(function () {

    // Products
    Route::get('products', [Public\ProductController::class, 'index'])->name('products.index');
    Route::get('products/{slug}', [Public\ProductController::class, 'show'])->name('products.show');

    // Testimonials
    Route::get('testimonials', [Public\TestimonialController::class, 'index'])->name('testimonials.index');
    Route::post('testimonials', [Public\TestimonialController::class, 'store'])->name('testimonials.store');

    // Orders
    Route::post('orders', [Public\OrderController::class, 'store'])->name('orders.store');
    Route::get('orders/{orderCode}/status', [Public\OrderController::class, 'status'])->name('orders.status');

    // Payments
    Route::post('payments/create', [Public\PaymentController::class, 'create'])->name('payments.create');
});

// Midtrans webhook – outside prefix for clean URL, no auth
Route::post('payments/webhook', [Public\PaymentController::class, 'webhook'])->name('payments.webhook');

// ─────────────────────────────────────────────
// ADMIN API
// ─────────────────────────────────────────────
Route::prefix('admin')->name('admin.')->group(function () {

    // Auth (public admin routes – no middleware)
    Route::post('login', [Admin\AuthController::class, 'login'])->name('auth.login');

    // Authenticated admin routes
    Route::middleware(['auth:sanctum', 'admin'])->group(function () {

        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('auth.logout');
        Route::get('me', [Admin\AuthController::class, 'me'])->name('auth.me');

        // Dashboard
        Route::get('dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

        // Products
        Route::apiResource('products', Admin\ProductController::class);

        // Premium Accounts
        Route::apiResource('premium-accounts', Admin\PremiumAccountController::class);

        // Orders (read-only)
        Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');

        // Payments (read-only)
        Route::get('payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/{payment}', [Admin\PaymentController::class, 'show'])->name('payments.show');

        // Email Logs (read-only)
        Route::get('email-logs', [Admin\EmailLogController::class, 'index'])->name('email-logs.index');
        Route::get('email-logs/{emailLog}', [Admin\EmailLogController::class, 'show'])->name('email-logs.show');

        // Testimonials (full moderation)
        Route::apiResource('testimonials', Admin\TestimonialController::class);
        Route::patch('testimonials/{testimonial}/approve', [Admin\TestimonialController::class, 'approve'])->name('testimonials.approve');
        Route::patch('testimonials/{testimonial}/reject', [Admin\TestimonialController::class, 'reject'])->name('testimonials.reject');
        Route::patch('testimonials/{testimonial}/toggle-featured', [Admin\TestimonialController::class, 'toggleFeatured'])->name('testimonials.toggle-featured');
    });
});
