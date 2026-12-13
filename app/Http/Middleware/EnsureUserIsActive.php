<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pastikan akun pengguna yang sedang login masih berstatus aktif.
 * Jika akun dinonaktifkan oleh Koordinator saat sesi masih berjalan,
 * sesi langsung diputus dan pengguna diarahkan ke halaman login.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && !(Auth::user()->is_active ?? true)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Akun Anda telah dinonaktifkan. Hubungi Koordinator Magang.',
                ], 403);
            }

            return redirect()->route('login')
                ->with('error', 'Akun Anda telah dinonaktifkan. Hubungi Koordinator Magang.');
        }

        return $next($request);
    }
}
