<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    public function index()
    {
        $users = User::all();
        return new PostResource(true, 'List Data User', $users);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users,email',
            'no_hp'    => 'required|string|max:20',
            'password' => 'required|string|min:6',
            'role'     => 'nullable|in:admin,customer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi Gagal',
                'data'    => $validator->errors(),
            ], 422);
        }

        $user = new User();
        $user->forceFill([
            'nama'     => $request->nama,
            'email'    => $request->email,
            'no_hp'    => $request->no_hp,
            'password' => Hash::make($request->password),
            'role'     => $request->input('role', 'customer'),
        ]);
        $user->save();

        return new PostResource(true, 'Data User Berhasil Disimpan', $user);
    }

    public function show(int $id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Data User Tidak Ditemukan',
                'data'    => null,
            ], 404);
        }

        return new PostResource(true, 'Detail Data User', $user);
    }

    public function update(Request $request, int $id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Data User Tidak Ditemukan',
                'data'    => null,
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nama'     => 'sometimes|required|string|max:255',
            'email'    => 'sometimes|required|string|email|max:255|unique:users,email,' . $id,
            'no_hp'    => 'sometimes|required|string|max:20',
            'password' => 'sometimes|nullable|string|min:6',
            'role'     => 'sometimes|in:admin,customer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi Gagal',
                'data'    => $validator->errors(),
            ], 422);
        }

        $updateData = [];

        if ($request->filled('nama')) {
            $updateData['nama'] = $request->nama;
        }
        if ($request->filled('email')) {
            $updateData['email'] = $request->email;
        }
        if ($request->filled('no_hp')) {
            $updateData['no_hp'] = $request->no_hp;
        }
        if ($request->filled('role')) {
            $updateData['role'] = $request->role;
        }
        if ($request->filled('password')) {
            $updateData['password'] = Hash::make($request->password);
        }

        $user->forceFill($updateData)->save();

        return new PostResource(true, 'Data User Berhasil Diubah', $user);
    }

    public function destroy(int $id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Data User Tidak Ditemukan',
                'data'    => null,
            ], 404);
        }

        $user->delete();

        return new PostResource(true, 'Data User Berhasil Dihapus', null);
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'login'    => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi Gagal',
                'data'    => $validator->errors(),
            ], 422);
        }

        $login = $request->input('login');
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'no_hp';
        $user = User::where($field, $login)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kredensial yang diberikan tidak cocok dengan data kami.',
                'data'    => null,
            ], 401);
        }

        $token = null;
        if (method_exists($user, 'createToken') && Schema::hasTable('personal_access_tokens')) {
            $token = $user->createToken('lumiere-client')->plainTextToken;
        }

        AuditLog::create([
            'user_id'    => $user->id,
            'aksi'       => 'Login',
            'keterangan' => 'User berhasil login ke sistem',
        ]);

        return new PostResource(true, 'Login Berhasil', [
            'user'  => $user,
            'token' => $token,
        ]);
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users,email',
            'no_hp'    => 'required|string|max:20',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi Gagal',
                'data'    => $validator->errors(),
            ], 422);
        }

        $user = new User();
        $user->forceFill([
            'nama'     => $request->nama,
            'email'    => $request->email,
            'no_hp'    => $request->no_hp,
            'password' => Hash::make($request->password),
            'role'     => 'customer',
        ]);
        $user->save();

        $token = null;
        if (method_exists($user, 'createToken') && Schema::hasTable('personal_access_tokens')) {
            $token = $user->createToken('lumiere-client')->plainTextToken;
        }

        AuditLog::create([
            'user_id'    => $user->id,
            'aksi'       => 'Registrasi',
            'keterangan' => 'User baru berhasil mendaftar',
        ]);

        return new PostResource(true, 'Registrasi Berhasil', [
            'user'  => $user,
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $userId = $request->input('user_id') ?? optional($request->user())->id;

        if ($userId) {
            AuditLog::create([
                'user_id'    => $userId,
                'aksi'       => 'Logout',
                'keterangan' => 'User keluar dari sistem',
            ]);
        }

        if ($request->user() && method_exists($request->user(), 'currentAccessToken') && $request->user()->currentAccessToken()) {
            $request->user()->currentAccessToken()->delete();
        }

        return new PostResource(true, 'Logout Berhasil', null);
    }
}