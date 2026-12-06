<?php

namespace Tests\Feature\Student;

use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Keluhan V2 hanya dapat dilihat pemiliknya. Tidak ada role pendamping
 * atau administrator yang memiliki akses lintas pengguna.
 */
class ComplaintAccessTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_pemilik_hanya_melihat_keluhannya_sendiri(): void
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

    public function test_guru_tidak_memiliki_akses_ke_keluhan_pengguna_lain(): void
    {
        $teacher = $this->makeUser(User::ROLE_TEACHER);
        $student = $this->makeUser(User::ROLE_STUDENT);

        $teacherComplaint = $this->createComplaint($teacher, ['content' => 'Cerita milik guru.']);
        $studentComplaint = $this->createComplaint($student, ['content' => 'Cerita milik siswa.']);

        $this->actingAs($teacher)
            ->get(route('student.complaints.index'))
            ->assertOk()
            ->assertSee('Cerita milik guru.')
            ->assertDontSee('Cerita milik siswa.');

        $this->actingAs($teacher)
            ->get(route('student.complaints.show', $studentComplaint))
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('student.complaints.show', $teacherComplaint))
            ->assertForbidden();
    }

    public function test_tidak_ada_route_keluhan_lintas_pengguna(): void
    {
        $user = $this->makeUser(User::ROLE_TEACHER);

        $this->actingAs($user)->get('/bk/keluhan')->assertNotFound();
        $this->actingAs($user)->get('/admin/keluhan')->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createComplaint(User $owner, array $overrides = []): Complaint
    {
        return Complaint::create(array_merge([
            'student_user_id' => $owner->user_id,
            'feeling' => 'sedih',
            'category' => 'akademik',
            'content' => 'Isi keluhan uji.',
            'is_urgent' => false,
        ], $overrides));
    }
}
