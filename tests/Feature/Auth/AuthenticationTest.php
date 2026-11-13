<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_halaman_masuk_dapat_dibuka(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk');
    }

    public function test_pengguna_aktif_dapat_masuk(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT, ['email' => 'siswa.masuk@sapa-jiwa.test']);

        $response = $this->post('/login', [
            'email' => 'siswa.masuk@sapa-jiwa.test',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));
        $this->assertSame(now()->getTimestamp(), session('auth.login_at'));
    }

    public function test_password_salah_ditolak_dengan_pesan_generik(): void
    {
        $this->makeUser(User::ROLE_STUDENT, ['email' => 'siswa.salah@sapa-jiwa.test']);

        $response = $this->from('/login')->post('/login', [
            'email' => 'siswa.salah@sapa-jiwa.test',
            'password' => 'password-salah',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertStringNotContainsString(
            'tidak terdaftar',
            (string) session('errors')?->first('email'),
        );
    }

    public function test_akun_nonaktif_tidak_dapat_masuk(): void
    {
        $this->makeUser(User::ROLE_COUNSELOR, [
            'email' => 'bk.nonaktif@sapa-jiwa.test',
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => 'bk.nonaktif@sapa-jiwa.test',
            'password' => 'password',
        ]);

        $this->assertGuest();
    }

    public function test_logout_mengakhiri_sesi(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT);

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }

    public function test_email_belum_terverifikasi_diarahkan_ke_halaman_verifikasi(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT, ['email_verified_at' => null]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('verification.notice'));
    }
}
