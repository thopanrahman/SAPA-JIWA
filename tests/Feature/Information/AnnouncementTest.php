<?php

namespace Tests\Feature\Information;

use App\Models\Announcement;
use App\Models\MotivationalMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_guru_bk_dapat_membuat_mengubah_dan_menghapus_pengumuman(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);

        $this->actingAs($counselor)->post(route('counselor.announcements.store'), [
            'title' => 'Jadwal Konseling',
            'content' => 'Konseling tersedia setiap Selasa.',
            'publish' => '1',
        ])->assertRedirect(route('counselor.announcements.index'));

        $announcement = Announcement::first();
        $this->assertNotNull($announcement);
        $this->assertNotNull($announcement->published_at);
        $this->assertSame($counselor->user_id, $announcement->author_id);

        $this->actingAs($counselor)->put(route('counselor.announcements.update', $announcement), [
            'title' => 'Jadwal Konseling Diperbarui',
            'content' => 'Konseling tersedia setiap Rabu.',
        ])->assertRedirect();

        $this->assertSame('Jadwal Konseling Diperbarui', $announcement->fresh()->title);
        $this->assertNull($announcement->fresh()->published_at, 'Tanpa centang terbit, pengumuman menjadi draf.');

        $this->actingAs($counselor)
            ->delete(route('counselor.announcements.destroy', $announcement))
            ->assertRedirect();

        $this->assertSame(0, Announcement::count());
    }

    public function test_siswa_hanya_melihat_pengumuman_terbit(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $student = $this->makeUser(User::ROLE_STUDENT);

        $published = Announcement::create([
            'author_id' => $counselor->user_id,
            'title' => 'Pengumuman Terbit',
            'content' => 'Isi pengumuman terbit.',
            'published_at' => now()->subHour(),
        ]);

        $draft = Announcement::create([
            'author_id' => $counselor->user_id,
            'title' => 'Pengumuman Draf',
            'content' => 'Isi draf.',
            'published_at' => null,
        ]);

        $this->actingAs($student)
            ->get(route('student.announcements.index'))
            ->assertOk()
            ->assertSee('Pengumuman Terbit')
            ->assertDontSee('Pengumuman Draf');

        $this->actingAs($student)
            ->get(route('student.announcements.show', $published))
            ->assertOk();

        $this->actingAs($student)
            ->get(route('student.announcements.show', $draft))
            ->assertForbidden();
    }

    public function test_siswa_tidak_dapat_membuat_pengumuman(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($student)->get(route('counselor.announcements.index'))->assertForbidden();
        $this->actingAs($student)->post(route('counselor.announcements.store'), [
            'title' => 'Coba',
            'content' => 'Coba',
        ])->assertForbidden();
    }

    public function test_guru_bk_membuat_pesan_motivasi_dan_siswa_membacanya(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $student = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($counselor)->post(route('counselor.motivations.store'), [
            'content' => 'Tetap semangat, kamu tidak sendiri.',
        ])->assertRedirect();

        $message = MotivationalMessage::first();
        $this->assertNotNull($message);
        $this->assertSame(MotivationalMessage::SOURCE_COUNSELOR, $message->source_type);

        $this->actingAs($student)
            ->get(route('student.motivations.index'))
            ->assertOk()
            ->assertSee('Tetap semangat, kamu tidak sendiri.');

        $this->actingAs($student)->post(route('counselor.motivations.store'), [
            'content' => 'Siswa tidak boleh.',
        ])->assertForbidden();

        $this->actingAs($counselor)
            ->delete(route('counselor.motivations.destroy', $message))
            ->assertRedirect();

        $this->assertSame(0, MotivationalMessage::count());
    }

    public function test_halaman_bantuan_dapat_diakses_tanpa_login(): void
    {
        $this->get(route('help'))
            ->assertOk()
            ->assertSee('Jika Anda dalam bahaya saat ini')
            ->assertSee('bukan layanan darurat');
    }
}
