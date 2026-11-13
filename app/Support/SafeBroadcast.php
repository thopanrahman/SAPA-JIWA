<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pengiriman event broadcast yang tidak menggagalkan request.
 *
 * Pesan sudah tersimpan di database sebelum broadcast; jika WebSocket sedang
 * tidak tersedia, pengguna tetap dapat melanjutkan dan penerima melihat pesan
 * saat membuka halaman. Kegagalan dicatat tanpa isi pesan.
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
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
