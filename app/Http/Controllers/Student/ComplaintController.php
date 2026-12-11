<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\ComplaintVisibility;
use App\Services\AuditLogger;
use App\Services\ComplaintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Keluhan siswa: kirim, riwayat, dan sembunyikan dari tampilan sendiri.
 *
 * Tidak ada route ubah/hapus: keluhan yang terkirim tidak dapat diedit atau
 * dihapus, sesuai PRD.
 */
class ComplaintController extends Controller
{
    public function __construct(private readonly ComplaintService $complaints) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Complaint::class);

        $userId = $request->user()->user_id;

        $complaints = Complaint::query()
            ->where('student_user_id', $userId)
            ->withCount(['visibilities as hidden_by_me' => fn ($query) => $query->where('user_id', $userId)])
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('student.complaints.index', ['complaints' => $complaints]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Complaint::class);

        $isFirstStory = ! Complaint::query()
            ->where('student_user_id', $request->user()->user_id)
            ->exists();

        return view('student.complaints.create', [
            'feelings' => config('sapa.feelings'),
            'categories' => config('sapa.complaint_categories'),
            'isFirstStory' => $isFirstStory,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Complaint::class);

        $validated = $request->validate([
            'feeling' => ['required', Rule::in(array_keys(config('sapa.feelings')))],
            'category' => ['required', Rule::in(array_keys(config('sapa.complaint_categories')))],
            'content' => ['required', 'string', 'min:1', 'max:5000'],
            'is_urgent' => ['nullable', 'boolean'],
        ]);

        $validated['content'] = trim($validated['content']);

        // Jaring pengaman untuk klik ganda: isi yang sama dalam 10 detik
        // dianggap kiriman ulang, bukan cerita baru.
        $recentDuplicate = Complaint::query()
            ->where('student_user_id', $request->user()->user_id)
            ->where('feeling', $validated['feeling'])
            ->where('category', $validated['category'])
            ->where('content', $validated['content'])
            ->where('is_urgent', (bool) ($validated['is_urgent'] ?? false))
            ->where('created_at', '>=', now()->subSeconds(10))
            ->latest('complaint_id')
            ->first();

        if ($recentDuplicate !== null) {
            return redirect()
                ->route('student.complaints.show', $recentDuplicate)
                ->with('complaint_created', true);
        }

        $complaint = $this->complaints->submit($request->user(), $validated);

        return redirect()
            ->route('student.complaints.show', $complaint)
            ->with('complaint_created', true);
    }

    public function show(Request $request, Complaint $complaint): View
    {
        Gate::authorize('view', $complaint);

        $complaint->load('student');

        $hiddenByMe = ComplaintVisibility::query()
            ->where('complaint_id', $complaint->complaint_id)
            ->where('user_id', $request->user()->user_id)
            ->exists();

        return view('student.complaints.show', [
            'complaint' => $complaint,
            'hiddenByMe' => $hiddenByMe,
        ]);
    }

    public function toggleVisibility(Request $request, Complaint $complaint): RedirectResponse
    {
        Gate::authorize('hide', $complaint);

        $userId = $request->user()->user_id;

        $existing = ComplaintVisibility::query()
            ->where('complaint_id', $complaint->complaint_id)
            ->where('user_id', $userId)
            ->first();

        if ($existing === null) {
            $visibility = new ComplaintVisibility([
                'complaint_id' => $complaint->complaint_id,
                'user_id' => $userId,
            ]);
            $visibility->hidden_at = now();
            $visibility->save();

            AuditLogger::log('complaint.hidden', $request->user(), 'complaints', (string) $complaint->complaint_id);
            $message = 'Cerita disembunyikan dari tampilan Anda.';
        } else {
            $existing->delete();

            AuditLogger::log('complaint.unhidden', $request->user(), 'complaints', (string) $complaint->complaint_id);
            $message = 'Keluhan ditampilkan kembali di akun Anda.';
        }

        return back()->with('status', $message);
    }
}
