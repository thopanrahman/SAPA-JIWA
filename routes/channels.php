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
| Channel privat percakapan memakai policy yang sama dengan HTTP: setiap
| pengguna hanya dapat mengakses percakapan miliknya sendiri. Channel presence
| dipakai untuk indikator online pada percakapan tersebut.
|
*/

Broadcast::channel('conversation.{conversation}', function (User $user, int $conversationId): bool {
    if (! $user->is_active || $user->isSystemAdmin()) {
        return false;
    }

    $conversation = Conversation::find($conversationId);

    return $conversation !== null && Gate::forUser($user)->allows('view', $conversation);
});

Broadcast::channel('online.{conversation}', function (User $user, int $conversationId): array|bool {
    if (! $user->is_active || $user->isSystemAdmin()) {
        return false;
    }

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

