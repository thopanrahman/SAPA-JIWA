<?php

namespace App\Support;

use App\Events\SystemAlertBroadcasted;
use App\Services\AlertSanitizer;
use App\Services\SystemAlertService;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pengiriman event broadcast yang tidak menggagalkan request.
 *
 * Pesan sudah tersimpan di database sebelum broadcast; jika WebSocket sedang
 * tidak tersedia, pengguna tetap dapat melanjutkan dan penerima melihat pesan
 * saat membuka halaman. Kegagalan dicatat tanpa isi pesan dan diteruskan ke
 * SystemAlertService (kecuali event alert itu sendiri agar tidak rekursif).
 */
final class SafeBroadcast
{
    public static function dispatch(object $event): void
    {
        try {
            event($event);
        } catch (Throwable $exception) {
            Log::warning('Broadcast gagal dijalankan.', [
                'event' => $event::class,
                'error' => AlertSanitizer::sanitizeText($exception->getMessage(), 300),
            ]);

            if (! ($event instanceof SystemAlertBroadcasted)) {
                try {
                    app(SystemAlertService::class)->recordRealtimeFailure(
                        $event::class,
                        $exception->getMessage(),
                    );
                } catch (Throwable) {
                    // Fail-safe mutlak: jangan mengganggu request utama.
                }
            }
        }
    }
}
