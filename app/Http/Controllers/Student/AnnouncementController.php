<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Semua pengguna membaca pengumuman yang sudah diterbitkan.
 */
class AnnouncementController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Announcement::class);

        return view('student.announcements.index', [
            'announcements' => Announcement::query()
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->orderByDesc('published_at')
                ->paginate(10),
        ]);
    }

    public function show(Announcement $announcement): View
    {
        Gate::authorize('view', $announcement);

        return view('student.announcements.show', ['announcement' => $announcement]);
    }
}
