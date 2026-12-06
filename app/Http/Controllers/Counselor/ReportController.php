<?php

namespace App\Http\Controllers\Counselor;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\StudentRoster;
use App\Services\AuditLogger;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan agregat dan laporan individu.
 *
 * Hanya Guru BK. Setiap ekspor dan pembukaan laporan individu dicatat audit
 * tanpa menyertakan isi keluhan.
 */
class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports): View|JsonResponse
    {
        Gate::authorize('viewAny', \App\Models\Complaint::class);

        $filters = $reports->filtersFrom($request);
        $summary = $reports->summary($filters);

        if ($request->wantsJson()) {
            return response()->json([
                'total' => $summary['total'],
                'urgent' => $summary['urgent'],
                'classCount' => $summary['by_class']->count(),
                'by_category' => $summary['by_category']->all(),
                'by_feeling' => $summary['by_feeling']->all(),
            ]);
        }

        return view('counselor.reports.index', [
            'filters' => $filters,
            'summary' => $summary,
            'classes' => SchoolClass::orderBy('class_name')->get(),
            'categories' => config('sapa.complaint_categories'),
            'feelings' => config('sapa.feelings'),
            'rosters' => StudentRoster::query()
                ->with('schoolClass')
                ->orderBy('student_name')
                ->limit(200)
                ->get(),
        ]);
    }

    public function export(Request $request, ReportService $reports): StreamedResponse|BinaryFileResponse
    {
        Gate::authorize('viewAny', \App\Models\Complaint::class);

        $filters = $reports->filtersFrom($request);
        $format = $request->query('format') === 'xlsx' ? 'xlsx' : 'csv';
        $summary = $reports->summary($filters);

        AuditLogger::log('report.exported', $request->user(), 'reports', null, [
            'format' => $format,
            'from' => $filters['from']?->toDateString(),
            'to' => $filters['to']?->toDateString(),
            'class_id' => $filters['class_id'],
            'category' => $filters['category'],
        ]);

        if ($format === 'xlsx') {
            return $reports->xlsxResponse($filters, $summary);
        }

        $content = $reports->csvContent($filters, $summary);

        return response()->streamDownload(
            fn () => print $content,
            'laporan-agregat-sapa-jiwa.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    public function student(Request $request, StudentRoster $studentRoster, ReportService $reports): View|JsonResponse
    {
        Gate::authorize('view', $studentRoster);

        $filters = $reports->filtersFrom($request);

        AuditLogger::log(
            'report.individual.viewed',
            $request->user(),
            'student_rosters',
            (string) $studentRoster->student_roster_id,
        );

        $studentRoster->load('schoolClass');

        return view('counselor.reports.student', [
            'roster' => $studentRoster,
            'complaints' => $reports->studentComplaints($studentRoster, $filters),
            'filters' => $filters,
        ]);
    }
}
