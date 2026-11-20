<?php

namespace Tests\Feature\Chat;

use App\Models\Conversation;
use App\Models\SchoolClass;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Tampilan Dashboard Siswa, Dashboard Guru BK, dan Ruang Chat (Tahap 5).
 *
 * Fokus pada data aktual yang ditampilkan dan larangan klaim palsu
 * (status online / statistik), bukan pada duplikasi test otorisasi.
 */
class ChatUiTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    private function assignStudentToCounselor(User $student, User $counselor): Conversation
    {
        $conversation = Conversation::create(['student_user_id' => $student->user_id]);

        $this->actingAs($student)
            ->post(route('student.conversation.assign'), ['teacher_user_id' => $counselor->user_id])
            ->assertSessionHasNoErrors();

        return $conversation;
    }

    public function test_dashboard_siswa_menampilkan_identitas_roster_dan_pendamping_aktual(): void
    {
        $class = SchoolClass::create(['class_name' => '8B', 'academic_year' => '2026/2027']);
        $student = $this->makeUser(User::ROLE_STUDENT);
        StudentRoster::create([
            'nis' => '22045117',
            'student_name' => 'Nadia Putri',
            'class_id' => $class->class_id,
            'student_status' => 'active',
            'user_id' => $student->user_id,
        ]);

        $counselor = $this->makeUser(User::ROLE_COUNSELOR, ['name' => 'Bu Rina Kartika']);
        $conversation = $this->assignStudentToCounselor($student, $counselor);

        $this->actingAs($counselor)
            ->post(route('messages.store', $conversation), ['content' => 'Halo, bagaimana kabarmu?']);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('8B')
            ->assertSee('22045117')
            ->assertSee('Bu Rina Kartika')
            ->assertSee('Buka Ruang Chat')
            ->assertSee('Pesan belum dibaca');
    }

    public function test_dashboard_guru_bk_menampilkan_percakapan_dan_prioritas_aktual(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT, ['name' => 'Bagas Pratama']);
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $conversation = $this->assignStudentToCounselor($student, $counselor);

        $this->actingAs($student)
            ->post(route('messages.store', $conversation), ['content' => 'Saya butuh bantuan.', 'is_urgent' => 1]);

        $this->actingAs($counselor)
            ->get(route('counselor.dashboard'))
            ->assertOk()
            ->assertSee('Bagas Pratama')
            ->assertSee('Percakapan aktif')
            ->assertSee('ditandai prioritas');

        $this->actingAs($counselor)
            ->get(route('counselor.conversations.index'))
            ->assertOk()
            ->assertSee('Bagas Pratama')
            ->assertSee('Pesan prioritas');
    }

    public function test_halaman_chat_menampilkan_status_dibaca_dan_penanda_prioritas(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $conversation = $this->assignStudentToCounselor($student, $counselor);

        $this->actingAs($student)
            ->post(route('messages.store', $conversation), ['content' => 'Pesan penting saya.', 'is_urgent' => 1]);

        // Guru BK membuka percakapan sehingga pesan ditandai terbaca.
        $this->actingAs($counselor)->get(route('counselor.conversations.show', $conversation))->assertOk();

        $this->actingAs($student)
            ->get(route('student.conversation.show'))
            ->assertOk()
            ->assertSee('Pesan penting saya.')
            ->assertSee('Dibaca')
            ->assertSee('Prioritas');
    }

    public function test_halaman_chat_tidak_mengklaim_online_tanpa_bukti_koneksi(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $this->assignStudentToCounselor($student, $counselor);

        $this->actingAs($student)
            ->get(route('student.conversation.show'))
            ->assertOk()
            ->assertSee('Menghubungkan real-time')
            ->assertDontSee('pengguna online');
    }
}
