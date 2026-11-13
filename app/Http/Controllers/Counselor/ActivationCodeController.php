<?php

namespace App\Http\Controllers\Counselor;

use App\Http\Controllers\Controller;
use App\Models\ActivationCode;
use App\Models\SchoolClass;
use App\Services\ActivationCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Kode aktivasi kelas oleh Guru BK.
 *
 * Kode berlaku tujuh hari, kuotanya mengikuti jumlah siswa kelas yang belum
 * punya akun, dan kode baru otomatis mencabut kode aktif sebelumnya.
 */
class ActivationCodeController extends Controller
{
    public function __construct(private readonly ActivationCodeService $codes) {}

    public function index(): View
    {
        Gate::authorize('viewAny', ActivationCode::class);

        $codes = ActivationCode::query()
            ->with(['schoolClass', 'creator'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('counselor.activation-codes.index', ['codes' => $codes]);
    }

    public function create(): View
    {
        Gate::authorize('create', ActivationCode::class);

        $classes = SchoolClass::query()
            ->where('is_active', true)
            ->withCount(['rosters as pending_students' => function ($query): void {
                $query->where('student_status', 'active')->whereNull('user_id');
            }])
            ->orderBy('class_name')
            ->get();

        return view('counselor.activation-codes.create', ['classes' => $classes]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', ActivationCode::class);

        $validated = $request->validate([
            'class_id' => ['required', 'integer', Rule::exists('classes', 'class_id')],
        ]);

        $class = SchoolClass::findOrFail($validated['class_id']);

        $result = $this->codes->generate($class, $request->user());

        return redirect()
            ->route('counselor.activation-codes.show', $result['code'])
            ->with('activation_code_plain', $result['plain'])
            ->with('status', 'Kode aktivasi dibuat. Salin sekarang — kode tidak dapat ditampilkan lagi.');
    }

    public function show(ActivationCode $activationCode): View
    {
        Gate::authorize('view', $activationCode);

        $activationCode->load(['schoolClass', 'creator']);

        return view('counselor.activation-codes.show', [
            'code' => $activationCode,
            'plain' => session('activation_code_plain'),
        ]);
    }

    public function revoke(Request $request, ActivationCode $activationCode): RedirectResponse
    {
        Gate::authorize('revoke', $activationCode);

        $this->codes->revoke($activationCode, $request->user());

        return redirect()
            ->route('counselor.activation-codes.index')
            ->with('status', 'Kode aktivasi dicabut.');
    }
}
