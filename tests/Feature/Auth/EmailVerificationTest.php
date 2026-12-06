<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_halaman_verifikasi_dapat_dibuka_tanpa_login(): void
    {
        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Verifikasi email');
    }

    public function test_tautan_bertanda_tangan_menandai_email_terverifikasi_lalu_mengarahkan_ke_login(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT, ['email_verified_at' => null]);

        $url = URL::signedRoute('verification.verify', [
            'id' => $user->user_id,
            'hash' => sha1($user->email),
        ]);

        $this->get($url)
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'email.verified']);
    }

    public function test_tautan_bertanda_tangan_saat_login_mengarah_ke_dashboard(): void
    {
        $user = $this->makeUser(User::ROLE_TEACHER, ['email_verified_at' => null]);

        $url = URL::signedRoute('verification.verify', [
            'id' => $user->user_id,
            'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)->get($url)->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_hash_tidak_cocok_ditolak(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT, ['email_verified_at' => null]);

        $url = URL::signedRoute('verification.verify', [
            'id' => $user->user_id,
            'hash' => sha1('email-lain@example.test'),
        ]);

        $this->get($url)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_tautan_tanpa_tanda_tangan_ditolak(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT, ['email_verified_at' => null]);

        $this->get("/email/verify/{$user->user_id}/".sha1($user->email))
            ->assertForbidden();

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_pengiriman_ulang_mengirim_notifikasi_baru_dengan_feedback_jelas(): void
    {
        Notification::fake();

        $user = $this->makeUser(User::ROLE_STUDENT, ['email_verified_at' => null]);

        $this->from(route('verification.notice'))
            ->post(route('verification.send'), ['email' => strtoupper($user->email)])
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', 'Tautan verifikasi baru sudah dikirim. Periksa kotak masuk dan folder spam.');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_email_tidak_ditemukan_mendapat_feedback_jelas(): void
    {
        Notification::fake();

        $this->from(route('verification.notice'))
            ->post(route('verification.send'), ['email' => 'tidak.ada@sapa-jiwa.test'])
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    public function test_email_sudah_terverifikasi_tidak_dikirimi_ulang(): void
    {
        Notification::fake();

        $user = $this->makeUser(User::ROLE_TEACHER);

        $this->from(route('verification.notice'))
            ->post(route('verification.send'), ['email' => $user->email])
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    public function test_pengiriman_ulang_dibatasi_rate_limiter(): void
    {
        Notification::fake();

        $user = $this->makeUser(User::ROLE_STUDENT, ['email_verified_at' => null]);

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->from(route('verification.notice'))
                ->post(route('verification.send'), ['email' => $user->email])
                ->assertRedirect(route('verification.notice'));
        }

        $this->from(route('verification.notice'))
            ->post(route('verification.send'), ['email' => $user->email])
            ->assertTooManyRequests();
    }

    public function test_pengguna_terverifikasi_yang_membuka_halaman_verifikasi_diarahkan_ke_dashboard(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertRedirect(route('dashboard'));
    }
}
