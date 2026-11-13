<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Gate;

/*
|--------------------------------------------------------------------------
| Channel Broadcast
|--------------------------------------------------------------------------
|
| Channel privat percakapan memakai policy yang sama dengan HTTP: siswa hanya
| percakapannya, Guru BK hanya percakapan yang pernah ditugaskan kepadanya.
| Channel presence dipakai untuk indikator online.
|
*/

Broadcast::channel('conversation.{conversation}', function (User $user, int $conversationId): bool {
    $conversation = Conversation::find($conversationId);

    return $conversation !== null && Gate::forUser($user)->allows('view', $conversation);
});

Broadcast::channel('online.{conversation}', function (User $user, int $conversationId): array|bool {
    $conversation = Conversation::find($conversationId);

    if ($conversation === null || Gate::forUser($user)->denies('view', $conversation)) {
        return false;
    }

    return [
        'id' => $user->user_id,
        'name' => $user->name,
        'role' => $user->role,
    ];
});
