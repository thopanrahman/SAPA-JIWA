<?php

namespace Tests\Feature\Admin;

use App\Models\SchoolClass;
use App\Models\StudentClassHistory;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class RosterImportTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_impor_csv_membuat_roster_dan_riwayat_kelas(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $class = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027']);

        $csv = "nis,student_name,class_name,academic_year,student_status\n"
            ."1001,Siswa Impor Satu,7A,2026/2027,active\n"
            ."1002,Siswa Impor Dua,7A,2026/2027,active\n";

        $file = UploadedFile::fake()->createWithContent('roster.csv', $csv);

        $this->actingAs($admin)
            ->post(route('admin.rosters.import.preview'), ['file' => $file])
            ->assertOk()
            ->assertSee('Siswa Impor Satu')
            ->assertSee('2 valid');

        $this->actingAs($admin)
            ->post(route('admin.rosters.import.confirm'))
            ->assertRedirect(route('admin.rosters.index'));

        $this->assertSame(2, StudentRoster::count());
        $this->assertSame(2, StudentClassHistory::where('class_id', $class->class_id)->count());
    }

    public function test_baris_bermasalah_dilaporkan_dan_tidak_disimpan(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027']);

        $csv = "nis,student_name,class_name,academic_year\n"
            ."2001,Siswa Valid,7A,2026/2027\n"
            ."2002,Siswa Kelas Salah,9Z,2026/2027\n"
            ."2001,Siswa Duplikat,7A,2026/2027\n";

        $this->actingAs($admin)
            ->post(route('admin.rosters.import.preview'), [
                'file' => UploadedFile::fake()->createWithContent('roster.csv', $csv),
            ])
            ->assertOk()
            ->assertSee('tidak ditemukan')
            ->assertSee('duplikat');

        $this->actingAs($admin)->post(route('admin.rosters.import.confirm'));

        $this->assertSame(1, StudentRoster::count());
        $this->assertDatabaseHas('student_rosters', ['nis' => '2001']);
    }

    public function test_impor_xlsx_didukung(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027']);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['nis', 'student_name', 'class_name', 'academic_year'],
            ['3001', 'Siswa Xlsx', '7A', '2026/2027'],
        ]);

        $path = tempnam(sys_get_temp_dir(), 'roster').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        $file = new UploadedFile(
            $path,
            'roster.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );

        $this->actingAs($admin)
            ->post(route('admin.rosters.import.preview'), ['file' => $file])
            ->assertOk()
            ->assertSee('Siswa Xlsx');

        $this->actingAs($admin)->post(route('admin.rosters.import.confirm'));

        $this->assertDatabaseHas('student_rosters', ['nis' => '3001']);

        @unlink($path);
    }

    public function test_perpindahan_kelas_dicatat_tanpa_menghapus_akun(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $oldClass = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027']);
        $newClass = SchoolClass::create(['class_name' => '7B', 'academic_year' => '2026/2027']);

        $student = $this->makeUser(User::ROLE_STUDENT);
        $roster = StudentRoster::create([
            'nis' => '4001',
            'student_name' => 'Siswa Pindah',
            'class_id' => $oldClass->class_id,
            'student_status' => 'active',
            'user_id' => $student->user_id,
        ]);
        $history = new StudentClassHistory([
            'student_roster_id' => $roster->student_roster_id,
            'class_id' => $oldClass->class_id,
            'source' => 'impor-roster',
        ]);
        $history->started_at = now()->subMonth();
        $history->save();

        $csv = "nis,student_name,class_name,academic_year\n"
            ."4001,Siswa Pindah,7B,2026/2027\n";

        $this->actingAs($admin)->post(route('admin.rosters.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('roster.csv', $csv),
        ]);
        $this->actingAs($admin)->post(route('admin.rosters.import.confirm'));

        $roster->refresh();
        $this->assertSame($newClass->class_id, $roster->class_id);
        $this->assertSame($student->user_id, $roster->user_id);
        $this->assertNotNull($history->fresh()->ended_at);
        $this->assertSame(2, StudentClassHistory::where('student_roster_id', $roster->student_roster_id)->count());
    }

    public function test_impor_tidak_menghapus_roster_yang_tidak_ada_di_berkas(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $class = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027']);

        StudentRoster::create([
            'nis' => '5001',
            'student_name' => 'Siswa Lama',
            'class_id' => $class->class_id,
            'student_status' => 'active',
        ]);

        $csv = "nis,student_name,class_name,academic_year\n5002,Siswa Baru,7A,2026/2027\n";
        $this->actingAs($admin)->post(route('admin.rosters.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('roster.csv', $csv),
        ]);
        $this->actingAs($admin)->post(route('admin.rosters.import.confirm'));

        $this->assertDatabaseHas('student_rosters', ['nis' => '5001']);
        $this->assertDatabaseHas('student_rosters', ['nis' => '5002']);
    }

    public function test_guru_bk_tidak_dapat_mengimpor_roster(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);

        $this->actingAs($counselor)->get(route('admin.rosters.import'))->assertForbidden();
    }
}
