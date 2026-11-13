<?php

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Impor roster sekolah dari CSV/XLSX.
 *
 * Impor bersifat upsert: baris baru dibuat, baris lama diperbarui, dan
 * perpindahan kelas dicatat di riwayat kelas. Impor tidak pernah menghapus
 * akun, roster, atau riwayat yang tidak ada di berkas.
 */
class RosterImportService
{
    public const REQUIRED_COLUMNS = ['nis', 'student_name', 'class_name', 'academic_year'];

    public function __construct(
        private readonly RosterService $rosterService,
    ) {}

    private const HEADER_ALIASES = [
        'nis' => 'nis',
        'nama' => 'student_name',
        'nama_siswa' => 'student_name',
        'student_name' => 'student_name',
        'kelas' => 'class_name',
        'class' => 'class_name',
        'class_name' => 'class_name',
        'tahun_ajaran' => 'academic_year',
        'tahun' => 'academic_year',
        'academic_year' => 'academic_year',
        'status' => 'student_status',
        'student_status' => 'student_status',
    ];

    /**
     * Membaca berkas menjadi baris asosiatif mentah.
     *
     * @return array<int, array<string, string>>
     */
    public function read(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        $rows = match (true) {
            in_array($extension, ['csv', 'txt'], true) => $this->readCsv((string) $file->getRealPath()),
            in_array($extension, ['xlsx', 'xls'], true) => $this->readSpreadsheet((string) $file->getRealPath()),
            default => throw ValidationException::withMessages([
                'file' => 'Format berkas harus CSV, XLS, atau XLSX.',
            ]),
        };

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'Berkas kosong atau tidak memiliki baris data.',
            ]);
        }

        return $rows;
    }

    /**
     * Validasi baris dan petakan kelas.
     *
     * @param  array<int, array<string, string>>  $rows
     * @return array{
     *     valid: array<int, array{row: int, nis: string, student_name: string, class_id: int, class_label: string, student_status: string}>,
     *     errors: array<int, array{row: int, message: string}>
     * }
     */
    public function validate(array $rows): array
    {
        $classes = SchoolClass::query()->get()->keyBy(
            fn (SchoolClass $class): string => mb_strtolower($class->class_name.'|'.$class->academic_year),
        );

        $valid = [];
        $errors = [];
        $seenNis = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2; // baris 1 adalah header

            $nis = trim((string) ($row['nis'] ?? ''));
            $name = trim((string) ($row['student_name'] ?? ''));
            $className = trim((string) ($row['class_name'] ?? ''));
            $academicYear = trim((string) ($row['academic_year'] ?? ''));
            $status = trim((string) ($row['student_status'] ?? '')) ?: 'active';

            if ($nis === '' || $name === '' || $className === '' || $academicYear === '') {
                $errors[] = ['row' => $line, 'message' => 'NIS, nama, kelas, dan tahun ajaran wajib diisi.'];

                continue;
            }

            if (mb_strlen($nis) > 30 || mb_strlen($name) > 150) {
                $errors[] = ['row' => $line, 'message' => 'NIS maksimal 30 karakter dan nama maksimal 150 karakter.'];

                continue;
            }

            if (! in_array($status, ['active', 'inactive', 'graduated'], true)) {
                $errors[] = ['row' => $line, 'message' => 'Status harus active, inactive, atau graduated.'];

                continue;
            }

            if (isset($seenNis[$nis])) {
                $errors[] = ['row' => $line, 'message' => "NIS {$nis} duplikat di dalam berkas (baris {$seenNis[$nis]})."];

                continue;
            }

            $classKey = mb_strtolower($className.'|'.$academicYear);
            /** @var SchoolClass|null $class */
            $class = $classes->get($classKey);

            if ($class === null) {
                $errors[] = ['row' => $line, 'message' => "Kelas {$className} tahun ajaran {$academicYear} tidak ditemukan."];

                continue;
            }

            $seenNis[$nis] = $line;
            $valid[] = [
                'row' => $line,
                'nis' => $nis,
                'student_name' => $name,
                'class_id' => (int) $class->class_id,
                'class_label' => $class->class_name.' ('.$class->academic_year.')',
                'student_status' => $status,
            ];
        }

        return ['valid' => $valid, 'errors' => $errors];
    }

    /**
     * @param  array<int, array{row: int, nis: string, student_name: string, class_id: int, class_label: string, student_status: string}>  $rows
     * @return array{created: int, updated: int, moved: int}
     */
    public function apply(array $rows, User $actor): array
    {
        return DB::transaction(function () use ($rows, $actor): array {
            $created = 0;
            $updated = 0;
            $moved = 0;

            foreach ($rows as $row) {
                $roster = StudentRoster::query()->where('nis', $row['nis'])->first();

                if ($roster === null) {
                    $roster = StudentRoster::create([
                        'nis' => $row['nis'],
                        'student_name' => $row['student_name'],
                        'class_id' => $row['class_id'],
                        'student_status' => $row['student_status'],
                        'graduated_at' => $row['student_status'] === 'graduated' ? now() : null,
                    ]);

                    $this->openHistory($roster, $row['class_id'], 'impor-roster');
                    $created++;

                    continue;
                }

                $classChanged = (int) $roster->class_id !== (int) $row['class_id'];
                $isGraduated = $row['student_status'] === 'graduated';

                // Pindah kelas wajib lewat RosterService sebelum class_id diubah,
                // agar riwayat kelas lama ditutup dan riwayat baru dibuka.
                if ($classChanged) {
                    $this->rosterService->transferClass($roster, (int) $row['class_id'], 'impor-roster');
                    $moved++;
                }

                $roster->fill([
                    'student_name' => $row['student_name'],
                    'student_status' => $row['student_status'],
                    'class_id' => $row['class_id'],
                    'graduated_at' => $isGraduated ? ($roster->graduated_at ?? now()) : null,
                ])->save();

                // Siswa lulus: akun dinonaktifkan, data tetap disimpan.
                if ($roster->user_id !== null) {
                    User::query()->whereKey($roster->user_id)->update([
                        'is_active' => $row['student_status'] === 'active',
                    ]);
                }

                $updated++;
            }

            AuditLogger::log(
                'roster.imported',
                $actor,
                'student_rosters',
                null,
                ['created' => $created, 'updated' => $updated, 'moved' => $moved],
            );

            return ['created' => $created, 'updated' => $updated, 'moved' => $moved];
        });
    }

    private function openHistory(StudentRoster $roster, int $classId, string $source): void
    {
        $this->rosterService->openInitialHistory($roster, $classId, $source);
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'Berkas tidak dapat dibaca.']);
        }

        $firstLine = (string) fgets($handle);
        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine) ?? '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        rewind($handle);
        $headers = fgetcsv($handle, 0, $delimiter);
        $headers = $this->normalizeHeaders($headers === false ? [] : $headers);

        $rows = [];
        $lineNumber = 0;

        while (($cells = fgetcsv($handle, 0, $delimiter)) !== false) {
            $lineNumber++;

            if ($this->isBlankRow($cells)) {
                continue;
            }

            $rows[] = $this->combineRow($headers, $cells, $lineNumber);
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function readSpreadsheet(string $path): array
    {
        $sheet = IOFactory::load($path)->getActiveSheet();
        $data = $sheet->toArray(null, true, false, false);

        if ($data === []) {
            return [];
        }

        $headers = $this->normalizeHeaders(array_shift($data) ?? []);
        $rows = [];
        $lineNumber = 0;

        foreach ($data as $cells) {
            $lineNumber++;

            if ($this->isBlankRow($cells)) {
                continue;
            }

            $rows[] = $this->combineRow($headers, $cells, $lineNumber);
        }

        return $rows;
    }

    /**
     * @param  array<int, mixed>  $headers
     * @return array<int, string>
     */
    private function normalizeHeaders(array $headers): array
    {
        $normalized = [];

        foreach ($headers as $header) {
            $key = mb_strtolower(trim((string) $header));
            $key = preg_replace('/[^a-z0-9]+/', '_', $key) ?? '';
            $normalized[] = self::HEADER_ALIASES[$key] ?? $key;
        }

        foreach (self::REQUIRED_COLUMNS as $required) {
            if (! in_array($required, $normalized, true)) {
                throw ValidationException::withMessages([
                    'file' => "Kolom wajib tidak ditemukan: {$required}. Gunakan header nis, student_name, class_name, academic_year.",
                ]);
            }
        }

        return $normalized;
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, mixed>  $cells
     * @return array<string, string>
     */
    private function combineRow(array $headers, array $cells, int $lineNumber): array
    {
        $row = [];

        foreach ($headers as $index => $header) {
            $row[$header] = $this->stringify($cells[$index] ?? '');
        }

        $row['__line'] = (string) $lineNumber;

        return $row;
    }

    private function stringify(mixed $value): string
    {
        if (is_float($value) && floor($value) === $value) {
            return number_format($value, 0, '', '');
        }

        return trim((string) $value);
    }

    /**
     * @param  array<int, mixed>  $cells
     */
    private function isBlankRow(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }
}
