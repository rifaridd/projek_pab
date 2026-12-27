<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ReservasiController;
use App\Http\Controllers\Api\MejaController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\PesananController;
use App\Http\Controllers\Api\PesananItemController;
use App\Http\Controllers\Api\UserController;
use App\Http\Resources\PostResource;
use App\Models\AuditLog;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// --------------------------------------------------------------------------
// API Routes untuk Proyek Restoran Lumière (Versi 1)
// --------------------------------------------------------------------------

// Autentikasi (Login / Register / Logout)
Route::post('/v1/login', [UserController::class, 'login']);
Route::post('/v1/register', [UserController::class, 'register']);
Route::post('/v1/logout', [UserController::class, 'logout']);

// Audit Logs (Aktivitas Terakhir Dashboard)
Route::get('/v1/audit-logs', function (Request $request) {
    $query = AuditLog::orderBy('timestamp', 'desc');

    if ($request->filled('user_id')) {
        $query->where('user_id', $request->user_id);
    }

    if ($request->filled('limit')) {
        $query->take((int) $request->limit);
    }

    return new PostResource(true, 'List Data Audit Log', $query->get());
});

// 1. Endpoint Meja Restoran
Route::apiResource('/v1/mejas', MejaController::class);

// 2. Endpoint Reservasi Pelanggan
Route::apiResource('/v1/reservasi', ReservasiController::class);

// 3. Endpoint Menu Makanan & Minuman
Route::apiResource('/v1/menus', MenuController::class);

// 4. Endpoint Pesanan Transaksi
Route::apiResource('/v1/pesanans', PesananController::class);

// 5. Endpoint Detail Item Pesanan
Route::apiResource('/v1/pesanan-items', PesananItemController::class);

// 6. Endpoint User / Pengguna
Route::apiResource('/v1/users', UserController::class);