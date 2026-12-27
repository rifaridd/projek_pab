<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\AuditLog;
use App\Models\Meja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MejaController extends Controller
{
    public function index()
    {
        $mejas = Meja::orderBy('nomor_meja')->get();
        return new PostResource(true, 'List Data Meja', $mejas);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nomor_meja' => 'required|integer',
            'kapasitas'  => 'required|integer|min:1',
            'area'       => 'required|in:indoor,outdoor,terrace',
            'status'     => 'nullable|in:tersedia,terisi,maintenance',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi Gagal',
                'data'    => $validator->errors(),
            ], 422);
        }

        $data = $request->only(['nomor_meja', 'kapasitas', 'area', 'status']);
        $data['status'] = $data['status'] ?? 'tersedia';

        $meja = Meja::create($data);

        return new PostResource(true, 'Data Meja Berhasil Disimpan', $meja);
    }

    public function show(int $id)
    {
        $meja = Meja::find($id);

        if (!$meja) {
            return response()->json([
                'success' => false,
                'message' => 'Data Meja Tidak Ditemukan',
                'data'    => null,
            ], 404);
        }

        return new PostResource(true, 'Detail Data Meja', $meja);
    }

    public function update(Request $request, int $id)
    {
        $meja = Meja::find($id);

        if (!$meja) {
            return response()->json([
                'success' => false,
                'message' => 'Data Meja Tidak Ditemukan',
                'data'    => null,
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nomor_meja' => 'sometimes|required|integer',
            'kapasitas'  => 'sometimes|required|integer|min:1',
            'area'       => 'sometimes|required|in:indoor,outdoor,terrace',
            'status'     => 'sometimes|required|in:tersedia,terisi,maintenance',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi Gagal',
                'data'    => $validator->errors(),
            ], 422);
        }

        $meja->update($request->only(['nomor_meja', 'kapasitas', 'area', 'status']));

        if ($request->filled('actor_id') && $request->filled('status')) {
            AuditLog::create([
                'user_id'    => $request->actor_id,
                'aksi'       => 'Update Status Meja',
                'keterangan' => 'Admin mengubah status Meja #' . $meja->nomor_meja . ' menjadi ' . strtoupper($meja->status),
            ]);
        }

        return new PostResource(true, 'Data Meja Berhasil Diubah', $meja);
    }

    public function destroy(int $id)
    {
        $meja = Meja::find($id);

        if (!$meja) {
            return response()->json([
                'success' => false,
                'message' => 'Data Meja Tidak Ditemukan',
                'data'    => null,
            ], 404);
        }

        $meja->delete();

        return new PostResource(true, 'Data Meja Berhasil Dihapus', null);
    }
}