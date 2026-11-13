<?php

namespace Tests\Feature\Student;

use App\Models\Complaint;
use App\Models\SchoolClass;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class ComplaintAccessTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_siswa_hanya_melihat_keluhannya_sendiri(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $other = $this->makeUser(User::ROLE_STUDENT);

        $mine = $this->createComplaint($owner, ['content' => 'Keluhan milik saya.']);
        $theirs = $this->createComplaint($other, ['content' => 'Keluhan siswa lain.']);

        $this->actingAs($owner)
            ->get(route('student.complaints.index'))
            ->assertOk()
            ->assertSee('Keluhan milik saya.')
            ->assertDontSee('Keluhan siswa lain.');

        $this->actingAs($owner)->get(route('student.complaints.show', $mine))->assertOk();
        $this->actingAs($owner)->get(route('student.complaints.show', $theirs))->assertForbidden();
    }

    public function test_guru_bk_melihat_semua_keluhan(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $studentA = $this->makeUser(User::ROLE_STUDENT);
        $studentB = $this->makeUser(User::ROLE_STUDENT);

        $complaintA = $this->createComplaint($studentA, ['content' => 'Keluhan pertama.']);
        $complaintB = $this->createComplaint($studentB, ['content' => 'Keluhan kedua.']);

        $this->actingAs($counselor)
            ->get(route('counselor.complaints.index'))
            ->assertOk()
            ->assertSee('Keluhan pertama.')
            ->assertSee('Keluhan kedua.');

        $this->actingAs($counselor)->get(route('counselor.complaints.show', $complaintA))->assertOk();
        $this->actingAs($counselor)->get(route('counselor.complaints.show', $complaintB))->assertOk();
    }

    public function test_siswa_tidak_dapat_membuka_halaman_keluhan_guru_bk(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($student)->get(route('counselor.complaints.index'))->assertForbidden();
    }

    public function test_filter_kategori_dan_prioritas_berjalan(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $student = $this->makeUser(User::ROLE_STUDENT);

        $this->createComplaint($student, ['category' => 'akademik', 'content' => 'Keluhan akademik.', 'is_urgent' => false]);
        $this->createComplaint($student, ['category' => 'keluarga', 'content' => 'Keluhan keluarga.', 'is_urgent' => true]);

        $this->actingAs($counselor)
            ->get(route('counselor.complaints.index', ['category' => 'akademik']))
            ->assertOk()
            ->assertSee('Keluhan akademik.')
            ->assertDontSee('Keluhan keluarga.');

        $this->actingAs($counselor)
            ->get(route('counselor.complaints.index', ['urgent' => 1]))
            ->assertOk()
            ->assertSee('Keluhan keluarga.')
            ->assertDontSee('Keluhan akademik.');
    }

    public function test_filter_kelas_dan_pencarian_nis_berjalan(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);

        $classA = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027']);
        $classB = SchoolClass::create(['class_name' => '7B', 'academic_year' => '2026/2027']);

        $studentA = $this->makeUser(User::ROLE_STUDENT, ['name' => 'Siswa Kelas A']);
        $studentB = $this->makeUser(User::ROLE_STUDENT, ['name' => 'Siswa Kelas B']);

        StudentRoster::create([
            'nis' => 'NIS-7A-01', 'student_name' => 'Siswa Kelas A',
            'class_id' => $classA->class_id, 'student_status' => 'active', 'user_id' => $studentA->user_id,
        ]);
        StudentRoster::create([
            'nis' => 'NIS-7B-01', 'student_name' => 'Siswa Kelas B',
            'class_id' => $classB->class_id, 'student_status' => 'active', 'user_id' => $studentB->user_id,
        ]);

        $this->createComplaint($studentA, ['content' => 'Keluhan kelas A.']);
        $this->createComplaint($studentB, ['content' => 'Keluhan kelas B.']);

        $this->actingAs($counselor)
            ->get(route('counselor.complaints.index', ['class_id' => $classA->class_id]))
            ->assertOk()
            ->assertSee('Keluhan kelas A.')
            ->assertDontSee('Keluhan kelas B.');

        $this->actingAs($counselor)
            ->get(route('counselor.complaints.index', ['q' => 'NIS-7B-01']))
            ->assertOk()
            ->assertSee('Keluhan kelas B.')
            ->assertDontSee('Keluhan kelas A.');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createComplaint(User $student, array $overrides = []): Complaint
    {
        return Complaint::create(array_merge([
            'student_user_id' => $student->user_id,
            'feeling' => 'sedih',
            'category' => 'akademik',
            'content' => 'Isi keluhan uji.',
            'is_urgent' => false,
        ], $overrides));
    }
}
