<?php

namespace Tests\Feature\Chat;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\SchoolClass;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Tampilan dashboard bersama dan ruang chat V2.
 *
 * Kedua role memakai halaman yang sama. Ruang chat hanya berisi percakapan
 * milik pemilik akun; tidak ada dashboard Guru BK atau status online palsu.
 */
class ChatUiTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_dashboard_menampilkan_identitas_roster_dan_ruang_chat_aktual(): void
    {
        $class = SchoolClass::create(['class_name' => '8B', 'academic_year' => '2026/2027']);
        $student = $this->makeUser(User::ROLE_STUDENT, ['name' => 'Nadia Putri']);
        StudentRoster::create([
            'nis' => '22045117',
            'student_name' => 'Nadia Putri',
            'class_id' => $class->class_id,
            'student_status' => 'active',
            'user_id' => $student->user_id,
        ]);

        $conversation = Conversation::create(['student_user_id' => $student->user_id]);

        $message = new Message([
            'conversation_id' => $conversation->conversation_id,
            'assignment_id' => null,
            'sender_user_id' => $student->user_id,
            'content' => 'Cerita pertama saya.',
        ]);
        $message->read_at = null;
        $message->save();

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Nadia Putri')
            ->assertSee('8B')
            ->assertSee('Buka Ruang Chat')
            ->assertSee('Pesan belum dibaca')
            ->assertViewHas('chatUnreadCount', 0);
    }

    public function test_dashboard_menghitung_pesan_belum_dibaca_di_ruang_sendiri(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $teacher = $this->makeUser(User::ROLE_TEACHER);

        $conversation = Conversation::create(['student_user_id' => $student->user_id]);

        $message = new Message([
            'conversation_id' => $conversation->conversation_id,
            'assignment_id' => null,
            'sender_user_id' => $teacher->user_id,
            'content' => 'Pesan yang belum dibaca.',
        ]);
        $message->save();

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('chatUnreadCount', 1);
    }

    public function test_halaman_chat_menampilkan_pesan_prioritas_dan_penanda_diedit(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);

        $this->actingAs($owner)->post(route('messages.store', $conversation), [
            'content' => 'Pesan penting saya.',
            'is_urgent' => 1,
        ]);

        $message = Message::firstOrFail();

        $this->actingAs($owner)
            ->patch(route('messages.update', $message), ['content' => 'Pesan penting saya yang sudah diedit.'])
            ->assertRedirect();

        $this->actingAs($owner)
            ->get(route('student.conversation.show'))
            ->assertOk()
            ->assertSee('Pesan penting saya yang sudah diedit.')
            ->assertSee('Prioritas')
            ->assertSee('Diedit')
            ->assertSee('Menghubungkan real-time');
    }

    public function test_siswa_dan_guru_memakai_dashboard_dan_ruang_chat_yang_sama(): void
    {
        foreach ([User::ROLE_STUDENT, User::ROLE_TEACHER] as $role) {
            $user = $this->makeUser($role, [
                'name' => 'Pengguna '.$role,
                'email' => 'chat.'.$role.'@sapa-jiwa.test',
            ]);
            $conversation = Conversation::create(['student_user_id' => $user->user_id]);

            $this->actingAs($user)->post(route('messages.store', $conversation), [
                'content' => 'Pesan dari '.$role.'.',
            ]);

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Pengguna '.$role)
                ->assertSee($user->email);

            $this->actingAs($user)
                ->get(route('student.conversation.show'))
                ->assertOk()
                ->assertSee('Pesan dari '.$role.'.');
        }
    }

    public function test_halaman_chat_tidak_mengklaim_online_tanpa_bukti_koneksi(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        Conversation::create(['student_user_id' => $owner->user_id]);

        $this->actingAs($owner)
            ->get(route('student.conversation.show'))
            ->assertOk()
            ->assertSee('Menghubungkan real-time')
            ->assertDontSee('pengguna online');
    }
}
