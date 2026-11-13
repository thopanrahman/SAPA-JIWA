<?php

namespace Tests\Feature\Information;

use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_keluhan_baru_memberi_notifikasi_kepada_semua_guru_bk_aktif(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $counselorA = $this->makeUser(User::ROLE_COUNSELOR);
        $counselorB = $this->makeUser(User::ROLE_COUNSELOR);
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);

        $this->actingAs($student)->post(route('student.complaints.store'), [
            'feeling' => 'cemas',
            'category' => 'akademik',
            'content' => 'Isi keluhan rahasia yang tidak boleh muncul di notifikasi.',
        ]);

        $this->assertSame(2, Notification::count());
        $this->assertSame(1, Notification::where('user_id', $counselorA->user_id)->count());
        $this->assertSame(1, Notification::where('user_id', $counselorB->user_id)->count());
        $this->assertSame(0, Notification::where('user_id', $admin->user_id)->count());

        $notification = Notification::first();
        $this->assertSame('Ada keluhan baru', $notification->title);
        $this->assertStringNotContainsString('rahasia', $notification->message);
    }

    public function test_keluhan_prioritas_memakai_judul_khusus_tanpa_isi(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $this->makeUser(User::ROLE_COUNSELOR);

        $this->actingAs($student)->post(route('student.complaints.store'), [
            'feeling' => 'marah',
            'category' => 'pertemanan',
            'content' => 'Ada perundungan di kelas.',
            'is_urgent' => '1',
        ]);

        $notification = Notification::first();
        $this->assertSame('Laporan membutuhkan perhatian khusus', $notification->title);
        $this->assertStringNotContainsString('perundungan', $notification->message);
    }

    public function test_pesan_chat_memberi_notifikasi_hanya_kepada_penerima(): void
    {
        [$student, $counselor, $conversation] = $this->assignedConversation();

        $this->actingAs($student)->post(route('messages.store', $conversation), [
            'content' => 'Pesan rahasia siswa.',
        ]);

        $this->assertSame(1, Notification::where('user_id', $counselor->user_id)->count());
        $this->assertSame(0, Notification::where('user_id', $student->user_id)->count());

        $this->actingAs($counselor)->post(route('messages.store', $conversation), [
            'content' => 'Balasan rahasia Guru BK.',
        ]);

        $this->assertSame(1, Notification::where('user_id', $student->user_id)->count());
        $this->assertStringNotContainsString('rahasia', Notification::first()->message);
    }

    public function test_pengguna_dapat_menandai_notifikasinya_dibaca(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $this->makeUser(User::ROLE_COUNSELOR);

        $notification = Notification::create([
            'user_id' => $student->user_id,
            'title' => 'Uji',
            'message' => 'Pesan generik.',
        ]);

        $this->actingAs($student)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Pesan generik.');

        $this->actingAs($student)
            ->post(route('notifications.read', $notification))
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_notifikasi_milik_orang_lain_tidak_dapat_ditandai(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $other = $this->makeUser(User::ROLE_STUDENT);

        $notification = Notification::create([
            'user_id' => $owner->user_id,
            'title' => 'Uji',
            'message' => 'Pesan generik.',
        ]);

        $this->actingAs($other)
            ->post(route('notifications.read', $notification))
            ->assertForbidden();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_tandai_semua_notifikasi_dibaca(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        foreach (['Satu', 'Dua'] as $label) {
            Notification::create([
                'user_id' => $student->user_id,
                'title' => $label,
                'message' => 'Pesan generik.',
            ]);
        }

        $this->actingAs($student)
            ->post(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, Notification::where('user_id', $student->user_id)->whereNull('read_at')->count());
    }

    /**
     * @return array{0: User, 1: User, 2: Conversation}
     */
    private function assignedConversation(): array
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $conversation = Conversation::create(['student_user_id' => $student->user_id]);

        $this->actingAs($student)
            ->post(route('student.conversation.assign'), ['teacher_user_id' => $counselor->user_id]);

        return [$student, $counselor, $conversation];
    }
}
