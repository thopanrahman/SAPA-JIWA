<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OnboardingController extends Controller
{
    /**
     * Tandai panduan interaktif telah selesai atau dilewati agar tidak muncul
     * otomatis pada login berikutnya. Pengguna tetap bisa membukanya ulang kapan saja.
     */
    public function complete(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if ($user !== null && $user->onboarding_completed_at === null) {
            $user->forceFill([
                'onboarding_completed_at' => now(),
            ])->save();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'completed' => true,
            ]);
        }

        return back();
    }
}
