<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\SchoolClass;
use App\Models\StudentRoster;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Laporan agregat keluhan dan ekspor.
 *
 * Data yang diekspor adalah statistik (tanpa isi keluhan). Laporan individu
 * memuat isi keluhan dan hanya dapat dibuka Guru BK; setiap ekspor dicatat audit.
 */
class ReportService
{
    /**
     * @return array{from: Carbon|null, to: Carbon|null, class_id: int|null, category: string|null}
     */
    public function filtersFrom(Request $request): array
    {
        $from = $request->query('from');
        $to = $request->query('to');

        return [
            'from' => is_string($from) && $from !== '' ? Carbon::parse($from)->startOfDay() : null,
            'to' => is_string($to) && $to !== '' ? Carbon::parse($to)->endOfDay() : null,
            'class_id' => $request->integer('class_id') ?: null,
            'category' => $request->query('category') ?: null,
        ];
    }

    public function query(array $filters): Builder
    {
        return Complaint::query()
            ->when($filters['from'], fn ($query, $from) => $query->where('created_at', '>=', $from))
            ->when($filters['to'], fn ($query, $to) => $query->where('created_at', '<=', $to))
            ->when($filters['class_id'], fn ($query, $classId) => $query->whereHas(
                'student.roster',
                fn ($roster) => $roster->where('class_id', $classId),
            ))
            ->when($filters['category'], fn ($query, $category) => $query->where('category', $category));
    }

    /**
     * @return array{
     *     total: int,
     *     urgent: int,
     *     by_category: Collection<string, int>,
     *     by_feeling: Collection<string, int>,
     *     by_class: Collection<string, int>
     * }
     */
    public function summary(array $filters): array
    {
        $base = $this->query($filters);

        $byCategory = (clone $base)
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $byFeeling = (clone $base)
            ->selectRaw('feeling, count(*) as total')
            ->groupBy('feeling')
            ->pluck('total', 'feeling');

        $byClass = (clone $base)
            ->join('users', 'users.user_id', '=', 'complaints.student_user_id')
            ->join('student_rosters', 'student_rosters.user_id', '=', 'users.user_id')
            ->join('classes', 'classes.class_id', '=', 'student_rosters.class_id')
            ->selectRaw('classes.class_name, classes.academic_year, count(*) as total')
            ->groupBy('classes.class_name', 'classes.academic_year')
            ->get()
            ->mapWithKeys(fn ($row): array => [
                $row->class_name.' ('.$row->academic_year.')' => (int) $row->total,
            ]);

        $categories = collect(config('sapa.complaint_categories'))
            ->map(fn (array $meta, string $key): int => (int) ($byCategory[$key] ?? 0));

        $feelings = collect(config('sapa.feelings'))
            ->map(fn (array $meta, string $key): int => (int) ($byFeeling[$key] ?? 0));

        return [
            'total' => (clone $base)->count(),
            'urgent' => (clone $base)->where('is_urgent', true)->count(),
            'by_category' => $categories,
            'by_feeling' => $feelings,
            'by_class' => $byClass,
        ];
    }

    public function csvContent(array $filters, array $summary): string
    {
        $lines = [];
        $lines[] = ['Laporan Agregat Keluhan SAPA JIWA'];
        $lines[] = ['Periode', $this->periodLabel($filters)];
        $lines[] = ['Kelas', $filters['class_id'] ? (string) SchoolClass::find($filters['class_id'])?->class_name : 'Semua kelas'];
        $lines[] = ['Kategori', $filters['category'] ?? 'Semua kategori'];
        $lines[] = [];
        $lines[] = ['Ringkasan', 'Jumlah'];
        $lines[] = ['Total keluhan', (string) $summary['total']];
        $lines[] = ['Keluhan prioritas', (string) $summary['urgent']];
        $lines[] = [];
        $lines[] = ['Kategori', 'Jumlah'];

        foreach ($summary['by_category'] as $key => $total) {
            $lines[] = [config("sapa.complaint_categories.{$key}.label", $key), (string) $total];
        }

        $lines[] = [];
        $lines[] = ['Perasaan', 'Jumlah'];

        foreach ($summary['by_feeling'] as $key => $total) {
            $lines[] = [config("sapa.feelings.{$key}.label", $key), (string) $total];
        }

        $lines[] = [];
        $lines[] = ['Kelas', 'Jumlah'];

        foreach ($summary['by_class'] as $label => $total) {
            $lines[] = [$label, (string) $total];
        }

        $handle = fopen('php://temp', 'r+');
        foreach ($lines as $line) {
            fputcsv($handle, $line);
        }
        rewind($handle);
        $content = (string) stream_get_contents($handle);
        fclose($handle);

        return $content;
    }

    public function xlsxResponse(array $filters, array $summary): BinaryFileResponse
    {
        $spreadsheet = new Spreadsheet;

        $summarySheet = $spreadsheet->getActiveSheet()->setTitle('Ringkasan');
        $summarySheet->fromArray([
            ['Laporan Agregat Keluhan SAPA JIWA'],
            ['Periode', $this->periodLabel($filters)],
            ['Total keluhan', $summary['total']],
            ['Keluhan prioritas', $summary['urgent']],
        ]);

        $categorySheet = $spreadsheet->createSheet()->setTitle('Kategori');
        $categorySheet->fromArray([['Kategori', 'Jumlah']]);
        foreach ($summary['by_category'] as $key => $total) {
            $categorySheet->fromArray([[config("sapa.complaint_categories.{$key}.label", $key), $total]], null, 'A'.($categorySheet->getHighestRow() + 1));
        }

        $feelingSheet = $spreadsheet->createSheet()->setTitle('Perasaan');
        $feelingSheet->fromArray([['Perasaan', 'Jumlah']]);
        foreach ($summary['by_feeling'] as $key => $total) {
            $feelingSheet->fromArray([[config("sapa.feelings.{$key}.label", $key), $total]], null, 'A'.($feelingSheet->getHighestRow() + 1));
        }

        $classSheet = $spreadsheet->createSheet()->setTitle('Kelas');
        $classSheet->fromArray([['Kelas', 'Jumlah']]);
        foreach ($summary['by_class'] as $label => $total) {
            $classSheet->fromArray([[$label, $total]], null, 'A'.($classSheet->getHighestRow() + 1));
        }

        $path = tempnam(sys_get_temp_dir(), 'laporan').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return response()->download($path, 'laporan-agregat-sapa-jiwa.xlsx')->deleteFileAfterSend(true);
    }

    /**
     * @return Collection<int, Complaint>
     */
    public function studentComplaints(StudentRoster $roster, array $filters): Collection
    {
        return Complaint::query()
            ->whereHas('student', fn ($query) => $query->where('user_id', $roster->user_id))
            ->when($filters['from'], fn ($query, $from) => $query->where('created_at', '>=', $from))
            ->when($filters['to'], fn ($query, $to) => $query->where('created_at', '<=', $to))
            ->orderBy('created_at')
            ->get();
    }

    private function periodLabel(array $filters): string
    {
        if ($filters['from'] === null && $filters['to'] === null) {
            return 'Semua periode';
        }

        return ($filters['from']?->format('d/m/Y') ?? 'awal')
            .' - '
            .($filters['to']?->format('d/m/Y') ?? 'sekarang');
    }
}
