<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Member\DashboardController;
use App\Http\Controllers\PaymentSimulatorController;
use App\Http\Controllers\TripayCallbackController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->name('login.store');

    Route::get('/daftar', [RegisterController::class, 'show'])->name('register');
    Route::post('/daftar', [RegisterController::class, 'store'])->name('register.store');
});

Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Email verification
Route::get('/verifikasi-email/{id}/{hash}', [RegisterController::class, 'verify'])
    ->middleware('signed')
    ->name('verification.verify');
Route::post('/verifikasi-email/kirim-ulang', [RegisterController::class, 'resend'])
    ->middleware('auth')
    ->name('verification.resend');

// Checkout
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout/cek-voucher', [CheckoutController::class, 'checkVoucher'])->name('checkout.voucher');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/checkout/{order:reference}', [CheckoutController::class, 'show'])->middleware('auth')->name('checkout.show');
Route::post('/checkout/{order:reference}/sudah-bayar', [CheckoutController::class, 'claimPaid'])->middleware('auth')->name('checkout.claim');

// Member dashboard
Route::get('/dashboard', DashboardController::class)->middleware('auth')->name('dashboard');

// Tripay webhook (no auth, verified by signature)
Route::post('/tripay/callback', TripayCallbackController::class)->name('tripay.callback');

// Simulator pembayaran (hanya local / TRIPAY_SIMULATOR=true)
Route::get('/simulator', [PaymentSimulatorController::class, 'index'])->name('simulator.index');
Route::post('/simulator', [PaymentSimulatorController::class, 'pay'])->name('simulator.pay');

