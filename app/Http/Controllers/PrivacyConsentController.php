<?php

namespace App\Http\Controllers;

use App\Models\PrivacyConsent;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Persetujuan kebijakan privasi pada penggunaan pertama (dan setiap versi baru).
 */
class PrivacyConsentController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $version = (string) config('sapa.privacy_policy_version');

        $alreadyAccepted = PrivacyConsent::query()
            ->where('user_id', $request->user()->user_id)
            ->where('policy_version', $version)
            ->exists();

        if ($alreadyAccepted) {
            return redirect()->route('dashboard');
        }

        return view('privacy.consent', ['version' => $version]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'accepted' => ['accepted'],
        ]);

        $version = (string) config('sapa.privacy_policy_version');
        $user = $request->user();

        PrivacyConsent::firstOrCreate(
            ['user_id' => $user->user_id, 'policy_version' => $version],
            ['accepted_at' => now()],
        );

        AuditLogger::log('privacy.consent.accepted', $user, 'privacy_consents', $version);

        return redirect()
            ->route('dashboard')
            ->with('status', 'Terima kasih. Persetujuan privasi sudah disimpan.');
    }
}
