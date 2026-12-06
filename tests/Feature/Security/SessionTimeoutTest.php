<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Batas sesi V2 sama untuk kedua role: idle 30 menit dan absolut 12 jam.
 */
class SessionTimeoutTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_sesi_idle_lebih_dari_30_menit_diakhiri(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT);

        $response = $this->actingAs($user)
            ->withSession([
                'auth.login_at' => now()->subMinutes(10)->getTimestamp(),
                'auth.last_activity' => now()->subMinutes(31)->getTimestamp(),
            ])
            ->get(route('dashboard'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_batas_absolut_12_jam_diakhiri_untuk_kedua_role(): void
    {
        foreach ([User::ROLE_STUDENT, User::ROLE_TEACHER] as $role) {
            $user = $this->makeUser($role, ['email' => 'sesi.'.$role.'@sapa-jiwa.test']);

            $response = $this->actingAs($user)
                ->withSession([
                    'auth.login_at' => now()->subHours(13)->getTimestamp(),
                    'auth.last_activity' => now()->getTimestamp(),
                ])
                ->get(route('dashboard'));

            $response->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_sesi_aktif_tetap_berjalan(): void
    {
        $user = $this->makeUser(User::ROLE_TEACHER);

        $this->actingAs($user)
            ->withSession([
                'auth.login_at' => now()->subHours(1)->getTimestamp(),
                'auth.last_activity' => now()->subMinutes(2)->getTimestamp(),
            ])
            ->get(route('dashboard'))
            ->assertOk();

        $this->assertAuthenticatedAs($user);
    }
}
