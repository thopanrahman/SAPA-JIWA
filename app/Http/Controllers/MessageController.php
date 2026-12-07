<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Events\MessageUpdated;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageVisibility;
use App\Services\AttachmentService;
use App\Services\MessageService;
use App\Support\SafeBroadcast;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Throwable;

/**
 * Pengiriman, pengeditan, dan penyembunyian pesan.
 *
 * Dipakai siswa maupun Guru BK; otorisasi tetap dihitung di server melalui
 * ConversationPolicy dan MessagePolicy.
 */
class MessageController extends Controller
{
    public function store(
        Request $request,
        Conversation $conversation,
        MessageService $messages,
        AttachmentService $attachments,
    ): JsonResponse|RedirectResponse {
        Gate::authorize('sendMessage', $conversation);

        $validated = $request->validate([
            'content' => ['required_without:attachments', 'nullable', 'string', 'max:5000'],
            'is_urgent' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array'],
        ]);

        $validated['content'] = trim((string) ($validated['content'] ?? ''));

        $files = $request->file('attachments', []);
        $files = is_array($files) ? array_values(array_filter($files)) : [$files];

        $stagedAttachments = [];

        if ($files !== []) {
            $stagedAttachments = $attachments->prepareAndScan($files, $request->user());
        }

        try {
            $message = $messages->send($conversation, $request->user(), $validated);

            if ($stagedAttachments !== []) {
                $attachments->publishStaged($message, $stagedAttachments);
            }
        } catch (Throwable $exception) {
            if ($stagedAttachments !== []) {
                $attachments->cleanupStaged($stagedAttachments);
            }

            throw $exception;
        }

        $message->load('sender', 'attachments');

        SafeBroadcast::dispatch(new MessageSent($message));

        if ($request->expectsJson()) {
            return response()->json(['message' => $message->toChatPayload()]);
        }

        return back()->with('status', 'Pesan terkirim.');
    }

    public function update(Request $request, Message $message, MessageService $messages): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $message);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:5000'],
        ]);

        $message = $messages->edit($message, $validated['content']);
        $message->load('sender', 'attachments');

        SafeBroadcast::dispatch(new MessageUpdated($message));

        if ($request->expectsJson()) {
            return response()->json(['message' => $message->toChatPayload()]);
        }

        return back()->with('status', 'Pesan diperbarui.');
    }

    public function hide(Request $request, Message $message): JsonResponse|RedirectResponse
    {
        Gate::authorize('hide', $message);

        $userId = $request->user()->user_id;

        $existing = MessageVisibility::query()
            ->where('message_id', $message->message_id)
            ->where('user_id', $userId)
            ->first();

        if ($existing === null) {
            $visibility = new MessageVisibility([
                'message_id' => $message->message_id,
                'user_id' => $userId,
            ]);
            $visibility->hidden_at = now();
            $visibility->save();
            $hidden = true;
        } else {
            $existing->delete();
            $hidden = false;
        }

        if ($request->expectsJson()) {
            return response()->json(['hidden' => $hidden]);
        }

        return back()->with('status', $hidden ? 'Pesan disembunyikan dari tampilan Anda.' : 'Pesan ditampilkan kembali.');
    }
}
