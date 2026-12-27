<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'success'  => true,
        'message'  => 'Lumière API Server berjalan',
        'base_url' => url('/api/v1'),
        'endpoints' => [
            'login'         => url('/api/v1/login'),
            'register'      => url('/api/v1/register'),
            'logout'        => url('/api/v1/logout'),
            'audit_logs'    => url('/api/v1/audit-logs'),
            'mejas'         => url('/api/v1/mejas'),
            'reservasi'     => url('/api/v1/reservasi'),
            'menus'         => url('/api/v1/menus'),
            'pesanans'      => url('/api/v1/pesanans'),
            'pesanan_items' => url('/api/v1/pesanan-items'),
            'users'         => url('/api/v1/users'),
        ],
    ]);
});
