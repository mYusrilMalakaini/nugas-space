<?php

use App\Http\Controllers\BookingConfirmationController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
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

Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.process');

Route::post('/register', [AuthController::class, 'register'])
    ->name('register');

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');

// Bagian Jiwa — Katalog & Cek Ketersediaan Denah
Route::get('/fasilitas', [SpaceController::class, 'index'])
    ->name('fasilitas');

Route::get('/fasilitas/availability', [SpaceController::class, 'availability'])
    ->name('fasilitas.availability');

// Bagian Ulil & Irfan — Reservasi & Konfirmasi
Route::get('/reservasi', [BookingController::class, 'reservasi'])
    ->name('reservasi');


/*
|--------------------------------------------------------------------------
| Customer Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    // Halaman konfirmasi dan invoice
    Route::get('/konfirmasi', [BookingConfirmationController::class, 'index'])
        ->name('konfirmasi');

    // Riwayat booking
    Route::get('/riwayat-booking', [BookingConfirmationController::class, 'history'])
        ->name('booking.history');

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

<<<<<<< HEAD
Route::prefix('admin')->name('admin.')->middleware(['auth', 'staff'])->group(function () {
    // Bagian Jiwa — Dashboard Inventaris, Denah Admin, & Update Data Ruang
    Route::get('/dashboard', [AdminController::class, 'dashboard'])
        ->name('dashboard');
=======
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'staff'])
    ->group(function () {

        Route::get('/dashboard', [AdminController::class, 'dashboard'])
            ->name('dashboard');
>>>>>>> origin/develop

        Route::get('/denah', [AdminController::class, 'denah'])
            ->name('denah');

<<<<<<< HEAD
    Route::put('/spaces/{space}', [AdminController::class, 'updateSpace'])
        ->name('spaces.update');

    Route::patch('/spaces/{space}/status', [AdminController::class, 'updateSpaceStatus'])
        ->name('spaces.status');

    Route::post('/spaces/set-all-available', [AdminController::class, 'setAllAvailable'])
        ->name('spaces.allAvailable');

    // Bagian Ulil — Manajemen Transaksi
    Route::get('/transaksi', [AdminController::class, 'transaksi'])
        ->name('transaksi');
});
=======
        Route::get('/transaksi', [AdminController::class, 'transaksi'])
            ->name('transaksi');

    });
>>>>>>> origin/develop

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
