<?php

namespace Tests\Feature\Student;

use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Pengiriman cerita V2 terbuka untuk kedua role dan tidak memerlukan
 * pemilihan atau penugasan Guru BK.
 */
class ComplaintSubmissionTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_siswa_dapat_mengirim_keluhan(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($student)->get(route('student.complaints.create'))->assertOk()->assertSee('Bagaimana perasaan');

        $response = $this->actingAs($student)->post(route('student.complaints.store'), [
            'feeling' => 'cemas',
            'category' => 'akademik',
            'content' => 'Saya cemas menghadapi ujian minggu depan.',
        ]);

        $complaint = Complaint::first();

        $this->assertNotNull($complaint);
        $this->assertSame($student->user_id, $complaint->student_user_id);
        $this->assertSame('cemas', $complaint->feeling);
        $this->assertSame('akademik', $complaint->category);
        $this->assertFalse($complaint->is_urgent);
        $this->assertNull($complaint->getAttribute('updated_at'));

        $response->assertRedirect(route('student.complaints.show', $complaint));
    }

    public function test_guru_dapat_mengirim_keluhan_sendiri(): void
    {
        $teacher = $this->makeUser(User::ROLE_TEACHER);

        $this->actingAs($teacher)->get(route('student.complaints.create'))->assertOk();

        $this->actingAs($teacher)->post(route('student.complaints.store'), [
            'feeling' => 'lelah',
            'category' => 'pribadi',
            'content' => 'Cerita pribadi dari akun guru.',
        ])->assertRedirect();

        $complaint = Complaint::firstOrFail();
        $this->assertSame($teacher->user_id, $complaint->student_user_id);
        $this->assertSame('Cerita pribadi dari akun guru.', $complaint->content);
    }

    public function test_penanda_prioritas_disimpan(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($student)->post(route('student.complaints.store'), [
            'feeling' => 'sedih',
            'category' => 'pertemanan',
            'content' => 'Saya mengalami perundungan di kelas.',
            'is_urgent' => '1',
        ]);

        $this->assertTrue(Complaint::first()->is_urgent);
    }

    public function test_keluhan_pertama_membuat_satu_percakapan_permanen(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($student)->post(route('student.complaints.store'), [
            'feeling' => 'sedih',
            'category' => 'keluarga',
            'content' => 'Keluhan pertama.',
        ]);

        $this->actingAs($student)->post(route('student.complaints.store'), [
            'feeling' => 'marah',
            'category' => 'lingkungan',
            'content' => 'Keluhan kedua.',
        ]);

        $this->assertSame(2, Complaint::count());
        $this->assertSame(1, Conversation::where('student_user_id', $student->user_id)->count());
    }

    public function test_perasaan_dan_kategori_tidak_valid_ditolak(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($student)->post(route('student.complaints.store'), [
            'feeling' => 'bahagia',
            'category' => 'keuangan',
            'content' => 'Isi keluhan.',
        ])->assertSessionHasErrors(['feeling', 'category']);

        $this->assertSame(0, Complaint::count());
    }

    public function test_isi_keluhan_wajib_diisi(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($student)->post(route('student.complaints.store'), [
            'feeling' => 'senang',
            'category' => 'pribadi',
            'content' => '   ',
        ])->assertSessionHasErrors('content');
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('student.complaints.create'))->assertRedirect(route('login'));
    }

    public function test_keluhan_tidak_memiliki_route_ubah_atau_hapus(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        $complaint = Complaint::create([
            'student_user_id' => $student->user_id,
            'feeling' => 'bingung',
            'category' => 'akademik',
            'content' => 'Keluhan uji.',
        ]);

        $this->actingAs($student)->put("/keluhan/{$complaint->complaint_id}", [])->assertStatus(405);
        $this->actingAs($student)->delete("/keluhan/{$complaint->complaint_id}")->assertStatus(405);
    }
}
