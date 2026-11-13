<?php

namespace App\Http\Controllers\Counselor;

use App\Http\Controllers\Controller;
use App\Models\MotivationalMessage;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Guru BK membuat dan menghapus pesan motivasi.
 */
class MotivationalMessageController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', MotivationalMessage::class);

        return view('counselor.motivations.index', [
            'messages' => MotivationalMessage::query()
                ->with('author')
                ->orderByDesc('created_at')
                ->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', MotivationalMessage::class);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:1000'],
        ]);

        $message = MotivationalMessage::create([
            'author_id' => $request->user()->user_id,
            'content' => $validated['content'],
            'source_type' => MotivationalMessage::SOURCE_COUNSELOR,
        ]);

        AuditLogger::log(
            'motivation.created',
            $request->user(),
            'motivational_messages',
            (string) $message->motivation_id,
        );

        return redirect()
            ->route('counselor.motivations.index')
            ->with('status', 'Pesan motivasi ditambahkan.');
    }

    public function destroy(Request $request, MotivationalMessage $motivation): RedirectResponse
    {
        Gate::authorize('delete', $motivation);

        $id = (string) $motivation->motivation_id;
        $motivation->delete();

        AuditLogger::log('motivation.deleted', $request->user(), 'motivational_messages', $id);

        return redirect()
            ->route('counselor.motivations.index')
            ->with('status', 'Pesan motivasi dihapus.');
    }
}
