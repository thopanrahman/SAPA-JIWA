<?php

namespace Tests\Feature\Student;

use App\Models\Complaint;
use App\Models\ComplaintVisibility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Penyembunyian V2 hanya memengaruhi tampilan akun pemilik. Data keluhan
 * tetap tersimpan dan tidak pernah dibagikan ke akun lain.
 */
class ComplaintVisibilityTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_pemilik_dapat_menyembunyikan_keluhan_dari_tampilan_sendiri(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $complaint = $this->createComplaint($owner);

        $this->actingAs($owner)
            ->post(route('student.complaints.toggle-visibility', $complaint))
            ->assertRedirect();

        $this->assertDatabaseHas('complaint_visibilities', [
            'complaint_id' => $complaint->complaint_id,
            'user_id' => $owner->user_id,
        ]);

        $this->actingAs($owner)
            ->get(route('student.complaints.index'))
            ->assertOk()
            ->assertSee('Disembunyikan');
    }

    public function test_keluhan_tetap_tersimpan_setelah_disembunyikan(): void
    {
        $owner = $this->makeUser(User::ROLE_TEACHER);
        $complaint = $this->createComplaint($owner, ['content' => 'Keluhan yang disembunyikan.']);

        $this->actingAs($owner)->post(route('student.complaints.toggle-visibility', $complaint));

        $this->assertDatabaseHas('complaints', [
            'complaint_id' => $complaint->complaint_id,
            'content' => 'Keluhan yang disembunyikan.',
        ]);

        $this->actingAs($owner)
            ->get(route('student.complaints.show', $complaint))
            ->assertOk()
            ->assertSee('Keluhan yang disembunyikan.');
    }

    public function test_keluhan_dapat_ditampilkan_kembali(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $complaint = $this->createComplaint($owner);

        $this->actingAs($owner)->post(route('student.complaints.toggle-visibility', $complaint));
        $this->actingAs($owner)->post(route('student.complaints.toggle-visibility', $complaint));

        $this->assertSame(0, ComplaintVisibility::count());
    }

    public function test_pengguna_lain_tidak_dapat_menyembunyikan_keluhan_orang_lain(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $other = $this->makeUser(User::ROLE_TEACHER);
        $complaint = $this->createComplaint($owner);

        $this->actingAs($other)
            ->post(route('student.complaints.toggle-visibility', $complaint))
            ->assertForbidden();

        $this->assertSame(0, ComplaintVisibility::count());
    }

    private function createComplaint(User $owner, array $overrides = []): Complaint
    {
        return Complaint::create(array_merge([
            'student_user_id' => $owner->user_id,
            'feeling' => 'kecewa',
            'category' => 'pribadi',
            'content' => 'Isi keluhan uji.',
        ], $overrides));
    }
}
