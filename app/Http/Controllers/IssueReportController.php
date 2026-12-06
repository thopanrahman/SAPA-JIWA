<?php

namespace App\Http\Controllers;

use App\Models\SystemAlert;
use App\Services\SystemAlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Laporan kendala teknis manual.
 *
 * Identitas dan role pelapor selalu diambil dari sesi terautentikasi. Field
 * identitas/role/severity pada payload HTTP dilarang secara eksplisit agar
 * tidak dapat dimanipulasi oleh pengguna.
 */
class IssueReportController extends Controller
{
    public function __construct(
        private readonly SystemAlertService $alerts,
    ) {}

    public function create(Request $request): View
    {
        Gate::authorize('createManual', SystemAlert::class);

        $user = $request->user();

        $featureOptions = [
            'Ruang Cerita',
            'Formulir Cerita',
            'Percakapan',
            'Lampiran Pesan',
            'Pengumuman Sekolah',
            'Notifikasi',
            'Profil & Akun',
            'Halaman Lainnya',
        ];

        $myReports = SystemAlert::query()
            ->where('source', SystemAlert::SOURCE_MANUAL)
            ->where('reporter_user_id', $user->user_id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $referer = (string) $request->headers->get('referer', '');
        $defaultPagePath = '';
        if ($referer !== '') {
            $parsed = parse_url($referer, PHP_URL_PATH);
            if (is_string($parsed) && $parsed !== '' && $parsed !== '/laporkan-kendala') {
                $defaultPagePath = $parsed;
            }
        }

        return view('issue-reports.create', [
            'layout' => 'layouts.dashboard',
            'user' => $user,
            'categories' => SystemAlert::manualCategories(),
            'featureOptions' => $featureOptions,
            'defaultPagePath' => $defaultPagePath,
            'myReports' => $myReports,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('createManual', SystemAlert::class);

        $validated = $request->validate([
            'category' => ['required', 'string', Rule::in(array_keys(SystemAlert::manualCategories()))],
            'feature_name' => ['required', 'string', 'min:3', 'max:120'],
            'impact' => ['required', 'string', Rule::in(['low', 'medium', 'high'])],
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'page_url' => ['nullable', 'string', 'max:200'],
            // Proteksi anti-spoofing: identitas & klasifikasi sistem tidak boleh dikirim dari form.
            'reporter_user_id' => ['prohibited'],
            'affected_role' => ['prohibited'],
            'source' => ['prohibited'],
            'status' => ['prohibited'],
            'severity' => ['prohibited'],
        ], [
            'category.required' => 'Pilih kategori kendala yang paling sesuai.',
            'category.in' => 'Kategori kendala tidak valid.',
            'feature_name.required' => 'Pilih atau sebutkan halaman/fitur tempat kendala terjadi.',
            'impact.required' => 'Pilih tingkat dampak kendala.',
            'title.required' => 'Ringkasan judul kendala wajib diisi.',
            'title.min' => 'Judul kendala minimal 5 karakter.',
            'description.required' => 'Deskripsi kendala wajib diisi.',
            'description.min' => 'Jelaskan kendala minimal 10 karakter agar mudah diperiksa.',
            'reporter_user_id.prohibited' => 'Identitas pelapor ditentukan otomatis oleh sistem.',
            'affected_role.prohibited' => 'Peran pelapor ditentukan otomatis oleh sistem.',
            'source.prohibited' => 'Sumber laporan ditentukan otomatis oleh sistem.',
            'status.prohibited' => 'Status awal laporan ditentukan otomatis oleh sistem.',
            'severity.prohibited' => 'Tingkat keparahan ditentukan otomatis oleh sistem.',
        ]);

        $alert = $this->alerts->reportManual($request->user(), $validated);

        return redirect()
            ->route('issue-reports.create')
            ->with(
                'status',
                "Laporan kendala berhasil dikirim dengan kode referensi {$alert->reference_code}.",
            );
    }
}
