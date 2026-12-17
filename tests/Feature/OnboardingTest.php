<?php

namespace Tests\Feature;

use App\Models\PrivacyConsent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    private function createVerifiedUser(string $role = User::ROLE_STUDENT, bool $completedOnboarding = false): User
    {
        $user = User::factory()->create([
            'role' => $role,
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

    public function test_pengguna_baru_siswa_dan_guru_melihat_panduan_video_animasi_otomatis_di_dashboard(): void
    {
        foreach ([User::ROLE_STUDENT, User::ROLE_TEACHER] as $role) {
            $user = $this->createVerifiedUser(role: $role, completedOnboarding: false);

            $response = $this->actingAs($user)->get(route('dashboard'));

            $response->assertOk();
            $response->assertSee('data-auto-open="1"', false);
            $response->assertSee('data-completed="0"', false);
            $response->assertSee('Cara Menggunakan SAPA JIWA');
            $response->assertSee('Scene 1 dari 9');
            $response->assertSee('Mengenal SAPA JIWA');
            $response->assertSee('Tulis Cerita Baru');
            $response->assertSee('Ruang Percakapan Pribadi');
            $response->assertSee('Keluarga');
            $response->assertSee('Lingkungan');
            $response->assertSee('Pribadi');
            $response->assertSee('bukan layanan anonim');
            $response->assertSee('Jeda');
            $response->assertSee('Ulangi');
            $response->assertSee('Scene Berikutnya');
            $response->assertSee('Lewati');
            $response->assertSee('Mulai Menggunakan SAPA JIWA');
            $response->assertSee('Panduan Pengguna');
        }
    }

    public function test_menyelesaikan_atau_melewati_onboarding_menyimpan_status_dan_tidak_muncul_otomatis_saat_login_berikutnya(): void
    {
        $user = $this->createVerifiedUser(role: User::ROLE_STUDENT, completedOnboarding: false);

        $this->actingAs($user)
            ->postJson(route('onboarding.complete'), ['completed' => true])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'completed' => true,
            ]);

        $user->refresh();
        $this->assertNotNull($user->onboarding_completed_at);

        // Simulasi logout lalu login kembali: panduan animasi tidak boleh auto-open lagi.
        $this->post(route('logout'));

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('data-auto-open="0"', false);
        $response->assertSee('data-completed="1"', false);
        $response->assertSee('data-open-onboarding', false);
    }

    public function test_halaman_beranda_menampilkan_container_video_panduan_inline_tanpa_popup(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Lihat Cara Penggunaan');
        $response->assertSee('id="panduan-penggunaan"', false);
        $response->assertSee('Kenali Cara Menggunakan SAPA JIWA');
        $response->assertSee('data-mode="inline"', false);
        $response->assertSee('data-auto-play="1"', false);
        $response->assertSee('Lewati Panduan');
        $response->assertSee('tidak otomatis dibaca Guru BK');
        $response->assertDontSee('role="dialog"', false);
    }

    public function test_halaman_butuh_bantuan_menyediakan_tombol_buka_ulang_panduan_interaktif(): void
    {
        $response = $this->get(route('bantuan'));

        $response->assertOk();
        $response->assertSee('Putar Panduan Aplikasi');
        $response->assertSee('Lihat Daftar Situasi');
        $response->assertSee('Baca Penjelasan');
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
