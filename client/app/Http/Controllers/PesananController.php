<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class PesananController extends Controller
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

    private function hydratePesanan($item)
    {
        if (!$item) {
            return null;
        }
        $obj = json_decode(json_encode($item));
        $obj->created_at = isset($obj->created_at) ? Carbon::parse($obj->created_at) : Carbon::now();
        $obj->updated_at = isset($obj->updated_at) ? Carbon::parse($obj->updated_at) : Carbon::now();

        $rawItems = $obj->pesanan_items ?? $obj->pesananItems ?? [];
        $itemsCollection = collect($rawItems);
        $obj->pesananItems = $itemsCollection;
        $obj->pesanan_items = $itemsCollection;

        return $obj;
    }

    public function index(Request $request)
    {
        $params = array_filter([
            'search'   => $request->input('search'),
            'kategori' => ($request->filled('kategori') && $request->kategori !== 'semua') ? $request->kategori : null,
        ], fn ($v) => $v !== null && $v !== '');

        $response = $this->http()->get($this->apiUrl() . '/menus', $params);
        $menus = collect(json_decode(json_encode($response->successful() ? ($response->json('data') ?? []) : [])));

        return view('pesan.index', compact('menus'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tipe'              => 'required|in:dine_in,delivery',
            'metode_pembayaran' => 'required|in:qris,transfer,cash',
            'catatan'           => 'nullable|string',
            'nama_penerima'     => 'nullable|required_if:tipe,delivery|string|max:255',
            'alamat_penerima'   => 'nullable|required_if:tipe,delivery|string',
            'items'             => 'required|array|min:1',
            'items.*.menu_id'   => 'required|integer',
            'items.*.jumlah'    => 'required|integer|min:1',
            'promo_code'        => 'nullable|string',
        ]);

        try {
            $response = $this->http()->post($this->apiUrl() . '/pesanans', [
                'user_id'           => Auth::id(),
                'actor_id'          => Auth::id(),
                'tipe'              => $request->tipe,
                'metode_pembayaran' => $request->metode_pembayaran,
                'catatan'           => $request->catatan,
                'nama_penerima'     => $request->tipe === 'delivery' ? $request->nama_penerima : null,
                'alamat_penerima'   => $request->tipe === 'delivery' ? $request->alamat_penerima : null,
                'promo_code'        => $request->promo_code,
                'items'             => array_values($request->items),
            ]);

            if ($response->failed() || !$response->json('success')) {
                return back()->with('error', 'Gagal memproses pesanan: ' . ($response->json('message') ?? 'Terjadi kesalahan.'))->withInput();
            }

            $pesananId = $response->json('data.id');

            return redirect()->route('pesan.show', $pesananId)->with('success', 'Pesanan makanan Anda berhasil dikirim ke dapur!');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memproses pesanan: ' . $e->getMessage())->withInput();
        }
    }

    public function show($id)
    {
        $response = $this->http()->get($this->apiUrl() . '/pesanans/' . $id);

        if ($response->failed() || !$response->json('data')) {
            abort(404, 'Pesanan tidak ditemukan.');
        }

        $pesanan = $this->hydratePesanan($response->json('data'));

        if (Auth::user()->role !== 'admin' && (int) $pesanan->user_id !== (int) Auth::id()) {
            abort(403, 'Akses ditolak.');
        }

        return view('pesan.show', compact('pesanan'));
    }

    // ==========================================
    // METHOD KHUSUS ADMIN / KITCHEN
    // ==========================================
    public function adminIndex()
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Akses ditolak. Halaman ini khusus Admin / Kitchen.');
        }

        $response = $this->http()->get($this->apiUrl() . '/pesanans');
        $pesanans = collect($response->successful() ? ($response->json('data') ?? []) : [])
            ->map(fn ($item) => $this->hydratePesanan($item))
            ->sortByDesc('created_at')
            ->values();

        return view('admin.pesanan', compact('pesanans'));
    }

    public function updateStatus(Request $request, $id)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Akses ditolak.');
        }

        $request->validate([
            'status' => 'required|in:diproses,dikirim,selesai,dibatalkan',
        ]);

        $response = $this->http()->patch($this->apiUrl() . '/pesanans/' . $id, [
            'status'   => $request->status,
            'actor_id' => Auth::id(),
        ]);

        if ($response->failed() || !$response->json('success')) {
            return back()->with('error', 'Gagal memperbarui status pesanan: ' . ($response->json('message') ?? 'Server error'));
        }

        $tipe = $response->json('data.tipe') ?? 'dine_in';
        $labelStatus = match ($request->status) {
            'dikirim'    => $tipe === 'delivery' ? 'Dikirim Kurir' : 'Disajikan ke Meja',
            'selesai'    => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default      => 'Diproses',
        };

        return back()->with('success', 'Status pesanan #' . $id . ' berhasil diperbarui menjadi ' . $labelStatus . '!');
    }
}