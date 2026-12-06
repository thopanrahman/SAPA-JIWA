<?php

namespace Tests\Feature\Student;

use App\Models\MotivationalMessage;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Layout area terautentikasi V2 sama untuk kedua role.
 */
class StudentPagesLayoutTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_dashboard_memakai_layout_dashboard_dan_tanpa_menu_motivasi(): void
    {
        $teacher = $this->makeUser(User::ROLE_TEACHER, ['name' => 'Guru Pendamping']);
        $student = $this->makeUser(User::ROLE_STUDENT);

        MotivationalMessage::create([
            'author_id' => null,
            'source_type' => MotivationalMessage::SOURCE_SYSTEM,
            'content' => 'Langkah kecilmu hari ini sangat berarti.',
        ]);

        $response = $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk();

        $response->assertSee('id="student-sidebar"', false)
            ->assertSee('profileDropdownOpen', false)
            ->assertSee('Profil Saya')
            ->assertSee('Keluar')
            ->assertDontSee('Pesan Motivasi')
            ->assertDontSee('Lihat semua motivasi')
            ->assertDontSee('Langkah kecilmu hari ini sangat berarti.');

        $this->actingAs($student)
            ->get('/siswa/motivasi')
            ->assertNotFound();

        // Halaman bantuan publik tetap tersedia dan bukan area khusus Guru BK.
        $this->get(route('bantuan'))->assertOk();

        // Pesan motivasi sistem tampil di halaman publik tanpa identitas akun.
        $this->get(route('messages'))
            ->assertOk()
            ->assertSee('Langkah kecilmu hari ini sangat berarti.')
            ->assertDontSee($teacher->name)
            ->assertDontSee($teacher->email);
    }

    public function test_halaman_notifikasi_memakai_layout_dashboard_final(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        Notification::create([
            'user_id' => $student->user_id,
            'title' => 'Pesan baru di ruang ceritamu',
            'message' => 'Ada pembaruan pada ruang percakapanmu.',
        ]);

        $this->actingAs($student)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('id="student-sidebar"', false)
            ->assertSee('Pesan baru di ruang ceritamu')
            ->assertSee('Ada pembaruan pada ruang percakapanmu.')
            ->assertDontSee('Pesan Motivasi');
    }

    public function test_halaman_login_memakai_logo_sekolah_dan_tanpa_warna_hijau(): void
    {
        $response = $this->withSession(['status' => 'Anda telah keluar.'])
            ->get(route('login'))
            ->assertOk();

        $response->assertSee('assets/brand/logo/logo-sekolah.png', false)
            ->assertSee('MTS MUHAMMADIYAH 1 SAMARINDA')
            ->assertSee('Daftar')
            ->assertSee('Anda telah keluar.')
            ->assertDontSee('emerald-')
            ->assertDontSee('teal-')
            ->assertDontSee('green-');
    }
}
