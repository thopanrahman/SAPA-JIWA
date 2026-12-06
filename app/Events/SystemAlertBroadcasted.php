<?php

namespace App\Events;

use App\Models\SystemAlert;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event realtime notifikasi kendala sistem untuk Pengelola Sistem melalui Laravel Reverb.
 *
 * Hanya disiarkan ke private channel `admin.alerts` yang otorisasinya terbatas
 * untuk role `system_admin` aktif. Payload hanya berisi ringkasan aman tanpa
 * isi percakapan, stack trace, atau kredensial.
 */
class SystemAlertBroadcasted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly array $payload,
        public readonly bool $isNew,
        public readonly int $unreadCount,
    ) {}

    public static function fromAlert(SystemAlert $alert, bool $isNew, int $unreadCount): self
    {
        return new self(
            payload: $alert->toBroadcastPayload(),
            isNew: $isNew,
            unreadCount: $unreadCount,
        );
    }

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('admin.alerts')];
    }

    public function broadcastAs(): string
    {
        return 'system.alert';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'alert' => $this->payload,
            'is_new' => $this->isNew,
            'unread_count' => $this->unreadCount,
        ];
    }
}
