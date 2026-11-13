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
        $user = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $this->actingAs($user)
            ->get(route('student.dashboard'))
            ->assertRedirect(route('privacy.show'));
    }

    public function test_persetujuan_disimpan_dan_membuka_akses(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_COUNSELOR]);

        $this->actingAs($user)
            ->post(route('privacy.store'), ['accepted' => '1'])
            ->assertRedirect(route('dashboard'));

        $this->assertTrue(
            PrivacyConsent::where('user_id', $user->user_id)
                ->where('policy_version', config('sapa.privacy_policy_version'))
                ->exists(),
        );

        $this->actingAs($user)
            ->get(route('counselor.dashboard'))
            ->assertOk();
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
        $user = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $this->acceptPrivacy($user, 'versi-lama');

        $this->actingAs($user)
            ->get(route('student.dashboard'))
            ->assertRedirect(route('privacy.show'));
    }

    public function test_pengguna_dengan_persetujuan_versi_aktif_tidak_diarahkan_lagi(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($user)->get(route('student.dashboard'))->assertOk();
    }
}
