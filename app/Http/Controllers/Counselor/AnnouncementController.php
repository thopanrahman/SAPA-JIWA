<?php

namespace App\Http\Controllers\Counselor;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Guru BK membuat, mengubah, dan menghapus pengumuman.
 */
class AnnouncementController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Announcement::class);

        return view('counselor.announcements.index', [
            'announcements' => Announcement::query()
                ->with('author')
                ->orderByDesc('created_at')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Announcement::class);

        return view('counselor.announcements.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Announcement::class);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'content' => ['required', 'string', 'max:10000'],
            'publish' => ['nullable', 'boolean'],
        ]);

        $announcement = Announcement::create([
            'author_id' => $request->user()->user_id,
            'title' => $validated['title'],
            'content' => $validated['content'],
            'published_at' => ($validated['publish'] ?? false) ? now() : null,
        ]);

        AuditLogger::log(
            'announcement.created',
            $request->user(),
            'announcements',
            (string) $announcement->announcement_id,
        );

        return redirect()
            ->route('counselor.announcements.index')
            ->with('status', 'Pengumuman disimpan.');
    }

    public function edit(Announcement $announcement): View
    {
        Gate::authorize('update', $announcement);

        return view('counselor.announcements.edit', ['announcement' => $announcement]);
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        Gate::authorize('update', $announcement);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'content' => ['required', 'string', 'max:10000'],
            'publish' => ['nullable', 'boolean'],
        ]);

        $announcement->fill([
            'title' => $validated['title'],
            'content' => $validated['content'],
            'published_at' => ($validated['publish'] ?? false)
                ? ($announcement->published_at ?? now())
                : null,
        ])->save();

        AuditLogger::log(
            'announcement.updated',
            $request->user(),
            'announcements',
            (string) $announcement->announcement_id,
        );

        return redirect()
            ->route('counselor.announcements.index')
            ->with('status', 'Pengumuman diperbarui.');
    }

    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        Gate::authorize('delete', $announcement);

        $id = (string) $announcement->announcement_id;
        $announcement->delete();

        AuditLogger::log('announcement.deleted', $request->user(), 'announcements', $id);

        return redirect()
            ->route('counselor.announcements.index')
            ->with('status', 'Pengumuman dihapus.');
    }
}
