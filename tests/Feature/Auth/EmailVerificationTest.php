<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_halaman_verifikasi_tampil_untuk_email_belum_terverifikasi(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT, ['email_verified_at' => null]);

        $this->actingAs($user)->get(route('verification.notice'))->assertOk();
    }

    public function test_tautan_bertanda_tangan_menandai_email_terverifikasi(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT, ['email_verified_at' => null]);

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

        $this->actingAs($user)->get($url)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_tautan_tanpa_tanda_tangan_ditolak(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT, ['email_verified_at' => null]);

        $this->actingAs($user)
            ->get("/email/verify/{$user->user_id}/".sha1($user->email))
            ->assertForbidden();
    }
}
