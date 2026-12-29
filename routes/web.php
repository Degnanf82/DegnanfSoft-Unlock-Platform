<?php

use App\\Http\\Controllers\\Admin\\AdminHomeController;
use App\\Http\\Controllers\\Admin\\CatalogueAdminController;
use App\\Http\\Controllers\\Admin\\LicenseAdminController;
use App\\Http\\Controllers\\Auth\\AuthenticatedSessionController;
use App\\Http\\Controllers\\Auth\\NewPasswordController;
use App\\Http\\Controllers\\Auth\\PasswordResetLinkController;
use App\\Http\\Controllers\\Auth\\RegisteredUserController;
use App\\Http\\Controllers\\CustomerOrderController;
use App\\Http\\Controllers\\DashboardController;
use App\\Http\\Controllers\\StaffOrderController;
use App\\Http\\Controllers\\ServiceCatalogueController;
use Illuminate\\Support\\Facades\\Route;

Route::view('/', 'welcome')->name('home');
Route::get('/services', [ServiceCatalogueController::class, 'index'])->name('services.index');
Route::get('/services/{slug}', [ServiceCatalogueController::class, 'show'])->name('services.show');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware(['auth', 'session.version'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/orders', [CustomerOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/cancel', [CustomerOrderController::class, 'cancel'])->name('orders.cancel');
    Route::get('/services/{slug}/order', [CustomerOrderController::class, 'create'])->name('orders.create');
    Route::post('/services/{slug}/order', [CustomerOrderController::class, 'store'])->name('orders.store');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::prefix('admin')->name('admin.')->middleware('permission:admin.access')->group(function (): void {
        Route::get('/', AdminHomeController::class)->name('home');
        Route::prefix('catalogue')->name('catalogue.')->middleware('permission:catalogue.manage')->group(function (): void {
            Route::get('/', [CatalogueAdminController::class, 'index'])->name('index');
            Route::post('/categories', [CatalogueAdminController::class, 'storeCategory'])->name('categories.store');
            Route::post('/providers', [CatalogueAdminController::class, 'storeProvider'])->name('providers.store');
            Route::post('/providers/{provider}/verify', [CatalogueAdminController::class, 'verifyProvider'])->name('providers.verify');
            Route::post('/providers/{provider}/disable', [CatalogueAdminController::class, 'disableProvider'])->name('providers.disable');
            Route::post('/offerings', [CatalogueAdminController::class, 'storeOffering'])->name('offerings.store');
        });
        Route::prefix('licenses')->name('licenses.')->middleware('permission:licenses.manage')->group(function (): void {
            Route::get('/', [LicenseAdminController::class, 'index'])->name('index');
            Route::post('/{license}/suspend', [LicenseAdminController::class, 'suspend'])->name('suspend');
            Route::post('/{license}/revoke', [LicenseAdminController::class, 'revoke'])->name('revoke');
            Route::post('/activations/{activation}/deactivate', [LicenseAdminController::class, 'deactivateInstallation'])->name('activations.deactivate');
        });
        Route::view('/settings', 'admin.settings')->middleware('permission:settings.manage')->name('settings');
    });

    Route::prefix('staff')->name('staff.')->middleware('permission:orders.manage')->group(function (): void {
        Route::get('/orders', [StaffOrderController::class, 'index'])->name('orders');
        Route::get('/orders/{order}', [StaffOrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/status', [StaffOrderController::class, 'updateStatus'])->name('orders.status');
    });
});
