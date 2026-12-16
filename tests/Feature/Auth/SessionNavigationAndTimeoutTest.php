<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class SessionNavigationAndTimeoutTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_skenario_a_siswa_dan_guru_dapat_kembali_ke_beranda_dan_masuk_dashboard_lagi_tanpa_login_ulang(): void
    {
        foreach ([User::ROLE_STUDENT, User::ROLE_TEACHER] as $role) {
            $user = $this->makeUser($role, ['onboarding_completed_at' => now()]);

            $this->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect(route('dashboard'));

            // 1. Dashboard menampilkan tombol Kembali ke Beranda menuju `/`.
            $this->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Kembali ke Beranda')
                ->assertSee('href="'.route('home').'"', false);

            // 2. Berpindah ke Beranda tidak mengeluarkan pengguna dan navbar menampilkan tombol Dashboard.
            $this->get(route('home'))
                ->assertOk()
                ->assertSee(route('dashboard'), false)
                ->assertSee('Dashboard');

            $this->assertAuthenticatedAs($user);

            // 3. Kembali ke Dashboard berhasil tanpa perlu login ulang.
            $this->get(route('dashboard'))->assertOk();

            $this->post('/logout');
            $this->assertGuest();
        }
    }

    public function test_skenario_b_session_kedaluwarsa_setelah_30_menit_tidak_aktif_dan_mengarahkan_ke_login(): void
    {
        config(['session.lifetime' => 30]);
        $this->freezeTime();

        $user = $this->makeUser(User::ROLE_STUDENT, ['onboarding_completed_at' => now()]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $oldSessionId = session()->getId();
        $oldCsrfToken = session()->token();

        // Berpindah ke Beranda — sesi masih aktif.
        $this->get(route('home'))->assertOk();
        $this->assertAuthenticatedAs($user);

        // Tidak ada aktivitas selama 30 menit.
        $this->travel(30)->minutes();

        // Akses Dashboard setelah 30 menit idle -> diarahkan ke login & sesi lama diinvalidasi.
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Sesi berakhir karena tidak ada aktivitas. Silakan masuk kembali.');

        $this->assertGuest();
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->assertNotSame($oldCsrfToken, session()->token());

        // Login kembali dapat mengakses Dashboard seperti biasa.
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_skenario_c_aktivitas_memperpanjang_masa_berlaku_session_sebelum_30_menit(): void
    {
        config(['session.lifetime' => 30]);
        $this->freezeTime();

        $user = $this->makeUser(User::ROLE_STUDENT, ['onboarding_completed_at' => now()]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        // Setelah 20 menit, pengguna aktif mengakses halaman -> last_activity diperbarui.
        $this->travel(20)->minutes();
        $this->get(route('student.complaints.index'))->assertOk();
        $this->assertAuthenticatedAs($user);

        // 20 menit berikutnya (total 40 menit dari login, namun hanya 20 menit sejak aktivitas terakhir)
        // sesi tetap aktif dan Dashboard tetap bisa dibuka.
        $this->travel(20)->minutes();
        $this->get(route('dashboard'))->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_skenario_d_logout_menginvalidasi_session_dan_dashboard_meminta_login_ulang(): void
    {
        $user = $this->makeUser(User::ROLE_TEACHER, ['onboarding_completed_at' => now()]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $oldSessionId = session()->getId();
        $oldCsrfToken = session()->token();

        $this->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->assertNotSame($oldCsrfToken, session()->token());

        // Mengakses Dashboard langsung setelah logout harus diarahkan ke login.
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_request_json_setelah_session_kedaluwarsa_mengembalikan_401(): void
    {
        config(['session.lifetime' => 30]);
        $this->freezeTime();

        $user = $this->makeUser(User::ROLE_STUDENT, ['onboarding_completed_at' => now()]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->travel(31)->minutes();

        $this->postJson(route('onboarding.complete'))
            ->assertUnauthorized();

        $this->assertGuest();
    }

    public function test_tamu_tidak_dapat_mengakses_dashboard_langsung(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }
}
