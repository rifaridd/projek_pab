<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\AuditLog;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\PesananItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PesananController extends Controller
{
    public function index(Request $request)
    {
        $query = Pesanan::with(['user', 'pesananItems.menu'])->latest();

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        return new PostResource(true, 'List Data Pesanan', $query->get());
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id'           => 'required|exists:users,id',
            'total_harga'       => 'required_without:items|numeric|min:0',
            'status'            => 'nullable|in:diproses,dikirim,selesai,dibatalkan',
            'metode_pembayaran' => 'nullable|in:qris,transfer,cash',
            'tipe'              => 'nullable|in:dine_in,delivery',
            'nama_penerima'     => 'nullable|required_if:tipe,delivery|string|max:255',
            'alamat_penerima'   => 'nullable|required_if:tipe,delivery|string',
            'catatan'           => 'nullable|string',
            'promo_code'        => 'nullable|string',
            'items'             => 'nullable|array|min:1',
            'items.*.menu_id'   => 'required_with:items|exists:menus,id',
            'items.*.jumlah'    => 'required_with:items|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi Gagal',
                'data'    => $validator->errors(),
            ], 422);
        }

        try {
            $pesanan = DB::transaction(function () use ($request) {
                $tipe = $request->input('tipe', 'dine_in');
                $metode = $request->input('metode_pembayaran', 'cash');
                $status = $request->input('status', 'diproses');

                // Alur checkout lengkap dari Client (dengan array items)
                if ($request->has('items') && is_array($request->items) && count($request->items) > 0) {
                    $subtotal = 0;
                    $itemsToCreate = [];

                    foreach ($request->items as $item) {
                        $menu = Menu::findOrFail($item['menu_id']);

                        if ($menu->stok < $item['jumlah']) {
                            throw new \Exception('Stok untuk menu "' . $menu->nama_menu . '" tidak mencukupi. Tersisa: ' . $menu->stok);
                        }

                        $itemSubtotal = $menu->harga * $item['jumlah'];
                        $subtotal += $itemSubtotal;

                        $itemsToCreate[] = [
                            'menu_id'      => $menu->id,
                            'jumlah'       => $item['jumlah'],
                            'harga_satuan' => $menu->harga,
                            'subtotal'     => $itemSubtotal,
                            'menu'         => $menu,
                        ];
                    }

                    $diskon = 0;
                    if ($request->filled('promo_code') && strtoupper($request->promo_code) === 'LUMIERE10') {
                        $diskon = $subtotal * 0.10;
                    }

                    $totalHarga = $subtotal - $diskon;

                    $pesanan = Pesanan::create([
                        'user_id'           => $request->user_id,
                        'total_harga'       => $totalHarga,
                        'status'            => $status,
                        'metode_pembayaran' => $metode,
                        'tipe'              => $tipe,
                        'nama_penerima'     => $tipe === 'delivery' ? $request->nama_penerima : null,
                        'alamat_penerima'   => $tipe === 'delivery' ? $request->alamat_penerima : null,
                        'catatan'           => $request->catatan,
                    ]);

                    foreach ($itemsToCreate as $itemData) {
                        PesananItem::create([
                            'pesanan_id'   => $pesanan->id,
                            'menu_id'      => $itemData['menu_id'],
                            'jumlah'       => $itemData['jumlah'],
                            'harga_satuan' => $itemData['harga_satuan'],
                            'subtotal'     => $itemData['subtotal'],
                        ]);

                        $itemData['menu']->decrement('stok', $itemData['jumlah']);
                    }
                } else {
                    // Alur ringkas untuk tes langsung dari Postman
                    $totalHarga = $request->total_harga;

                    $pesanan = Pesanan::create([
                        'user_id'           => $request->user_id,
                        'total_harga'       => $totalHarga,
                        'status'            => $status,
                        'metode_pembayaran' => $metode,
                        'tipe'              => $tipe,
                        'nama_penerima'     => $tipe === 'delivery' ? $request->nama_penerima : null,
                        'alamat_penerima'   => $tipe === 'delivery' ? $request->alamat_penerima : null,
                        'catatan'           => $request->catatan,
                    ]);
                }

                AuditLog::create([
                    'user_id'    => $request->input('actor_id', $request->user_id),
                    'aksi'       => 'Pemesanan Makanan',
                    'keterangan' => 'Membuat pesanan makanan #' . $pesanan->id . ' dengan total Rp' . number_format($totalHarga, 0, ',', '.'),
                ]);

                return $pesanan;
            });

            return new PostResource(true, 'Data Pesanan Berhasil Disimpan', $pesanan->load(['user', 'pesananItems.menu']));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'data'    => null,
            ], 422);
        }
    }

    public function show(int $id)
    {
        $pesanan = Pesanan::with(['user', 'pesananItems.menu'])->find($id);

        if (!$pesanan) {
            return response()->json([
                'success' => false,
                'message' => 'Data Pesanan Tidak Ditemukan',
                'data'    => null,
            ], 404);
        }

        return new PostResource(true, 'Detail Data Pesanan', $pesanan);
    }

    public function update(Request $request, int $id)
    {
        $pesanan = Pesanan::find($id);

        if (!$pesanan) {
            return response()->json([
                'success' => false,
                'message' => 'Data Pesanan Tidak Ditemukan',
                'data'    => null,
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'user_id'           => 'sometimes|required|exists:users,id',
            'total_harga'       => 'sometimes|required|numeric|min:0',
            'status'            => 'sometimes|required|in:diproses,dikirim,selesai,dibatalkan',
            'metode_pembayaran' => 'sometimes|required|in:qris,transfer,cash',
            'tipe'              => 'sometimes|required|in:dine_in,delivery',
            'nama_penerima'     => 'nullable|string|max:255',
            'alamat_penerima'   => 'nullable|string',
            'catatan'           => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi Gagal',
                'data'    => $validator->errors(),
            ], 422);
        }

        $pesanan->update($request->only([
            'user_id',
            'total_harga',
            'status',
            'metode_pembayaran',
            'tipe',
            'nama_penerima',
            'alamat_penerima',
            'catatan',
        ]));

        if ($request->filled('status')) {
            $labelStatus = match ($pesanan->status) {
                'dikirim'    => $pesanan->tipe === 'delivery' ? 'Dikirim Kurir' : 'Disajikan ke Meja',
                'selesai'    => 'Selesai',
                'dibatalkan' => 'Dibatalkan',
                default      => 'Diproses',
            };

            AuditLog::create([
                'user_id'    => $request->input('actor_id', $pesanan->user_id),
                'aksi'       => 'Update Status Pesanan',
                'keterangan' => 'Admin mengubah status pesanan #' . $pesanan->id . ' menjadi ' . $labelStatus,
            ]);
        }

        return new PostResource(true, 'Data Pesanan Berhasil Diubah', $pesanan->fresh(['user', 'pesananItems.menu']));
    }

    public function destroy(int $id)
    {
        $pesanan = Pesanan::find($id);

        if (!$pesanan) {
            return response()->json([
                'success' => false,
                'message' => 'Data Pesanan Tidak Ditemukan',
                'data'    => null,
            ], 404);
        }

        $pesanan->delete();

        return new PostResource(true, 'Data Pesanan Berhasil Dihapus', null);
    }
}