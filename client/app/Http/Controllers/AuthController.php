<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AuthController extends Controller
{
    private function apiUrl(): string
    {
        return rtrim(env('API_BASE_URL', 'http://127.0.0.1:8000/api/v1'), '/');
    }

    public function showLogin()
    {
        if (session()->has('api_user')) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'login'    => 'required|string',
            'password' => 'required|string',
        ]);

        try {
            $response = Http::timeout(10)->acceptJson()->post($this->apiUrl() . '/login', [
                'login'    => $request->input('login'),
                'password' => $request->input('password'),
            ]);
        } catch (\Exception $e) {
            return back()->withErrors([
                'login' => 'Tidak dapat terhubung ke server API (' . $this->apiUrl() . '). Pastikan server port 8000 aktif.',
            ])->onlyInput('login');
        }

        if ($response->failed() || !$response->json('success')) {
            return back()->withErrors([
                'login' => $response->json('message') ?? 'Kredensial yang diberikan tidak cocok dengan data kami.',
            ])->onlyInput('login');
        }

        $payload = $response->json('data');

        $request->session()->regenerate();
        session([
            'api_user'  => $payload['user'],
            'api_token' => $payload['token'] ?? null,
        ]);

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Selamat datang kembali di Lumière Dining!');
    }

    public function showRegister()
    {
        if (session()->has('api_user')) {
            return redirect()->route('dashboard');
        }
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'nama'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255',
            'no_hp'    => 'required|string|max:20',
            'password' => 'required|string|min:8|confirmed',
            'terms'    => 'accepted',
        ]);

        try {
            $response = Http::timeout(10)->acceptJson()->post($this->apiUrl() . '/register', [
                'nama'                  => $request->nama,
                'email'                 => $request->email,
                'no_hp'                 => $request->no_hp,
                'password'              => $request->password,
                'password_confirmation' => $request->password_confirmation,
            ]);
        } catch (\Exception $e) {
            return back()->with('error', 'Tidak dapat terhubung ke server API.')->withInput();
        }

        if ($response->failed() || !$response->json('success')) {
            $errors = $response->json('data');
            if (is_array($errors)) {
                return back()->withErrors($errors)->withInput();
            }
            return back()->with('error', 'Terjadi kesalahan saat pendaftaran: ' . ($response->json('message') ?? 'Server error'))->withInput();
        }

        $payload = $response->json('data');

        $request->session()->regenerate();
        session([
            'api_user'  => $payload['user'],
            'api_token' => $payload['token'] ?? null,
        ]);

        return redirect()->route('dashboard')
            ->with('success', 'Registrasi berhasil! Selamat datang di Lumière Dining.');
    }

    public function logout(Request $request)
    {
        $userId = session('api_user.id');
        $token = session('api_token');

        if ($userId) {
            try {
                $http = Http::timeout(5)->acceptJson();
                if ($token) {
                    $http = $http->withToken($token);
                }
                $http->post($this->apiUrl() . '/logout', ['user_id' => $userId]);
            } catch (\Exception $e) {
                // Tetap lanjut hapus session client meski server API sedang mati
            }
        }

        $request->session()->forget(['api_user', 'api_token']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('success', 'Anda telah berhasil keluar.');
    }
}