<?php

namespace App\Http\Controllers;

use App\Models\Reservasi;
use App\Models\Meja;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReservasiController extends Controller
{
    public function index()
    {
        $mejas = Meja::all();
        return view('reservasi.index', compact('mejas'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'jam' => 'required|string',
            'meja_id' => 'required|exists:mejas,id',
            'jumlah_tamu' => 'required|integer|min:1',
            'catatan' => 'nullable|string',
        ]);

        try {
            DB::transaction(function () use ($request) {
                $meja = Meja::findOrFail($request->meja_id);
                if ($meja->status !== 'tersedia') {
                    throw new \Exception('Meja #' . $meja->nomor_meja . ' saat ini sedang tidak tersedia.');
                }

                // Create reservation
                Reservasi::create([
                    'user_id' => Auth::id(),
                    'meja_id' => $request->meja_id,
                    'tanggal' => $request->tanggal,
                    'jam' => $request->jam,
                    'jumlah_tamu' => $request->jumlah_tamu,
                    'catatan' => $request->catatan,
                    'status' => 'dikonfirmasi',
                    'biaya_deposit' => 50000.00,
                ]);

                // Update table status to terisi
                $meja->update(['status' => 'terisi']);

                // Log to AuditLog
                AuditLog::create([
                    'user_id' => Auth::id(),
                    'aksi' => 'Reservasi Meja',
                    'keterangan' => 'Membuat reservasi Meja #' . $meja->nomor_meja . ' (' . ucfirst($meja->area) . ') untuk tanggal ' . $request->tanggal . ' jam ' . $request->jam,
                ]);
            });

            return redirect()->route('dashboard')->with('success', 'Reservasi meja Anda berhasil dikonfirmasi!');

        } catch (\Exception $e) {
            return back()->with('error', 'Gagal membuat reservasi: ' . $e->getMessage())->withInput();
        }
    }

    public function show($id)
    {
        $reservasi = Reservasi::with('meja')->where('user_id', Auth::id())->findOrFail($id);
        return view('reservasi.show', compact('reservasi'));
    }

    public function destroy($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $reservasi = Reservasi::where('user_id', Auth::id())->findOrFail($id);
                
                // Update table status back to tersedia
                $meja = $reservasi->meja;
                if ($meja) {
                    $meja->update(['status' => 'tersedia']);
                }

                // Update reservation status to dibatalkan
                $reservasi->update(['status' => 'dibatalkan']);

                // Log to AuditLog
                AuditLog::create([
                    'user_id' => Auth::id(),
                    'aksi' => 'Pembatalan Reservasi',
                    'keterangan' => 'Membatalkan reservasi Meja #' . ($meja ? $meja->nomor_meja : 'N/A') . ' tanggal ' . $reservasi->tanggal->format('Y-m-d'),
                ]);
            });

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

        $reservasis = Reservasi::with(['user', 'meja'])->latest()->get();
        $mejas = Meja::orderBy('nomor_meja')->get();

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

        DB::transaction(function () use ($request, $id) {
            $reservasi = Reservasi::with('meja')->findOrFail($id);
            $reservasi->update(['status' => $request->status]);

            // Jika reservasi selesai atau dibatalkan, otomatis kosongkan meja kembali
            if (in_array($request->status, ['selesai', 'dibatalkan']) && $reservasi->meja) {
                $reservasi->meja->update(['status' => 'tersedia']);
            } elseif ($request->status === 'dikonfirmasi' && $reservasi->meja) {
                $reservasi->meja->update(['status' => 'terisi']);
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'aksi' => 'Update Status Reservasi',
                'keterangan' => 'Admin mengubah status Reservasi #' . $reservasi->id . ' menjadi ' . strtoupper($request->status),
            ]);
        });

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

        $meja = Meja::findOrFail($id);
        $meja->update(['status' => $request->status]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'Update Status Meja',
            'keterangan' => 'Admin mengubah status Meja #' . $meja->nomor_meja . ' menjadi ' . strtoupper($request->status),
        ]);

        return back()->with('success', 'Status Meja #' . $meja->nomor_meja . ' diubah menjadi ' . strtoupper($request->status) . '.');
    }
}