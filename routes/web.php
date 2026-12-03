<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OtpController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\VenueController;
use App\Http\Controllers\VoucherController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

// Panel admin  → /admin  (Filament)
// Panel mitra  → /mitra  (Filament)

// ---------------------------------------------------------------- Publik
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/venues', [VenueController::class, 'index'])->name('venues.index');
Route::get('/venues/{venue}', [VenueController::class, 'show'])->name('venues.show');
Route::get('/courts/{court}/slots', [VenueController::class, 'slots'])->name('courts.slots');

// Webhook Midtrans: server-to-server, tanpa CSRF/origin check; diamankan dengan signature SHA-512.
Route::post('/payments/notification', [PaymentController::class, 'notification'])
    ->withoutMiddleware([PreventRequestForgery::class])
    ->name('payments.notification');

// ---------------------------------------------------------------- Tamu
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:8,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.store');

    // Masuk tanpa kata sandi (kode OTP email)
    // Lupa kata sandi (OTP ke email, lalu atur kata sandi baru)
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'send'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');

    Route::get('/login/otp', [OtpController::class, 'loginForm'])->name('login.otp');
    Route::post('/login/otp', [OtpController::class, 'loginSend'])->middleware('throttle:5,1')->name('login.otp.send');
    Route::get('/login/otp/verify', [OtpController::class, 'loginCodeForm'])->name('login.otp.verify');
    Route::post('/login/otp/verify', [OtpController::class, 'loginVerify'])->middleware('throttle:10,1')->name('login.otp.confirm');

    // Login sosial (Google)
    Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])->whereIn('provider', ['google'])->name('social.redirect');
    Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])->whereIn('provider', ['google'])->name('social.callback');
});

// ---------------------------------------------------------------- Pengguna login
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Verifikasi email dengan kode OTP
    Route::get('/email/verify', [OtpController::class, 'verifyForm'])->name('verification.notice');
    Route::post('/email/verify', [OtpController::class, 'verify'])->middleware('throttle:10,1')->name('verification.confirm');
    Route::post('/email/verification-notification', [OtpController::class, 'resend'])->middleware('throttle:6,1')->name('verification.send');

    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::get('/bookings/{booking}/ticket', [BookingController::class, 'ticket'])->name('bookings.ticket');
    Route::get('/bookings/{booking}/invoice', [BookingController::class, 'invoice'])->name('bookings.invoice');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/bookings/{booking}/review', [ReviewController::class, 'store'])->name('reviews.store');

    // Aksi yang menahan slot / membayar mewajibkan email terverifikasi
    Route::middleware('verified')->group(function () {
        Route::post('/bookings', [BookingController::class, 'store'])->middleware('throttle:12,1')->name('bookings.store');
        Route::get('/bookings/{booking}/pay', [BookingController::class, 'pay'])->name('bookings.pay');
        Route::post('/bookings/{booking}/simulate', [BookingController::class, 'simulate'])->name('bookings.simulate');
        Route::get('/bookings/{booking}/reschedule', [BookingController::class, 'rescheduleForm'])->name('bookings.reschedule');
        Route::post('/bookings/{booking}/reschedule', [BookingController::class, 'reschedule'])->name('bookings.reschedule.store');
    });

    Route::get('/payments/finish', [PaymentController::class, 'finish'])->name('payments.finish');
    Route::post('/vouchers/check', [VoucherController::class, 'check'])->middleware('throttle:30,1')->name('vouchers.check');

    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/venues/{venue}/favorite', [FavoriteController::class, 'toggle'])->name('favorites.toggle');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readall');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');

    // Ekspor laporan (dipanggil dari dashboard Filament); cakupan data ditentukan peran pengguna
    Route::get('/reports/export', ReportExportController::class)->name('reports.export');
});
