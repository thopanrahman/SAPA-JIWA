<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Session idle 30 menit dan batas umur absolut per role (PRD/design).
 *
 * Nilai idle mengikuti config('session.lifetime'); batas absolut diambil dari
 * config('sapa.session_absolute_lifetime').
 */
class EnforceSessionTimeout
{
    private const LAST_ACTIVITY = 'auth.last_activity';

    private const LOGIN_AT = 'auth.login_at';

    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $session = $request->session();
        $now = now();

        // Sesi lama tanpa penanda: anggap baru dimulai sekarang.
        if (! $session->has(self::LOGIN_AT)) {
            $session->put(self::LOGIN_AT, $now->getTimestamp());
        }

        $lastActivity = $session->get(self::LAST_ACTIVITY);
        $loginAt = (int) $session->get(self::LOGIN_AT);

        $idleMinutes = (int) config('session.lifetime', 30);
        $absoluteMinutes = (int) (config('sapa.session_absolute_lifetime.'.Auth::user()->role) ?? 720);

        $idleExpired = $lastActivity !== null
            && $now->getTimestamp() - (int) $lastActivity >= $idleMinutes * 60;

        $absoluteExpired = $now->getTimestamp() - $loginAt >= $absoluteMinutes * 60;

        if ($idleExpired || $absoluteExpired) {
            $reason = $idleExpired ? 'idle' : 'absolute';
            $message = $reason === 'idle'
                ? 'Sesi berakhir karena tidak ada aktivitas. Silakan masuk kembali.'
                : 'Sesi berakhir karena mencapai batas waktu maksimum. Silakan masuk kembali.';

            Auth::logout();
            $session->invalidate();
            $session->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 401);
            }

            return redirect()
                ->route('login')
                ->with('status', $message);
        }

        $session->put(self::LAST_ACTIVITY, $now->getTimestamp());

        return $next($request);
    }
}
