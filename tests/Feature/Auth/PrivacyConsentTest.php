<?php

namespace Tests\Feature\Auth;

use App\Models\PrivacyConsent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class PrivacyConsentTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_pengguna_tanpa_persetujuan_diarahkan_ke_halaman_privasi(): void
    {
        foreach ([User::ROLE_STUDENT, User::ROLE_TEACHER] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertRedirect(route('privacy.show'));
        }
    }

    public function test_persetujuan_disimpan_dan_membuka_akses_untuk_kedua_role(): void
    {
        foreach ([User::ROLE_STUDENT, User::ROLE_TEACHER] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->post(route('privacy.store'), ['accepted' => '1'])
                ->assertRedirect(route('dashboard'));

            $this->assertTrue(
                PrivacyConsent::where('user_id', $user->user_id)
                    ->where('policy_version', config('sapa.privacy_policy_version'))
                    ->exists(),
            );

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk();
        }
    }

    public function test_centang_persetujuan_wajib(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $this->actingAs($user)
            ->from(route('privacy.show'))
            ->post(route('privacy.store'), [])
            ->assertSessionHasErrors('accepted');

        $this->assertSame(0, PrivacyConsent::count());
    }

    public function test_versi_kebijakan_baru_memaksa_persetujuan_ulang(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $this->acceptPrivacy($user, 'versi-lama');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('privacy.show'));
    }

    public function test_pengguna_dengan_persetujuan_versi_aktif_tidak_diarahkan_lagi(): void
    {
        $user = $this->makeUser(User::ROLE_TEACHER);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }
}
