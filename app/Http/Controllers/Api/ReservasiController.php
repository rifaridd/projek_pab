<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\AuditLog;
use App\Models\Meja;
use App\Models\Reservasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ReservasiController extends Controller
{
    public function index(Request $request)
    {
        $query = Reservasi::with(['user', 'meja'])->latest();

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        return new PostResource(true, 'List Data Reservasi', $query->get());
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id'       => 'required|exists:users,id',
            'meja_id'       => 'required|exists:mejas,id',
            'tanggal'       => 'required|date',
            'jam'           => 'required|string',
            'jumlah_tamu'   => 'required|integer|min:1',
            'catatan'       => 'nullable|string',
            'status'        => 'nullable|in:menunggu,dikonfirmasi,dibatalkan,selesai',
            'biaya_deposit' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi Gagal',
                'data'    => $validator->errors(),
            ], 422);
        }

        try {
            $reservasi = DB::transaction(function () use ($request) {
                $meja = Meja::findOrFail($request->meja_id);

                if ($meja->status !== 'tersedia') {
                    throw new \Exception('Meja #' . $meja->nomor_meja . ' saat ini sedang tidak tersedia.');
                }

                $status = $request->input('status', 'dikonfirmasi');

                $reservasi = Reservasi::create([
                    'user_id'       => $request->user_id,
                    'meja_id'       => $request->meja_id,
                    'tanggal'       => $request->tanggal,
                    'jam'           => $request->jam,
                    'jumlah_tamu'   => $request->jumlah_tamu,
                    'catatan'       => $request->catatan,
                    'status'        => $status,
                    'biaya_deposit' => $request->input('biaya_deposit', 50000.00),
                ]);

                if (in_array($status, ['menunggu', 'dikonfirmasi'])) {
                    $meja->update(['status' => 'terisi']);
                }

                AuditLog::create([
                    'user_id'    => $request->input('actor_id', $request->user_id),
                    'aksi'       => 'Reservasi Meja',
                    'keterangan' => 'Membuat reservasi Meja #' . $meja->nomor_meja . ' (' . ucfirst($meja->area) . ') untuk tanggal ' . $request->tanggal . ' jam ' . $request->jam,
                ]);

                return $reservasi;
            });

            return new PostResource(true, 'Data Reservasi Berhasil Disimpan', $reservasi->load(['user', 'meja']));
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
        $reservasi = Reservasi::with(['user', 'meja'])->find($id);

        if (!$reservasi) {
            return response()->json([
                'success' => false,
                'message' => 'Data Reservasi Tidak Ditemukan',
                'data'    => null,
            ], 404);
        }

        return new PostResource(true, 'Detail Data Reservasi', $reservasi);
    }

    public function update(Request $request, int $id)
    {
        $reservasi = Reservasi::with('meja')->find($id);

        if (!$reservasi) {
            return response()->json([
                'success' => false,
                'message' => 'Data Reservasi Tidak Ditemukan',
                'data'    => null,
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'user_id'       => 'sometimes|required|exists:users,id',
            'meja_id'       => 'sometimes|required|exists:mejas,id',
            'tanggal'       => 'sometimes|required|date',
            'jam'           => 'sometimes|required|string',
            'jumlah_tamu'   => 'sometimes|required|integer|min:1',
            'catatan'       => 'nullable|string',
            'status'        => 'sometimes|required|in:menunggu,dikonfirmasi,dibatalkan,selesai',
            'biaya_deposit' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi Gagal',
                'data'    => $validator->errors(),
            ], 422);
        }

        DB::transaction(function () use ($request, $reservasi) {
            $reservasi->update($request->only([
                'user_id',
                'meja_id',
                'tanggal',
                'jam',
                'jumlah_tamu',
                'catatan',
                'status',
                'biaya_deposit',
            ]));

            $reservasi->refresh();
            $meja = $reservasi->meja;

            if ($meja && $request->filled('status')) {
                if (in_array($reservasi->status, ['selesai', 'dibatalkan'])) {
                    $meja->update(['status' => 'tersedia']);
                } elseif ($reservasi->status === 'dikonfirmasi') {
                    $meja->update(['status' => 'terisi']);
                }
            }

            if ($request->filled('status')) {
                $aksi = $request->input('aksi', 'Update Status Reservasi');
                $tanggalStr = Carbon::parse($reservasi->tanggal)->format('Y-m-d');
                $keterangan = $aksi === 'Pembatalan Reservasi'
                    ? 'Membatalkan reservasi Meja #' . ($meja ? $meja->nomor_meja : 'N/A') . ' tanggal ' . $tanggalStr
                    : 'Admin mengubah status Reservasi #' . $reservasi->id . ' menjadi ' . strtoupper($reservasi->status);

                AuditLog::create([
                    'user_id'    => $request->input('actor_id', $reservasi->user_id),
                    'aksi'       => $aksi,
                    'keterangan' => $keterangan,
                ]);
            }
        });

        return new PostResource(true, 'Data Reservasi Berhasil Diubah', $reservasi->fresh(['user', 'meja']));
    }

    public function destroy(int $id)
    {
        $reservasi = Reservasi::with('meja')->find($id);

        if (!$reservasi) {
            return response()->json([
                'success' => false,
                'message' => 'Data Reservasi Tidak Ditemukan',
                'data'    => null,
            ], 404);
        }

        DB::transaction(function () use ($reservasi) {
            if ($reservasi->meja) {
                $reservasi->meja->update(['status' => 'tersedia']);
            }
            $reservasi->delete();
        });

        return new PostResource(true, 'Data Reservasi Berhasil Dihapus', null);
    }
}