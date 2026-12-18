<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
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

    // Lupa password
    Route::get('/lupa-password', [PasswordResetController::class, 'showRequest'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'sendLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Email verification (kode OTP, bukan tautan)
Route::middleware('auth')->group(function () {
    Route::get('/verifikasi-email', [\App\Http\Controllers\Auth\EmailVerificationController::class, 'show'])
        ->name('verification.notice');
    Route::post('/verifikasi-email/kirim', [\App\Http\Controllers\Auth\EmailVerificationController::class, 'send'])
        ->name('verification.otp.send');
    Route::post('/verifikasi-email', [\App\Http\Controllers\Auth\EmailVerificationController::class, 'verify'])
        ->name('verification.otp.verify');
});

// Tautan lama tetap dilayani supaya email lama tidak jadi 404.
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
Route::post('/checkout/{order:reference}/verifikasi-cash', [CheckoutController::class, 'verifyCash'])->middleware('auth')->name('checkout.verifyCash');

// Member dashboard
Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'member.complete'])->name('dashboard');

// Halaman lengkapi data (harus bisa diakses walau data belum lengkap)
Route::middleware('auth')->prefix('member')->name('member.')->group(function () {
    Route::get('lengkapi-data', [\App\Http\Controllers\Member\CompleteProfileController::class, 'index'])->name('complete');
    Route::post('lengkapi-data', [\App\Http\Controllers\Member\CompleteProfileController::class, 'save'])->name('complete.save');
});

// Member area
Route::middleware(['auth', 'member.complete'])->prefix('member')->name('member.')->group(function () {
    Route::get('presensi', [\App\Http\Controllers\Member\AttendanceController::class, 'index'])->name('attendance');
    Route::post('presensi/check-out', [\App\Http\Controllers\Member\AttendanceController::class, 'checkOut'])->name('attendance.checkOut');
    Route::post('presensi/scan', [\App\Http\Controllers\Member\AttendanceController::class, 'scan'])->name('attendance.scan');

    // Kalender jadwal latihan (ganjil/genap sesuai gender)
    Route::get('jadwal', [\App\Http\Controllers\Member\ScheduleController::class, 'index'])->name('schedule');

Route::get('personal-trainer', [\App\Http\Controllers\Member\PersonalTrainerController::class, 'index'])->name('pt');
Route::get('personal-trainer/beli', [\App\Http\Controllers\Member\PtCheckoutController::class, 'index'])->name('pt.checkout');
Route::post('personal-trainer/beli', [\App\Http\Controllers\Member\PtCheckoutController::class, 'store'])->name('pt.checkout.store');

    Route::get('kartu', [\App\Http\Controllers\Member\CardController::class, 'index'])->name('card');
    Route::get('kartu/download', [\App\Http\Controllers\Member\CardController::class, 'download'])->name('card.download');
    Route::get('kartu/download-belakang', [\App\Http\Controllers\Member\CardController::class, 'downloadBack'])->name('card.downloadBack');
    Route::get('kartu/cetak', [\App\Http\Controllers\Member\CardController::class, 'print'])->name('card.print');
    Route::get('kartu/visit/{order:reference}/download', [\App\Http\Controllers\Member\CardController::class, 'downloadVisit'])->name('card.downloadVisit');
    Route::get('kartu/visit/{order:reference}/cetak', [\App\Http\Controllers\Member\CardController::class, 'printVisit'])->name('card.printVisit');

    Route::get('pesanan', [\App\Http\Controllers\Member\OrderController::class, 'index'])->name('orders');
    Route::get('pesanan/{order:reference}', [\App\Http\Controllers\Member\OrderController::class, 'show'])->name('orders.show');

    // Voucher & referral
    Route::get('voucher', [\App\Http\Controllers\Member\VoucherController::class, 'index'])->name('vouchers');

    // KPK (Kredit Pembelanjaan Karyawan) — status relasi NIK
    Route::get('kpk', [\App\Http\Controllers\Member\KpkController::class, 'index'])->name('kpk');

    Route::get('profil', [\App\Http\Controllers\Member\ProfileController::class, 'index'])->name('profile');
    Route::put('profil', [\App\Http\Controllers\Member\ProfileController::class, 'update'])->name('profile.update');
    Route::put('profil/password', [\App\Http\Controllers\Member\ProfileController::class, 'password'])->name('profile.password');

    // Dokumen keanggotaan
    Route::get('dokumen', [\App\Http\Controllers\Member\DocumentController::class, 'index'])->name('documents');
    Route::get('dokumen/tanda-tangan', [\App\Http\Controllers\Member\DocumentController::class, 'signature'])->name('signature');
    Route::post('dokumen/tanda-tangan', [\App\Http\Controllers\Member\DocumentController::class, 'storeSignature'])->name('signature.store');
    Route::get('dokumen/{document}/unduh', [\App\Http\Controllers\Member\DocumentController::class, 'download'])->name('documents.download');
    Route::get('dokumen/{document}/pratinjau', [\App\Http\Controllers\Member\DocumentController::class, 'preview'])->name('documents.preview');

    // Gambar member (tanda tangan & foto) — lewat route supaya tidak bergantung symlink
    Route::get('dokumen/gambar/tanda-tangan', [\App\Http\Controllers\Member\MemberImageController::class, 'signature'])->name('image.signature');
    Route::get('dokumen/gambar/foto', [\App\Http\Controllers\Member\MemberImageController::class, 'photo'])->name('image.photo');
});

// Tripay webhook (no auth, verified by signature)
Route::post('/tripay/callback', TripayCallbackController::class)->name('tripay.callback');

// Simulator pembayaran (hanya local / TRIPAY_SIMULATOR=true)
Route::get('/simulator', [PaymentSimulatorController::class, 'index'])->name('simulator.index');
Route::post('/simulator', [PaymentSimulatorController::class, 'pay'])->name('simulator.pay');

