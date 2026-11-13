<?php

namespace App\Http\Middleware;

use App\Models\PrivacyConsent;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Persetujuan kebijakan privasi wajib sebelum memakai aplikasi.
 *
 * Versi kebijakan diambil dari config('sapa.privacy_policy_version'); perubahan
 * versi memaksa persetujuan ulang.
 */
class EnsurePrivacyConsented
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $accepted = PrivacyConsent::query()
            ->where('user_id', $user->user_id)
            ->where('policy_version', config('sapa.privacy_policy_version'))
            ->exists();

        if (! $accepted && ! $request->routeIs('privacy.*') && ! $request->routeIs('logout')) {
            return redirect()->route('privacy.show');
        }

        return $next($request);
    }
}
