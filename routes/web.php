<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingConfirmationController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SpaceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer / Public Routes
|--------------------------------------------------------------------------
*/

// Bagian Edmund — Beranda & Autentikasi
Route::get('/', [PageController::class, 'beranda'])
    ->name('beranda');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.process');

    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('register');

    // Forgot & Reset Password (Token berlaku 5 menit)
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])
        ->name('password.request');

    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])
        ->name('password.reset');

    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Bagian Jiwa — Katalog & Cek Ketersediaan Denah
Route::get('/fasilitas', [SpaceController::class, 'index'])
    ->name('fasilitas');

Route::get('/fasilitas/availability', [SpaceController::class, 'availability'])
    ->name('fasilitas.availability');

// Webhook Midtrans (CSRF dikecualikan di bootstrap/app.php, diamankan dengan verifikasi SHA-512 signature)
Route::post('/webhooks/midtrans', [BookingController::class, 'midtransWebhook'])
    ->name('webhooks.midtrans');

/*
|--------------------------------------------------------------------------
| Customer Authenticated Routes (Wajib Login)
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    // Bagian Yusril — Reservasi & Pembayaran (Wajib Login)
    Route::get('/reservasi', [BookingController::class, 'reservasi'])
        ->name('reservasi');

    Route::post('/reservasi', [BookingController::class, 'store'])
        ->name('reservasi.store');

    Route::patch('/reservasi/{booking:booking_code}/pay', [BookingController::class, 'simulatePay'])
        ->name('reservasi.pay');

    // Bagian Irfan — Halaman konfirmasi, invoice, riwayat & notifikasi
    Route::get('/konfirmasi', [BookingConfirmationController::class, 'index'])
        ->name('konfirmasi');

    // Riwayat booking
    Route::get('/riwayat-booking', [BookingConfirmationController::class, 'history'])
        ->name('booking.history');

    // Kirim ulang E-Ticket / Invoice resmi ke email pemesan dari server Laravel
    Route::post(
        '/konfirmasi/{booking:booking_code}/send-email',
        [BookingConfirmationController::class, 'sendInvoiceEmail']
    )->middleware('throttle:5,1')->name('konfirmasi.sendEmail');

    // Tandai satu notifikasi sudah dibaca
    Route::patch(
        '/konfirmasi/notifications/{notification}/read',
        [BookingConfirmationController::class, 'readNotification']
    )->name('notifications.readOne');

    // Tandai semua notifikasi sudah dibaca
    Route::patch(
        '/konfirmasi/notifications/read-all',
        [BookingConfirmationController::class, 'readAllNotifications']
    )->name('notifications.readAll');

});

/*
|--------------------------------------------------------------------------
| Admin / Staff Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->middleware(['auth', 'staff'])->group(function () {
    // Bagian Jiwa — Dashboard Inventaris, Denah Admin, & Update Data Ruang
    Route::get('/dashboard', [AdminController::class, 'dashboard'])
        ->name('dashboard');

    Route::get('/denah', [AdminController::class, 'denah'])
        ->name('denah');

    Route::put('/spaces/{space}', [AdminController::class, 'updateSpace'])
        ->name('spaces.update');

    Route::patch('/spaces/{space}/status', [AdminController::class, 'updateSpaceStatus'])
        ->name('spaces.status');

    Route::post('/spaces/set-all-available', [AdminController::class, 'setAllAvailable'])
        ->name('spaces.allAvailable');

    // Bagian Yusril — Manajemen Transaksi
    Route::get('/transaksi', [AdminController::class, 'transaksi'])
        ->name('transaksi');

    Route::patch('/transaksi/{booking}/verify', [AdminController::class, 'verifyTransaction'])
        ->name('transaksi.verify');

    Route::patch('/transaksi/{booking}/cancel', [AdminController::class, 'cancelTransaction'])
        ->name('transaksi.cancel');

    Route::get('/transaksi/export', [AdminController::class, 'exportCsv'])
        ->name('transaksi.export');
});

/*
|--------------------------------------------------------------------------
| Redirect Kompatibilitas URL Statis Lama (.html)
|--------------------------------------------------------------------------
*/

Route::redirect('/index.html', '/');
Route::redirect('/Beranda.html', '/');
Route::redirect('/login.html', '/login');
Route::redirect('/Fasilitas.html', '/fasilitas');
Route::redirect('/Reservasi.html', '/reservasi');
Route::redirect('/konfirmasi.html', '/konfirmasi');
Route::redirect('/invoice.html', '/konfirmasi');
Route::redirect('/admin-dashboard.html', '/admin/dashboard');
Route::redirect('/AdminTransaksi.html', '/admin/transaksi');
