<?php

namespace Tests\Feature\Information;

use App\Models\Announcement;
use App\Models\MotivationalMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Pengumuman V2 hanya dibaca. Tidak ada antarmuka pembuatan, perubahan,
 * atau penghapusan untuk role mana pun.
 */
class AnnouncementTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_kedua_role_hanya_melihat_pengumuman_terbit(): void
    {
        $author = $this->makeUser(User::ROLE_TEACHER);

        $published = Announcement::create([
            'author_id' => $author->user_id,
            'title' => 'Pengumuman Terbit',
            'content' => 'Isi pengumuman terbit.',
            'published_at' => now()->subHour(),
        ]);

        $draft = Announcement::create([
            'author_id' => $author->user_id,
            'title' => 'Pengumuman Draf',
            'content' => 'Isi draf.',
            'published_at' => null,
        ]);

        foreach ([User::ROLE_STUDENT, User::ROLE_TEACHER] as $role) {
            $reader = $this->makeUser($role, ['email' => 'pengumuman.'.$role.'@sapa-jiwa.test']);

            $this->actingAs($reader)
                ->get(route('student.announcements.index'))
                ->assertOk()
                ->assertSee('Pengumuman Terbit')
                ->assertDontSee('Pengumuman Draf');

            $this->actingAs($reader)
                ->get(route('student.announcements.show', $published))
                ->assertOk();

            $this->actingAs($reader)
                ->get(route('student.announcements.show', $draft))
                ->assertForbidden();
        }
    }

    public function test_tidak_ada_route_kelola_pengumuman_atau_motivasi(): void
    {
        foreach ([
            'counselor.announcements.index',
            'counselor.announcements.store',
            'counselor.announcements.update',
            'counselor.announcements.destroy',
            'counselor.motivations.store',
            'counselor.motivations.destroy',
            'admin.announcements.index',
        ] as $routeName) {
            $this->assertFalse(Route::has($routeName), "Route {$routeName} tidak boleh ada di V2.");
        }

        $teacher = $this->makeUser(User::ROLE_TEACHER);
        $this->actingAs($teacher)->post('/bk/pengumuman', ['title' => 'Coba'])->assertNotFound();
    }

    public function test_pesan_motivasi_sistem_tampil_tanpa_identitas_akun(): void
    {
        $author = $this->makeUser(User::ROLE_TEACHER, ['name' => 'Nama Guru Tersembunyi']);

        MotivationalMessage::create([
            'author_id' => null,
            'source_type' => MotivationalMessage::SOURCE_SYSTEM,
            'content' => 'Tetap semangat, kamu tidak sendiri.',
        ]);

        $this->get(route('messages'))
            ->assertOk()
            ->assertSee('Tetap semangat, kamu tidak sendiri.')
            ->assertDontSee($author->name)
            ->assertDontSee($author->email);
    }

    public function test_halaman_bantuan_dapat_diakses_tanpa_login(): void
    {
        $this->get(route('bantuan'))
            ->assertOk()
            ->assertSee('bukan layanan darurat');
    }
}
