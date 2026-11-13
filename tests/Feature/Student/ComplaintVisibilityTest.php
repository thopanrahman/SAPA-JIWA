<?php

namespace Tests\Feature\Student;

use App\Models\Complaint;
use App\Models\ComplaintVisibility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class ComplaintVisibilityTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_siswa_dapat_menyembunyikan_keluhan_dari_tampilan_sendiri(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $complaint = $this->createComplaint($student);

        $this->actingAs($student)
            ->post(route('student.complaints.toggle-visibility', $complaint))
            ->assertRedirect();

        $this->assertDatabaseHas('complaint_visibilities', [
            'complaint_id' => $complaint->complaint_id,
            'user_id' => $student->user_id,
        ]);

        $this->actingAs($student)
            ->get(route('student.complaints.index'))
            ->assertOk()
            ->assertSee('Disembunyikan');
    }

    public function test_keluhan_tetap_terlihat_oleh_guru_bk(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $complaint = $this->createComplaint($student, ['content' => 'Keluhan yang disembunyikan.']);

        $this->actingAs($student)->post(route('student.complaints.toggle-visibility', $complaint));

        $this->actingAs($counselor)
            ->get(route('counselor.complaints.index'))
            ->assertOk()
            ->assertSee('Keluhan yang disembunyikan.');
    }

    public function test_keluhan_dapat_ditampilkan_kembali(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $complaint = $this->createComplaint($student);

        $this->actingAs($student)->post(route('student.complaints.toggle-visibility', $complaint));
        $this->actingAs($student)->post(route('student.complaints.toggle-visibility', $complaint));

        $this->assertSame(0, ComplaintVisibility::count());
    }

    public function test_siswa_tidak_dapat_menyembunyikan_keluhan_siswa_lain(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $other = $this->makeUser(User::ROLE_STUDENT);
        $complaint = $this->createComplaint($owner);

        $this->actingAs($other)
            ->post(route('student.complaints.toggle-visibility', $complaint))
            ->assertForbidden();

        $this->assertSame(0, ComplaintVisibility::count());
    }

    private function createComplaint(User $student, array $overrides = []): Complaint
    {
        return Complaint::create(array_merge([
            'student_user_id' => $student->user_id,
            'feeling' => 'kecewa',
            'category' => 'pribadi',
            'content' => 'Isi keluhan uji.',
        ], $overrides));
    }
}
