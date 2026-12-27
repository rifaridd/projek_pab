<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class RiwayatController extends Controller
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

    public function index(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        $tab = $request->input('tab', 'semua');
        $periode = $request->input('periode', '30_days');

        $params = $isAdmin ? [] : ['user_id' => $user->id];

        $resResponse = $this->http()->get($this->apiUrl() . '/reservasi', $params);
        $pesResponse = $this->http()->get($this->apiUrl() . '/pesanans', $params);

        $allReservasis = collect(json_decode(json_encode($resResponse->successful() ? ($resResponse->json('data') ?? []) : [])))
            ->map(function ($r) {
                $r->tanggal = isset($r->tanggal) ? Carbon::parse($r->tanggal) : Carbon::today();
                $r->created_at = isset($r->created_at) ? Carbon::parse($r->created_at) : Carbon::now();
                return $r;
            });

        $allPesanans = collect(json_decode(json_encode($pesResponse->successful() ? ($pesResponse->json('data') ?? []) : [])))
            ->map(function ($p) {
                $p->created_at = isset($p->created_at) ? Carbon::parse($p->created_at) : Carbon::now();
                return $p;
            });

        // Statistik keseluruhan
        $totalReservasi = $allReservasis->count();
        $pesananSelesai = $allPesanans->where('status', 'selesai')->count();
        $totalDibatalkan = $allReservasis->where('status', 'dibatalkan')->count()
            + $allPesanans->where('status', 'dibatalkan')->count();

        // Filter periode
        if ($periode !== 'semua') {
            $dateLimit = match ($periode) {
                '30_days'  => Carbon::now()->subDays(30),
                '6_months' => Carbon::now()->subMonths(6),
                '1_year'   => Carbon::now()->subYear(),
                default    => Carbon::now()->subDays(30),
            };

            $reservasis = $allReservasis->filter(fn ($r) => $r->created_at->gte($dateLimit));
            $pesanans = $allPesanans->filter(fn ($p) => $p->created_at->gte($dateLimit));
        } else {
            $reservasis = $allReservasis;
            $pesanans = $allPesanans;
        }

        $activities = collect();

        if ($tab === 'semua' || $tab === 'reservasi' || $tab === 'dibatalkan') {
            foreach ($reservasis as $r) {
                if ($tab === 'dibatalkan' && $r->status !== 'dibatalkan') {
                    continue;
                }
                $namaTamu = $isAdmin && isset($r->user->nama) ? ' (' . $r->user->nama . ')' : '';
                $activities->push((object) [
                    'id'         => $r->id,
                    'tipe'       => 'reservasi',
                    'judul'      => 'Reservasi Meja #' . ($r->meja->nomor_meja ?? 'N/A') . $namaTamu,
                    'deskripsi'  => 'Tanggal: ' . $r->tanggal->format('d M Y') . ' Jam: ' . substr($r->jam, 0, 5) . ' • ' . $r->jumlah_tamu . ' Tamu',
                    'status'     => $r->status,
                    'created_at' => $r->created_at,
                    'url'        => $isAdmin ? route('admin.reservasi.index') : route('reservasi.show', $r->id),
                ]);
            }
        }

        if ($tab === 'semua' || $tab === 'pesan' || $tab === 'dibatalkan') {
            foreach ($pesanans as $p) {
                if ($tab === 'dibatalkan' && $p->status !== 'dibatalkan') {
                    continue;
                }
                $namaPemesan = $isAdmin && isset($p->user->nama) ? ' (' . $p->user->nama . ')' : '';
                $activities->push((object) [
                    'id'         => $p->id,
                    'tipe'       => 'pesan',
                    'judul'      => 'Pemesanan Makanan #' . $p->id . $namaPemesan,
                    'deskripsi'  => 'Total: Rp' . number_format($p->total_harga, 0, ',', '.') . ' • Tipe: ' . ($p->tipe === 'dine_in' ? 'Dine In' : 'Delivery'),
                    'status'     => $p->status,
                    'created_at' => $p->created_at,
                    'url'        => $isAdmin ? route('admin.pesanan.index') : route('pesan.show', $p->id),
                ]);
            }
        }

        $sortedActivities = $activities->sortByDesc('created_at')->values();

        $page = $request->input('page', 1);
        $perPage = 10;
        $paginatedItems = $sortedActivities->slice(($page - 1) * $perPage, $perPage)->all();

        $paginatedActivities = new LengthAwarePaginator(
            $paginatedItems,
            $sortedActivities->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('riwayat.index', compact(
            'paginatedActivities',
            'totalReservasi',
            'pesananSelesai',
            'totalDibatalkan',
            'tab',
            'periode'
        ));
    }
}