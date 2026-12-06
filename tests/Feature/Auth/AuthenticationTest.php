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

    public function test_halaman_masuk_dapat_dibuka_tanpa_pilihan_role(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk')
            ->assertDontSee('name="role"', false);
    }

    public function test_siswa_dan_guru_dapat_masuk_dengan_email_dan_password(): void
    {
        $this->freezeTime();

        $student = $this->makeUser(User::ROLE_STUDENT, ['email' => 'siswa.masuk@sapa-jiwa.test']);
        $teacher = $this->makeUser(User::ROLE_TEACHER, ['email' => 'guru.masuk@sapa-jiwa.test']);

        $this->post('/login', [
            'email' => 'SISWA.MASUK@SAPA-JIWA.TEST',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($student);
        $this->assertSame(now()->getTimestamp(), session('auth.login_at'));
        $this->post('/logout');

        $this->post('/login', [
            'email' => 'guru.masuk@sapa-jiwa.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($teacher);
        $this->assertSame(User::ROLE_TEACHER, $teacher->fresh()->role);
    }

    public function test_role_dari_request_login_diabaikan(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT, ['email' => 'role.aman@sapa-jiwa.test']);

        $this->post('/login', [
            'email' => 'role.aman@sapa-jiwa.test',
            'password' => 'password',
            'role' => User::ROLE_SYSTEM_ADMIN,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($student);
        $this->assertSame(User::ROLE_STUDENT, $student->fresh()->role);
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
        $this->makeUser(User::ROLE_TEACHER, [
            'email' => 'guru.nonaktif@sapa-jiwa.test',
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => 'guru.nonaktif@sapa-jiwa.test',
            'password' => 'password',
        ]);

        $this->assertGuest();
    }

    public function test_akun_belum_terverifikasi_tidak_dapat_masuk(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT, [
            'email' => 'belum.verifikasi@sapa-jiwa.test',
            'email_verified_at' => null,
        ]);

        $this->post('/login', [
            'email' => 'belum.verifikasi@sapa-jiwa.test',
            'password' => 'password',
        ])
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_logout_mengakhiri_sesi(): void
    {
        $user = $this->makeUser(User::ROLE_TEACHER);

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
