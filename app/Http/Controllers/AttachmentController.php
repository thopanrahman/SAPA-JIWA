<?php

namespace App\Http\Controllers;

use App\Events\MessageUpdated;
use App\Models\Attachment;
use App\Models\AttachmentVisibility;
use App\Models\Message;
use App\Services\AttachmentService;
use App\Support\SafeBroadcast;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Lampiran pesan: simpan, unduh, dan sembunyikan per akun.
 *
 * Semua unduhan melewati pemeriksaan policy pesan induk, verifikasi status
 * pemindaian malware (`clean`), dan perlindungan batas direktori privat.
 */
class AttachmentController extends Controller
{
    public function store(Request $request, Message $message, AttachmentService $attachments): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $message);

        $files = $request->file('attachments', []);
        $files = is_array($files) ? array_values(array_filter($files)) : [$files];

        if ($files === []) {
            throw ValidationException::withMessages([
                'attachments' => 'Pilih minimal satu lampiran.',
            ]);
        }

        $staged = $attachments->prepareAndScan($files, $request->user());

        try {
            $attachments->publishStaged($message, $staged);
        } catch (Throwable $exception) {
            $attachments->cleanupStaged($staged);

            throw $exception;
        }

        $message->load(['sender', 'attachments']);

        SafeBroadcast::dispatch(new MessageUpdated($message));

        if ($request->expectsJson()) {
            return response()->json(['message' => $message->toChatPayload()]);
        }

        return back()->with('status', 'Lampiran terkirim.');
    }

    public function download(Request $request, Attachment $attachment, AttachmentService $attachments): StreamedResponse
    {
        Gate::authorize('download', $attachment);

        abort_unless($attachment->isAvailable(), 404, 'Lampiran belum tersedia.');
        abort_unless($attachment->hasSafePublishedStorageKey(), 404, 'Lampiran tidak ditemukan.');

        $diskName = $attachments->attachmentsDiskName();
        $disk = Storage::disk($diskName);

        abort_unless($disk->exists($attachment->storage_key), 404, 'Lampiran tidak ditemukan.');

        if ($diskName === 'local') {
            $baseDir = realpath($disk->path('attachments'));
            $resolvedFile = realpath($disk->path($attachment->storage_key));

            abort_unless(
                $baseDir !== false
                    && $resolvedFile !== false
                    && is_file($resolvedFile)
                    && str_starts_with($resolvedFile, $baseDir.DIRECTORY_SEPARATOR),
                404,
                'Lampiran tidak ditemukan.',
            );
        }

        $safeDownloadName = trim((string) preg_replace('/[\r\n"\\\\\/]+/', '', basename((string) $attachment->original_name)));

        if ($safeDownloadName === '') {
            $safeDownloadName = 'lampiran';
        }

        $headers = [
            'Content-Type' => $attachment->mime_type_detected,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'Pragma' => 'no-cache',
        ];

        // Mode inline hanya diizinkan untuk pratinjau gambar yang aman; dokumen tetap diunduh sebagai attachment.
        if ($request->boolean('inline') && $attachment->isImage()) {
            return $disk->response($attachment->storage_key, $safeDownloadName, $headers);
        }

        return $disk->download($attachment->storage_key, $safeDownloadName, $headers);
    }

    public function hide(Request $request, Attachment $attachment): JsonResponse|RedirectResponse
    {
        Gate::authorize('hide', $attachment);

        $userId = $request->user()->user_id;

        $existing = AttachmentVisibility::query()
            ->where('attachment_id', $attachment->attachment_id)
            ->where('user_id', $userId)
            ->first();

        if ($existing === null) {
            $visibility = new AttachmentVisibility([
                'attachment_id' => $attachment->attachment_id,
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

        return back()->with('status', $hidden ? 'Lampiran disembunyikan dari tampilan Anda.' : 'Lampiran ditampilkan kembali.');
    }
}
