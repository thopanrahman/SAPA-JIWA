<?php

namespace Tests\Feature\Reports;

use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\SchoolClass;
use App\Models\StudentRoster;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_guru_bk_dapat_membuka_halaman_laporan(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $this->createComplaint(['category' => 'akademik', 'feeling' => 'cemas']);

        $this->actingAs($counselor)
            ->get(route('counselor.reports.index'))
            ->assertOk()
            ->assertSee('Total keluhan')
            ->assertSee('Akademik');
    }

    public function test_siswa_dan_pengelola_tidak_dapat_membuka_laporan(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);

        $this->actingAs($student)->get(route('counselor.reports.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('counselor.reports.index'))->assertForbidden();
        $this->actingAs($student)->get(route('counselor.reports.export', ['format' => 'csv']))->assertForbidden();
    }

    public function test_filter_kategori_mengubah_ringkasan(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);

        $this->createComplaint(['category' => 'akademik', 'feeling' => 'cemas']);
        $this->createComplaint(['category' => 'keluarga', 'feeling' => 'sedih']);

        $this->actingAs($counselor)
            ->get(route('counselor.reports.index', ['category' => 'akademik']))
            ->assertOk()
            ->assertSee('Total keluhan (filter)');
    }

    public function test_ekspor_csv_berisi_statistik_dan_dicatat_audit(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $this->createComplaint(['category' => 'akademik', 'feeling' => 'cemas']);
        $this->createComplaint(['category' => 'akademik', 'feeling' => 'sedih', 'is_urgent' => true]);

        $response = $this->actingAs($counselor)
            ->get(route('counselor.reports.export', ['format' => 'csv']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));

        $content = $response->streamedContent();
        $this->assertStringContainsString('Laporan Agregat Keluhan SAPA JIWA', $content);
        $this->assertStringContainsString('Total keluhan', $content);
        $this->assertStringContainsString('Akademik', $content);

        $this->assertDatabaseHas('audit_logs', ['action' => 'report.exported']);
    }

    public function test_ekspor_xlsx_menghasilkan_lembar_statistik(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $this->createComplaint(['category' => 'akademik', 'feeling' => 'cemas']);

        $response = $this->actingAs($counselor)
            ->get(route('counselor.reports.export', ['format' => 'xlsx']));

        $response->assertOk();
        $this->assertStringContainsString('spreadsheet', strtolower((string) $response->headers->get('content-type')));
    }

    public function test_layanan_menghasilkan_xlsx_dengan_empat_lembar(): void
    {
        $this->createComplaint(['category' => 'akademik', 'feeling' => 'cemas']);

        $service = new ReportService;
        $filters = ['from' => null, 'to' => null, 'class_id' => null, 'category' => null];
        $response = $service->xlsxResponse($filters, $service->summary($filters));

        $path = $response->getFile()->getPathname();
        $spreadsheet = IOFactory::load($path);

        $this->assertSame(
            ['Ringkasan', 'Kategori', 'Perasaan', 'Kelas'],
            $spreadsheet->getSheetNames(),
        );
    }

    public function test_laporan_individu_siswa_dapat_dibuka_dan_dicatat(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $student = $this->makeUser(User::ROLE_STUDENT);

        $class = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027']);
        $roster = StudentRoster::create([
            'nis' => 'NIS-7A-001',
            'student_name' => $student->name,
            'class_id' => $class->class_id,
            'student_status' => 'active',
            'user_id' => $student->user_id,
        ]);

        Complaint::create([
            'student_user_id' => $student->user_id,
            'feeling' => 'cemas',
            'category' => 'akademik',
            'content' => 'Isi keluhan untuk laporan individu.',
        ]);

        $this->actingAs($counselor)
            ->get(route('counselor.reports.student', $roster))
            ->assertOk()
            ->assertSee('Laporan Individu')
            ->assertSee('Isi keluhan untuk laporan individu.');

        $this->assertDatabaseHas('audit_logs', ['action' => 'report.individual.viewed']);
    }

    public function test_laporan_individu_tidak_dapat_diakses_siswa(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $class = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027']);
        $roster = StudentRoster::create([
            'nis' => 'NIS-7A-002',
            'student_name' => 'Siswa Uji',
            'class_id' => $class->class_id,
            'student_status' => 'active',
            'user_id' => $student->user_id,
        ]);

        $this->actingAs($student)
            ->get(route('counselor.reports.student', $roster))
            ->assertForbidden();
    }

    public function test_dashboard_guru_bk_menampilkan_statistik(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $this->createComplaint(['category' => 'akademik', 'feeling' => 'cemas', 'is_urgent' => true]);

        $this->actingAs($counselor)
            ->get(route('counselor.dashboard'))
            ->assertOk()
            ->assertSee('Statistik kategori keluhan')
            ->assertSee('Statistik perasaan')
            ->assertSee('Pesan belum dibaca');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createComplaint(array $overrides = []): Complaint
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        return Complaint::create(array_merge([
            'student_user_id' => $student->user_id,
            'feeling' => 'cemas',
            'category' => 'akademik',
            'content' => 'Isi keluhan uji laporan.',
            'is_urgent' => false,
        ], $overrides));
    }
}
