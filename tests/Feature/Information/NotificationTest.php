<?php

namespace Tests\Feature\Information;

use App\Models\Conversation;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Notifikasi V2 hanya milik akun sendiri.
 *
 * Keluhan dan pesan tidak membuat notifikasi lintas pengguna karena tidak ada
 * peran pendamping atau administrator di aplikasi.
 */
class NotificationTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_keluhan_baru_tidak_membuat_notifikasi_lintas_pengguna(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $teacher = $this->makeUser(User::ROLE_TEACHER);

        $this->actingAs($student)->post(route('student.complaints.store'), [
            'feeling' => 'cemas',
            'category' => 'akademik',
            'content' => 'Isi keluhan rahasia yang tidak boleh muncul di notifikasi.',
        ])->assertRedirect();

        $this->assertSame(0, Notification::count());
        $this->assertSame(0, Notification::where('user_id', $teacher->user_id)->count());
    }

    public function test_pesan_chat_tidak_membuat_notifikasi_lintas_pengguna(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $writer = $this->makeUser(User::ROLE_TEACHER);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);

        $this->actingAs($owner)->post(route('messages.store', $conversation), [
            'content' => 'Pesan rahasia pemilik ruang.',
        ])->assertRedirect();

        $this->assertSame(0, Notification::count());
        $this->assertSame(0, Notification::where('user_id', $writer->user_id)->count());
    }

    public function test_pengguna_dapat_menandai_notifikasinya_dibaca(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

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
        $other = $this->makeUser(User::ROLE_TEACHER);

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

    public function test_tandai_semua_notifikasi_dibaca_hanya_untuk_akun_sendiri(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $other = $this->makeUser(User::ROLE_STUDENT);

        foreach (['Satu', 'Dua'] as $label) {
            Notification::create([
                'user_id' => $student->user_id,
                'title' => $label,
                'message' => 'Pesan generik.',
            ]);
        }

        $otherNotification = Notification::create([
            'user_id' => $other->user_id,
            'title' => 'Milik Orang Lain',
            'message' => 'Tidak boleh ikut ditandai.',
        ]);

        $this->actingAs($student)
            ->post(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(
            0,
            Notification::where('user_id', $student->user_id)->whereNull('read_at')->count(),
        );
        $this->assertNull($otherNotification->fresh()->read_at);
    }
}
