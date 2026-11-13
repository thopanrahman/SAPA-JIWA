<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class LoginThrottleTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_login_dikunci_setelah_lima_kegagalan(): void
    {
        $this->makeUser(User::ROLE_STUDENT, ['email' => 'throttle@sapa-jiwa.test']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from('/login')->post('/login', [
                'email' => 'throttle@sapa-jiwa.test',
                'password' => 'password-salah',
            ]);
        }

        $response = $this->from('/login')->post('/login', [
            'email' => 'throttle@sapa-jiwa.test',
            'password' => 'password-salah',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk',
            (string) session('errors')?->first('email'),
        );
        $this->assertGuest();
    }

    public function test_kunci_terbuka_setelah_masa_tunggu(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT, ['email' => 'throttle2@sapa-jiwa.test']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => 'throttle2@sapa-jiwa.test',
                'password' => 'password-salah',
            ]);
        }

        Carbon::setTestNow(now()->addMinutes(16));

        $this->post('/login', [
            'email' => 'throttle2@sapa-jiwa.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_berhasil_tidak_meninggalkan_penghitung(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT, ['email' => 'throttle3@sapa-jiwa.test']);

        $this->post('/login', [
            'email' => 'throttle3@sapa-jiwa.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->post('/logout');
        $this->assertGuest();
    }
}
