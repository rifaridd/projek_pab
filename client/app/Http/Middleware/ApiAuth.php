<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ApiAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!session()->has('api_user')) {
            return redirect()->route('login');
        }

        $userData = session('api_user');

        if (!is_array($userData) || empty($userData['id'])) {
            session()->forget(['api_user', 'api_token']);
            return redirect()->route('login');
        }

        // Isi Auth::user() di memori tanpa query ke MySQL
        $user = new User();
        $user->forceFill($userData);
        $user->exists = true;

        Auth::setUser($user);

        return $next($request);
    }
}