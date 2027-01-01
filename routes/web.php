<?php
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TailorController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/locale', [HomeController::class, 'updateLocale'])->name('locale.update');
Route::get('/tailors', [TailorController::class, 'index'])->name('tailors.index');
Route::get('/tailors/search', [TailorController::class, 'search'])->name('tailors.search');
Route::get('/tailors/{slug}', [TailorController::class, 'show'])->name('tailors.show');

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
    Route::post('/settings/theme', [SettingsController::class, 'theme'])->name('settings.theme');
    Route::delete('/settings/account', [SettingsController::class, 'destroy'])->name('settings.destroy');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
});
