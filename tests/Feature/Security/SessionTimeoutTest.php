<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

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
            ->get(route('student.dashboard'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_batas_absolut_siswa_12_jam_diakhiri(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT);

        $response = $this->actingAs($user)
            ->withSession([
                'auth.login_at' => now()->subHours(13)->getTimestamp(),
                'auth.last_activity' => now()->getTimestamp(),
            ])
            ->get(route('student.dashboard'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_batas_absolut_pengelola_8_jam_diakhiri(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);

        $response = $this->actingAs($admin)
            ->withSession([
                'auth.login_at' => now()->subHours(9)->getTimestamp(),
                'auth.last_activity' => now()->getTimestamp(),
            ])
            ->get(route('admin.dashboard'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_sesi_aktif_tetap_berjalan(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($user)
            ->withSession([
                'auth.login_at' => now()->subHours(1)->getTimestamp(),
                'auth.last_activity' => now()->subMinutes(2)->getTimestamp(),
            ])
            ->get(route('student.dashboard'))
            ->assertOk();

        $this->assertAuthenticatedAs($user);
    }
}
