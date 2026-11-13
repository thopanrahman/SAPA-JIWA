<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\MotivationalMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Siswa membaca pesan motivasi.
 */
class MotivationalMessageController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', MotivationalMessage::class);

        return view('student.motivations.index', [
            'messages' => MotivationalMessage::query()
                ->orderByDesc('created_at')
                ->paginate(10),
        ]);
    }
}
