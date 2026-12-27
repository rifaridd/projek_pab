<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $query = Menu::query();

        if ($request->filled('search')) {
            $query->where('nama_menu', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('kategori') && $request->kategori !== 'semua') {
            $query->where('kategori', $request->kategori);
        }

        if ($request->boolean('populer')) {
            $query->where('is_populer', true);
        }

        $menus = $query->get();
        return new PostResource(true, 'List Data Menu', $menus);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama_menu'  => 'required|string|max:255',
            'harga'      => 'required|numeric|min:0',
            'kategori'   => 'required|in:makanan_utama,appetizer,minuman,dessert',
            'deskripsi'  => 'required|string',
            'stok'       => 'required|integer|min:0',
            'is_populer' => 'nullable|boolean',
            'image_url'  => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi Gagal',
                'data'    => $validator->errors(),
            ], 422);
        }

        $menu = Menu::create($request->only([
            'nama_menu',
            'harga',
            'kategori',
            'deskripsi',
            'stok',
            'is_populer',
            'image_url',
        ]));

        return new PostResource(true, 'Data Menu Berhasil Disimpan', $menu);
    }

    public function show(int $id)
    {
        $menu = Menu::find($id);

        if (!$menu) {
            return response()->json([
                'success' => false,
                'message' => 'Data Menu Tidak Ditemukan',
                'data'    => null,
            ], 404);
        }

        return new PostResource(true, 'Detail Data Menu', $menu);
    }

    public function update(Request $request, int $id)
    {
        $menu = Menu::find($id);

        if (!$menu) {
            return response()->json([
                'success' => false,
                'message' => 'Data Menu Tidak Ditemukan',
                'data'    => null,
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nama_menu'  => 'sometimes|required|string|max:255',
            'harga'      => 'sometimes|required|numeric|min:0',
            'kategori'   => 'sometimes|required|in:makanan_utama,appetizer,minuman,dessert',
            'deskripsi'  => 'sometimes|required|string',
            'stok'       => 'sometimes|required|integer|min:0',
            'is_populer' => 'nullable|boolean',
            'image_url'  => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi Gagal',
                'data'    => $validator->errors(),
            ], 422);
        }

        $menu->update($request->only([
            'nama_menu',
            'harga',
            'kategori',
            'deskripsi',
            'stok',
            'is_populer',
            'image_url',
        ]));

        return new PostResource(true, 'Data Menu Berhasil Diubah', $menu);
    }

    public function destroy(int $id)
    {
        $menu = Menu::find($id);

        if (!$menu) {
            return response()->json([
                'success' => false,
                'message' => 'Data Menu Tidak Ditemukan',
                'data'    => null,
            ], 404);
        }

        $menu->delete();

        return new PostResource(true, 'Data Menu Berhasil Dihapus', null);
    }
}