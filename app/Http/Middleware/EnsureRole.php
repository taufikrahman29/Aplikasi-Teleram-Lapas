<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Sesi login tidak ditemukan. Silakan masuk kembali.'], 401);
        }

        if ($user->status !== 'aktif') {
            return response()->json(['message' => 'Akun Anda tidak aktif. Hubungi Super Administrator.'], 403);
        }

        if (!empty($roles) && !in_array($user->role, $roles, true)) {
            return response()->json(['message' => 'Anda tidak memiliki hak akses untuk fitur ini.'], 403);
        }

        return $next($request);
    }
}

