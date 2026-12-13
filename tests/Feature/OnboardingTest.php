<?php

namespace Tests\Feature;

use App\Models\PrivacyConsent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    private function createVerifiedStudent(bool $completedOnboarding = false): User
    {
        $user = User::factory()->create([
            'role' => User::ROLE_STUDENT,
            'email_verified_at' => now(),
            'must_change_password' => false,
            'onboarding_completed_at' => $completedOnboarding ? now() : null,
            'is_active' => true,
        ]);

        PrivacyConsent::create([
            'user_id' => $user->user_id,
            'policy_version' => (string) config('sapa.privacy_policy_version', '1.0'),
            'accepted_at' => now(),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
        ]);

        return $user;
    }

    public function test_pengguna_baru_melihat_onboarding_otomatis_di_dashboard_dengan_delapan_langkah(): void
    {
        $user = $this->createVerifiedStudent(completedOnboarding: false);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('data-auto-open="1"', false);
        $response->assertSee('data-completed="0"', false);
        $response->assertSee('Mengenal SAPA JIWA');
        $response->assertSee('Langkah 1 dari 8');
        $response->assertSee('Mulai dari ringkasan harianmu');
        $response->assertSee('Temukan semua menu penting');
        $response->assertSee('Kenali perasaan, temukan kata penguat');
        $response->assertSee('Pilih satu kategori, tanpa menghakimi');
        $response->assertSee('Tulis dengan bahasamu sendiri');
        $response->assertSee('Lanjutkan lewat Percakapan');
        $response->assertSee('Atur identitas dan keamanan akun');
        $response->assertSee('Jangan lewatkan kabar penting');
        $response->assertSee('Keluarga');
        $response->assertSee('Lingkungan');
        $response->assertSee('Pribadi');
        $response->assertSee('bukan layanan anonim');
        $response->assertSee('Selanjutnya');
        $response->assertSee('Kembali');
        $response->assertSee('Lewati');
        $response->assertSee('Selesai');
        $response->assertSee('Panduan Pengguna');
    }

    public function test_menyelesaikan_atau_melewati_onboarding_menyimpan_status_dan_tidak_muncul_otomatis_saat_login_berikutnya(): void
    {
        $user = $this->createVerifiedStudent(completedOnboarding: false);

        $this->actingAs($user)
            ->postJson(route('onboarding.complete'), ['completed' => true])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'completed' => true,
            ]);

        $user->refresh();
        $this->assertNotNull($user->onboarding_completed_at);

        // Simulasi logout lalu login kembali: onboarding tidak boleh auto-open lagi.
        $this->post(route('logout'));

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('data-auto-open="0"', false);
        $response->assertSee('data-completed="1"', false);
        $response->assertSee('data-open-onboarding', false);
    }

    public function test_halaman_butuh_bantuan_menyediakan_tombol_buka_ulang_panduan_interaktif(): void
    {
        $response = $this->get(route('bantuan'));

        $response->assertOk();
        $response->assertSee('Buka Panduan Interaktif');
        $response->assertSee('data-open-onboarding', false);
        $response->assertSee('sapa-onboarding-root', false);
        $response->assertSee('data-auto-open="0"', false);
    }

    public function test_tamu_tidak_dapat_memanggil_endpoint_selesai_onboarding(): void
    {
        $this->postJson(route('onboarding.complete'))
            ->assertUnauthorized();
    }
}
