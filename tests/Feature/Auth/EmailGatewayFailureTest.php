<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class EmailGatewayFailureTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    private const TEST_URL = 'https://script.google.com/macros/s/AKfycb_test_failure/exec';

    private const TEST_SECRET = 'secret-gateway-yang-tidak-boleh-bocor-ke-frontend-12345';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('mail.default', 'google_apps_script');
        config()->set('services.google_apps_script.url', self::TEST_URL);
        config()->set('services.google_apps_script.secret', self::TEST_SECRET);
        config()->set('services.google_apps_script.timeout', 10);
    }

    public function test_kegagalan_gateway_saat_registrasi_tidak_menghasilkan_500_dan_akun_tetap_belum_terverifikasi(): void
    {
        Http::fake([
            self::TEST_URL => Http::response(['ok' => false, 'code' => 'QUOTA_EXCEEDED', 'message' => 'Kuota habis'], 200),
        ]);

        $response = $this->post(route('register'), [
            'name' => 'Responden Uji Gagal',
            'email' => 'responden.gagal@example.test',
            'role' => User::ROLE_STUDENT,
            'password' => 'PasswordPanjangAman#2026',
            'password_confirmation' => 'PasswordPanjangAman#2026',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHasErrors('email');

        $user = User::where('email', 'responden.gagal@example.test')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->email_verified_at);
        $this->assertGuest();

        // Akun yang email verifikasinya gagal dikirim tetap tidak boleh login.
        $this->post('/login', [
            'email' => 'responden.gagal@example.test',
            'password' => 'PasswordPanjangAman#2026',
        ])->assertRedirect(route('verification.notice'));

        $this->assertGuest();
    }

    public function test_kegagalan_gateway_saat_kirim_ulang_verifikasi_memberi_pesan_jelas_tanpa_500(): void
    {
        Http::fake([
            self::TEST_URL => Http::response([], 503),
        ]);

        $user = $this->makeUser(User::ROLE_TEACHER, [
            'email' => 'guru.gagal@example.test',
            'email_verified_at' => null,
        ]);

        $this->from(route('verification.notice'))
            ->post(route('verification.send'), ['email' => $user->email])
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHasErrors('email');

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_kegagalan_gateway_saat_lupa_password_memberi_pesan_jelas_tanpa_500(): void
    {
        Http::fake([
            self::TEST_URL => Http::response([], 500),
        ]);

        $user = $this->makeUser(User::ROLE_STUDENT, [
            'email' => 'lupa.gagal@example.test',
        ]);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');
    }

    public function test_secret_dan_url_gateway_tidak_pernah_bocor_ke_halaman_frontend(): void
    {
        foreach ([route('home'), route('register'), route('login'), route('verification.notice'), route('password.request')] as $url) {
            $html = (string) $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString(self::TEST_SECRET, $html);
            $this->assertStringNotContainsString(self::TEST_URL, $html);
        }
    }
}
