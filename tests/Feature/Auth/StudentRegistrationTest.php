<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class StudentRegistrationTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    private const PASSWORD = 'PasswordPendaftar!2026';

    public function test_siswa_dapat_mendaftar_dan_akun_dibuat_belum_terverifikasi(): void
    {
        Notification::fake();

        $response = $this->post(route('register'), [
            'name' => '  Siswa Pendaftar  ',
            'email' => 'Pendaftar@SAPA-JIWA.TEST',
            'role' => User::ROLE_STUDENT,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ]);

        $user = User::where('email', 'pendaftar@sapa-jiwa.test')->first();

        $this->assertNotNull($user);
        $this->assertSame('Siswa Pendaftar', $user->name);
        $this->assertSame(User::ROLE_STUDENT, $user->role);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        $this->assertNotSame(self::PASSWORD, $user->password);
        $this->assertGuest();
        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas('verification_email', 'pendaftar@sapa-jiwa.test');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_guru_dapat_mendaftar_dengan_role_teacher(): void
    {
        Notification::fake();

        $this->post(route('register'), $this->payload([
            'name' => 'Guru Pendaftar',
            'email' => 'guru.pendaftar@sapa-jiwa.test',
            'role' => User::ROLE_TEACHER,
        ]))->assertRedirect(route('verification.notice'));

        $this->assertDatabaseHas('users', [
            'email' => 'guru.pendaftar@sapa-jiwa.test',
            'role' => User::ROLE_TEACHER,
            'email_verified_at' => null,
        ]);
    }

    public function test_role_admin_dan_counselor_ditolak(): void
    {
        Notification::fake();

        foreach ([User::ROLE_SYSTEM_ADMIN, User::ROLE_COUNSELOR, 'admin', 'guru'] as $role) {
            $this->post(route('register'), $this->payload([
                'email' => 'role.'.$role.'@sapa-jiwa.test',
                'role' => $role,
            ]))->assertSessionHasErrors('role');
        }

        $this->assertSame(0, User::count());
        Notification::assertNothingSent();
    }

    public function test_email_duplikat_tanpa_memandang_kapitalisasi_ditolak(): void
    {
        Notification::fake();
        $this->makeUser(User::ROLE_STUDENT, ['email' => 'sudah.ada@sapa-jiwa.test']);

        $this->post(route('register'), $this->payload([
            'email' => 'SUDAH.ADA@SAPA-JIWA.TEST',
        ]))->assertSessionHasErrors('email');

        $this->assertSame(1, User::count());
        Notification::assertNothingSent();
    }

    public function test_email_tidak_valid_ditolak(): void
    {
        $this->post(route('register'), $this->payload([
            'email' => 'bukan-email',
        ]))->assertSessionHasErrors('email');

        $this->assertSame(0, User::count());
    }

    public function test_password_kurang_dari_15_karakter_ditolak(): void
    {
        $this->post(route('register'), $this->payload([
            'password' => 'pendek123',
            'password_confirmation' => 'pendek123',
        ]))->assertSessionHasErrors('password');

        $this->assertSame(0, User::count());
    }

    public function test_password_lebih_dari_72_byte_ditolak(): void
    {
        $tooLong = str_repeat('a', 73);

        $this->post(route('register'), $this->payload([
            'password' => $tooLong,
            'password_confirmation' => $tooLong,
        ]))->assertSessionHasErrors('password');

        $this->assertSame(0, User::count());
    }

    public function test_konfirmasi_password_harus_cocok(): void
    {
        $this->post(route('register'), $this->payload([
            'password_confirmation' => 'PasswordBerbeda!2026',
        ]))->assertSessionHasErrors('password');

        $this->assertSame(0, User::count());
    }

    public function test_halaman_daftar_hanya_menawarkan_siswa_dan_guru(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Siswa')
            ->assertSee('Guru')
            ->assertSee('bukan layanan anonim')
            ->assertSee('verifikasi email')
            ->assertDontSee('system_admin')
            ->assertDontSee('counselor')
            ->assertDontSee('Pengelola Sistem');
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Pengguna Uji',
            'email' => 'pengguna.uji@sapa-jiwa.test',
            'role' => User::ROLE_STUDENT,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ], $overrides);
    }
}
