<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class ReservasiController extends Controller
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

    private function hydrateReservasi($item)
    {
        if (!$item) {
            return null;
        }
        $obj = json_decode(json_encode($item));
        $obj->tanggal = isset($obj->tanggal) ? Carbon::parse($obj->tanggal) : Carbon::today();
        $obj->created_at = isset($obj->created_at) ? Carbon::parse($obj->created_at) : Carbon::now();
        return $obj;
    }

    public function index()
    {
        $response = $this->http()->get($this->apiUrl() . '/mejas');
        $mejas = collect(json_decode(json_encode($response->successful() ? ($response->json('data') ?? []) : [])));

        return view('reservasi.index', compact('mejas'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tanggal'     => 'required|date',
            'jam'         => 'required|string',
            'meja_id'     => 'required|integer',
            'jumlah_tamu' => 'required|integer|min:1',
            'catatan'     => 'nullable|string',
        ]);

        try {
            $response = $this->http()->post($this->apiUrl() . '/reservasi', [
                'user_id'       => Auth::id(),
                'actor_id'      => Auth::id(),
                'meja_id'       => (int) $request->meja_id,
                'tanggal'       => $request->tanggal,
                'jam'           => $request->jam,
                'jumlah_tamu'   => (int) $request->jumlah_tamu,
                'catatan'       => $request->catatan,
                'status'        => 'dikonfirmasi',
                'biaya_deposit' => 50000.00,
            ]);

            if ($response->failed() || !$response->json('success')) {
                return back()->with('error', 'Gagal membuat reservasi: ' . ($response->json('message') ?? 'Terjadi kesalahan.'))->withInput();
            }

            return redirect()->route('dashboard')->with('success', 'Reservasi meja Anda berhasil dikonfirmasi!');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal terhubung ke server API: ' . $e->getMessage())->withInput();
        }
    }

    public function show($id)
    {
        $response = $this->http()->get($this->apiUrl() . '/reservasi/' . $id);

        if ($response->failed() || !$response->json('data')) {
            abort(404, 'Reservasi tidak ditemukan.');
        }

        $reservasi = $this->hydrateReservasi($response->json('data'));

        if (Auth::user()->role !== 'admin' && (int) $reservasi->user_id !== (int) Auth::id()) {
            abort(403, 'Akses ditolak.');
        }

        return view('reservasi.show', compact('reservasi'));
    }

    public function destroy($id)
    {
        try {
            $cek = $this->http()->get($this->apiUrl() . '/reservasi/' . $id);
            if ($cek->failed() || !$cek->json('data')) {
                return back()->with('error', 'Data reservasi tidak ditemukan.');
            }

            $data = $cek->json('data');
            if (Auth::user()->role !== 'admin' && (int) $data['user_id'] !== (int) Auth::id()) {
                abort(403, 'Akses ditolak.');
            }

            $response = $this->http()->patch($this->apiUrl() . '/reservasi/' . $id, [
                'status'   => 'dibatalkan',
                'actor_id' => Auth::id(),
                'aksi'     => 'Pembatalan Reservasi',
            ]);

            if ($response->failed() || !$response->json('success')) {
                return back()->with('error', 'Gagal membatalkan reservasi: ' . ($response->json('message') ?? 'Server error'));
            }

            return redirect()->route('riwayat')->with('success', 'Reservasi berhasil dibatalkan.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal membatalkan reservasi: ' . $e->getMessage());
        }
    }

    // ==========================================
    // METHOD KHUSUS ADMIN: RESERVASI & MEJA
    // ==========================================
    public function adminIndex()
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Akses ditolak. Halaman ini khusus Admin.');
        }

        $resResponse = $this->http()->get($this->apiUrl() . '/reservasi');
        $mejaResponse = $this->http()->get($this->apiUrl() . '/mejas');

        $reservasis = collect($resResponse->successful() ? ($resResponse->json('data') ?? []) : [])
            ->map(fn($item) => $this->hydrateReservasi($item))
            ->sortByDesc('created_at')
            ->values();

        $mejas = collect(json_decode(json_encode($mejaResponse->successful() ? ($mejaResponse->json('data') ?? []) : [])))
            ->sortBy('nomor_meja')
            ->values();

        return view('admin.reservasi', compact('reservasis', 'mejas'));
    }

    public function updateStatus(Request $request, $id)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Akses ditolak.');
        }

        $request->validate([
            'status' => 'required|in:menunggu,dikonfirmasi,selesai,dibatalkan',
        ]);

        $response = $this->http()->patch($this->apiUrl() . '/reservasi/' . $id, [
            'status'   => $request->status,
            'actor_id' => Auth::id(),
        ]);

        if ($response->failed() || !$response->json('success')) {
            return back()->with('error', 'Gagal memperbarui status reservasi: ' . ($response->json('message') ?? 'Server error'));
        }

        return back()->with('success', 'Status reservasi #' . $id . ' berhasil diperbarui menjadi ' . strtoupper($request->status) . '!');
    }

    public function updateMejaStatus(Request $request, $id)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Akses ditolak.');
        }

        $request->validate([
            'status' => 'required|in:tersedia,terisi,maintenance',
        ]);

        $response = $this->http()->patch($this->apiUrl() . '/mejas/' . $id, [
            'status'   => $request->status,
            'actor_id' => Auth::id(),
        ]);

        if ($response->failed() || !$response->json('success')) {
            return back()->with('error', 'Gagal memperbarui status meja: ' . ($response->json('message') ?? 'Server error'));
        }

        $nomorMeja = $response->json('data.nomor_meja') ?? $id;

        return back()->with('success', 'Status Meja #' . $nomorMeja . ' diubah menjadi ' . strtoupper($request->status) . '.');
    }
}
