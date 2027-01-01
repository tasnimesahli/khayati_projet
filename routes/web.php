<?php
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ClientProfileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\TailoringRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderModificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\TailorClientController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TailorController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/locale', [HomeController::class, 'updateLocale'])->middleware('throttle:30,1')->name('locale.update');
Route::get('/tailors', [TailorController::class, 'index'])->name('tailors.index');
Route::get('/tailors/search', [TailorController::class, 'search'])->name('tailors.search');
Route::get('/tailors/{slug}', [TailorController::class, 'show'])->name('tailors.show');
Route::get('/track', [TrackingController::class, 'show'])->name('tracking.show');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update')->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/settings/password', [PasswordController::class, 'update'])->name('settings.password.update');
    Route::put('/settings/preferences', [SettingsController::class, 'preferences'])->name('settings.preferences');
    Route::post('/settings/theme', [SettingsController::class, 'theme'])->middleware('throttle:30,1')->name('settings.theme');
    Route::delete('/settings/account', [SettingsController::class, 'destroy'])->name('settings.destroy');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/requests', [TailoringRequestController::class, 'index'])->name('requests.index');
    Route::get('/requests/{tailoringRequest}', [TailoringRequestController::class, 'show'])->name('requests.show');
    Route::patch('/requests/{tailoringRequest}/status', [TailoringRequestController::class, 'respond'])
        ->middleware('role:tailor')->name('requests.update');
    Route::put('/requests/{tailoringRequest}', [TailoringRequestController::class, 'update'])
        ->middleware('role:client')->name('requests.edit.update');
    Route::post('/requests/{tailoringRequest}/cancel', [TailoringRequestController::class, 'cancel'])
        ->middleware('role:client')->name('requests.cancel');
    Route::post('/my-orders/{order}/modification', [OrderModificationController::class, 'store'])
        ->middleware(['role:client', 'throttle:10,1'])->name('orders.modification.store');
    Route::patch('/order-modifications/{modification}', [OrderModificationController::class, 'respond'])
        ->middleware('role:tailor')->name('orders.modification.respond');
    Route::post('/tailors/{slug}/requests', [TailoringRequestController::class, 'store'])
        ->middleware(['role:client', 'throttle:10,1'])->name('requests.store');
    Route::post('/tailors/{slug}/reviews', [ReviewController::class, 'store'])
        ->middleware(['role:client', 'throttle:10,1'])->name('reviews.store');

    Route::middleware('role:tailor')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/clients', [TailorClientController::class, 'index'])->name('clients.index');
        Route::get('/clients/create', [TailorClientController::class, 'create'])->name('clients.create');
        Route::post('/clients', [TailorClientController::class, 'store'])->name('clients.store');
        Route::get('/clients/{tailorClient}', [TailorClientController::class, 'show'])->name('clients.show');
        Route::get('/clients/{tailorClient}/edit', [TailorClientController::class, 'edit'])->name('clients.edit');
        Route::put('/clients/{tailorClient}', [TailorClientController::class, 'update'])->name('clients.update');
        Route::delete('/clients/{tailorClient}', [TailorClientController::class, 'destroy'])->name('clients.destroy');
        Route::post('/clients/{tailorClient}/link', [TailorClientController::class, 'link'])->name('clients.link');
        Route::delete('/clients/{tailorClient}/link', [TailorClientController::class, 'unlink'])->name('clients.unlink');
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::put('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
        Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
        Route::get('/portfolio', [PortfolioController::class, 'index'])->name('portfolio.index');
        Route::post('/portfolio', [PortfolioController::class, 'store'])->name('portfolio.store');
        Route::put('/portfolio/{portfolioItem}', [PortfolioController::class, 'update'])->name('portfolio.update');
        Route::delete('/portfolio/{portfolioItem}', [PortfolioController::class, 'destroy'])->name('portfolio.destroy');
    });

    Route::middleware('role:client')->group(function () {
        Route::get('/my-profile', [ClientProfileController::class, 'show'])->name('client.profile');
        Route::put('/my-profile', [ClientProfileController::class, 'update'])->name('client.profile.update');
        Route::put('/my-profile/measurements', [ClientProfileController::class, 'updateMeasurements'])->name('measurements.update');
        Route::get('/my-orders', [OrderController::class, 'clientIndex'])->name('client.orders.index');
        Route::get('/my-orders/{order}', [OrderController::class, 'clientShow'])->name('client.orders.show');
    });
});
