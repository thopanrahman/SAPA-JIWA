<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_tautan_reset_dikirim_untuk_email_terdaftar_tanpa_memandang_kapitalisasi(): void
    {
        Notification::fake();

        $user = $this->makeUser(User::ROLE_TEACHER, ['email' => 'reset.guru@sapa-jiwa.test']);

        $this->post(route('password.email'), ['email' => 'RESET.GURU@SAPA-JIWA.TEST'])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_respons_tetap_sama_untuk_email_tidak_terdaftar(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'tidak-ada@sapa-jiwa.test'])
            ->assertSessionHas('status');

        Notification::assertNothingSent();
        $this->assertSame(
            'Jika email terdaftar, tautan reset password sudah dikirim. Periksa kotak masuk Anda.',
            session('status'),
        );
    }

    public function test_password_dapat_direset_dengan_token_valid(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT, [
            'email' => 'reset.siswa@sapa-jiwa.test',
            'must_change_password' => true,
        ]);

        $token = Password::broker()->createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => 'RESET.SISWA@SAPA-JIWA.TEST',
            'password' => 'PasswordBaruYangPanjang',
            'password_confirmation' => 'PasswordBaruYangPanjang',
        ])->assertRedirect(route('login'));

        $fresh = $user->fresh();
        $this->assertTrue(Hash::check('PasswordBaruYangPanjang', $fresh->password));
        $this->assertFalse($fresh->must_change_password);
    }

    public function test_token_tidak_valid_ditolak(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT, ['email' => 'reset.gagal@sapa-jiwa.test']);

        $this->post(route('password.store'), [
            'token' => 'token-palsu',
            'email' => 'reset.gagal@sapa-jiwa.test',
            'password' => 'PasswordBaruYangPanjang',
            'password_confirmation' => 'PasswordBaruYangPanjang',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_password_baru_kurang_dari_15_karakter_ditolak(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT, ['email' => 'reset.pendek@sapa-jiwa.test']);
        $token = Password::broker()->createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'pendek123',
            'password_confirmation' => 'pendek123',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
