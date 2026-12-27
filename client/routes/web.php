<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\ReservasiController;
use App\Http\Controllers\RiwayatController;
use App\Http\Middleware\ApiAuth;
use Illuminate\Support\Facades\Route;

// Redirect root to dashboard/login
Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Guest Routes (redirect ditangani di AuthController berbasis session API)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);

// Auth Routes (berbasis session API server)
Route::middleware(ApiAuth::class)->group(function () {
    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Reservasi Meja (Customer)
    Route::get('/reservasi', [ReservasiController::class, 'index'])->name('reservasi.index');
    Route::post('/reservasi', [ReservasiController::class, 'store'])->name('reservasi.store');
    Route::get('/reservasi/{id}', [ReservasiController::class, 'show'])->name('reservasi.show');
    Route::delete('/reservasi/{id}', [ReservasiController::class, 'destroy'])->name('reservasi.destroy');

    // Pemesanan Makanan (Customer)
    Route::get('/pesan', [PesananController::class, 'index'])->name('pesan.index');
    Route::post('/pesan', [PesananController::class, 'store'])->name('pesan.store');
    Route::get('/pesan/{id}', [PesananController::class, 'show'])->name('pesan.show');

    // Riwayat Aktivitas
    Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat');

    // ==========================================
    // ROUTE KHUSUS ADMIN / KITCHEN
    // ==========================================
    Route::get('/admin/pesanan', [PesananController::class, 'adminIndex'])->name('admin.pesanan.index');
    Route::patch('/admin/pesanan/{id}/status', [PesananController::class, 'updateStatus'])->name('admin.pesanan.status');

    Route::get('/admin/reservasi', [ReservasiController::class, 'adminIndex'])->name('admin.reservasi.index');
    Route::patch('/admin/reservasi/{id}/status', [ReservasiController::class, 'updateStatus'])->name('admin.reservasi.status');
    Route::patch('/admin/meja/{id}/status', [ReservasiController::class, 'updateMejaStatus'])->name('admin.meja.status');
});