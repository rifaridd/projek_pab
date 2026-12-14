<?php

namespace App\Http\Controllers;

use App\Models\Reservasi;
use App\Models\Pesanan;
use App\Models\Menu;
use App\Models\Meja;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';

        // 1. Upcoming Reservasi (untuk customer)
        $upcomingReservasi = null;
        $countdown = null;

        if (!$isAdmin) {
            $upcomingReservasi = Reservasi::with('meja')
                ->where('user_id', $user->id)
                ->whereIn('status', ['menunggu', 'dikonfirmasi'])
                ->where('tanggal', '>=', Carbon::today()->toDateString())
                ->orderBy('tanggal', 'asc')
                ->orderBy('jam', 'asc')
                ->first();

            if ($upcomingReservasi) {
                $reservationDate = Carbon::parse($upcomingReservasi->tanggal);
                $today = Carbon::today();
                if ($reservationDate->isToday()) {
                    $countdown = 'Hari ini';
                } elseif ($reservationDate->isTomorrow()) {
                    $countdown = 'Besok';
                } else {
                    $diff = $today->diffInDays($reservationDate);
                    $countdown = $diff . ' hari lagi';
                }
            }
        }

        // 2. Statistics (Admin melihat semua data restoran, Customer melihat miliknya sendiri)
        if ($isAdmin) {
            $totalReservasi = Reservasi::count();
            $pesananAktif = Pesanan::whereIn('status', ['diproses', 'dikirim'])->count();
            $pesananSelesai = Pesanan::where('status', 'selesai')->count();
            $mejaTersedia = Meja::where('status', 'tersedia')->count();
            $totalMeja = Meja::count();
        } else {
            $totalReservasi = Reservasi::where('user_id', $user->id)->count();
            $pesananAktif = Pesanan::where('user_id', $user->id)
                ->whereIn('status', ['diproses', 'dikirim'])
                ->count();
            $pesananSelesai = Pesanan::where('user_id', $user->id)
                ->where('status', 'selesai')
                ->count();
            $mejaTersedia = 0;
            $totalMeja = 0;
        }

        // 3. Menu Populer (3 items)
        $menuPopuler = Menu::where('is_populer', true)
            ->take(3)
            ->get();

        if ($menuPopuler->count() < 3) {
            $menuPopuler = Menu::orderBy('harga', 'desc')->take(3)->get();
        }

        // 4. Riwayat Singkat Aktivitas (Admin melihat seluruh aktivitas terbaru restoran)
        $riwayatQuery = AuditLog::orderBy('timestamp', 'desc');
        if (!$isAdmin) {
            $riwayatQuery->where('user_id', $user->id);
        }
        $riwayatSingkat = $riwayatQuery->take(5)->get();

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