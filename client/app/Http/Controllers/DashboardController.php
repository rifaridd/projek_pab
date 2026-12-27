<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class DashboardController extends Controller
{
    private function apiUrl(): string
    {
        return rtrim(env('API_BASE_URL', 'http://127.0.0.1:8000/api/v1'), '/');
    }

    private function http()
    {
        $client = Http::timeout(10)->acceptJson();
        if (session('api_token')) {
            $client = $client->withToken(session('api_token'));
        }
        return $client;
    }

    private function fetchList(string $path, array $params = []): \Illuminate\Support\Collection
    {
        try {
            $response = $this->http()->get($this->apiUrl() . $path, $params);
            if ($response->successful()) {
                $data = $response->json('data') ?? [];
                return collect(json_decode(json_encode($data)));
            }
        } catch (\Exception $e) {
            // Kembalikan koleksi kosong jika server API belum aktif
        }
        return collect();
    }

    public function index()
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        $userFilter = $isAdmin ? [] : ['user_id' => $user->id];

        $reservasis = $this->fetchList('/reservasi', $userFilter)->map(function ($r) {
            $r->tanggal = $r->tanggal ? Carbon::parse($r->tanggal) : Carbon::today();
            $r->created_at = $r->created_at ? Carbon::parse($r->created_at) : Carbon::now();
            return $r;
        });

        $pesanans = $this->fetchList('/pesanans', $userFilter);
        $menus = $this->fetchList('/menus');
        $mejas = $isAdmin ? $this->fetchList('/mejas') : collect();

        // 1. Upcoming Reservasi (Customer)
        $upcomingReservasi = null;
        $countdown = null;

        if (!$isAdmin) {
            $today = Carbon::today();
            $upcomingReservasi = $reservasis
                ->filter(fn ($r) => in_array($r->status, ['menunggu', 'dikonfirmasi']) && $r->tanggal->toDateString() >= $today->toDateString())
                ->sortBy(fn ($r) => $r->tanggal->toDateString() . ' ' . $r->jam)
                ->first();

            if ($upcomingReservasi) {
                $reservationDate = $upcomingReservasi->tanggal->copy()->startOfDay();
                if ($reservationDate->isToday()) {
                    $countdown = 'Hari ini';
                } elseif ($reservationDate->isTomorrow()) {
                    $countdown = 'Besok';
                } else {
                    $diff = (int) $today->diffInDays($reservationDate);
                    $countdown = $diff . ' hari lagi';
                }
            }
        }

        // 2. Statistics
        $totalReservasi = $reservasis->count();
        $pesananAktif = $pesanans->whereIn('status', ['diproses', 'dikirim'])->count();
        $pesananSelesai = $pesanans->where('status', 'selesai')->count();
        $mejaTersedia = $isAdmin ? $mejas->where('status', 'tersedia')->count() : 0;
        $totalMeja = $isAdmin ? $mejas->count() : 0;

        // 3. Menu Populer (3 items)
        $menuPopuler = $menus->filter(fn ($m) => (bool) ($m->is_populer ?? false))->take(3)->values();
        if ($menuPopuler->count() < 3) {
            $menuPopuler = $menus->sortByDesc('harga')->take(3)->values();
        }

        // 4. Riwayat Singkat Aktivitas
        $auditParams = array_merge($userFilter, ['limit' => 5]);
        $riwayatSingkat = $this->fetchList('/audit-logs', $auditParams)->map(function ($log) {
            $log->timestamp = isset($log->timestamp) ? Carbon::parse($log->timestamp) : Carbon::now();
            return $log;
        });

        return view('dashboard', compact(
            'upcomingReservasi',
            'countdown',
            'totalReservasi',
            'pesananAktif',
            'pesananSelesai',
            'mejaTersedia',
            'totalMeja',
            'menuPopuler',
            'riwayatSingkat'
        ));
    }
}