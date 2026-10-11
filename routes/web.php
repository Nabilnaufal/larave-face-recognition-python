<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BiometricTestController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check() ? redirect()->route('dashboard') : view('auth.login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login/biometric', [AuthController::class, 'biometricLogin'])
        ->middleware('throttle:5,1')
        ->name('login.biometric');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/biometric-test', [BiometricTestController::class, 'index'])->name('biometric-test');
    Route::get('/biometric-test/export', [BiometricTestController::class, 'export'])->name('biometric-test.export');
    Route::post('/biometric-test', [BiometricTestController::class, 'store'])->name('biometric-test.store');
    Route::delete('/biometric-test/{test}', [BiometricTestController::class, 'destroy'])->name('biometric-test.destroy');
});
