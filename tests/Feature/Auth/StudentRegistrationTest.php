<?php

namespace Tests\Feature\Auth;

use App\Models\ActivationCode;
use App\Models\ActivationCodeUsage;
use App\Models\SchoolClass;
use App\Models\StudentRoster;
use App\Models\User;
use App\Services\ActivationCodeService;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class StudentRegistrationTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    private const PASSWORD = 'PasswordSiswaPanjang!1';

    public function test_siswa_dapat_mendaftar_dengan_nis_dan_kode_valid(): void
    {
        Notification::fake();

        $class = $this->createClass();
        $roster = $this->createRoster($class, 'R-001');
        ['code' => $code, 'plain' => $plain] = $this->createCode($class);

        $response = $this->post(route('register'), [
            'name' => 'Siswa Pendaftar',
            'nis' => $roster->nis,
            'email' => 'pendaftar@sapa-jiwa.test',
            'activation_code' => $plain,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ]);

        $user = User::where('email', 'pendaftar@sapa-jiwa.test')->first();

        $this->assertNotNull($user);
        $this->assertSame(User::ROLE_STUDENT, $user->role);
        $this->assertNull($user->email_verified_at);
        $this->assertSame($user->user_id, $roster->fresh()->user_id);
        $this->assertSame(1, $code->fresh()->used_count);
        $this->assertSame(1, ActivationCodeUsage::where('activation_code_id', $code->activation_code_id)->count());
        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('verification.notice'));

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_nis_tidak_dikenal_ditolak(): void
    {
        $class = $this->createClass();
        ['plain' => $plain] = $this->createCode($class);

        $this->post(route('register'), $this->payload([
            'nis' => 'TIDAK-ADA',
            'activation_code' => $plain,
        ]))->assertSessionHasErrors('nis');

        $this->assertGuest();
        $this->assertSame(0, User::where('role', User::ROLE_STUDENT)->count());
    }

    public function test_siswa_nonaktif_tidak_dapat_mendaftar(): void
    {
        $class = $this->createClass();
        $roster = $this->createRoster($class, 'R-002', ['student_status' => 'inactive']);
        ['plain' => $plain] = $this->createCode($class);

        $this->post(route('register'), $this->payload([
            'nis' => $roster->nis,
            'activation_code' => $plain,
        ]))->assertSessionHasErrors('nis');
    }

    public function test_roster_yang_sudah_punya_akun_tidak_dapat_mendaftar_lagi(): void
    {
        $class = $this->createClass();
        $existing = $this->makeUser(User::ROLE_STUDENT);
        $roster = $this->createRoster($class, 'R-003', ['user_id' => $existing->user_id]);
        ['plain' => $plain] = $this->createCode($class);

        $this->post(route('register'), $this->payload([
            'nis' => $roster->nis,
            'activation_code' => $plain,
        ]))->assertSessionHasErrors('nis');
    }

    public function test_kode_kelas_lain_ditolak(): void
    {
        $classA = $this->createClass('7A');
        $classB = $this->createClass('7B');
        $roster = $this->createRoster($classA, 'R-004');
        ['plain' => $plainB] = $this->createCode($classB);

        $this->post(route('register'), $this->payload([
            'nis' => $roster->nis,
            'activation_code' => $plainB,
        ]))->assertSessionHasErrors('activation_code');
    }

    public function test_kode_kedaluwarsa_ditolak(): void
    {
        $class = $this->createClass();
        $roster = $this->createRoster($class, 'R-005');
        ['code' => $code, 'plain' => $plain] = $this->createCode($class);

        $code->forceFill([
            'created_at' => now()->subDays(10),
            'expires_at' => now()->subDay(),
        ])->save();

        $this->post(route('register'), $this->payload([
            'nis' => $roster->nis,
            'activation_code' => $plain,
        ]))->assertSessionHasErrors('activation_code');
    }

    public function test_kode_dicabut_ditolak(): void
    {
        $class = $this->createClass();
        $roster = $this->createRoster($class, 'R-006');
        ['code' => $code, 'plain' => $plain] = $this->createCode($class);

        $code->forceFill(['revoked_at' => now()])->save();

        $this->post(route('register'), $this->payload([
            'nis' => $roster->nis,
            'activation_code' => $plain,
        ]))->assertSessionHasErrors('activation_code');
    }

    public function test_kuota_habis_ditolak(): void
    {
        $class = $this->createClass();
        $roster = $this->createRoster($class, 'R-007');
        ['code' => $code, 'plain' => $plain] = $this->createCode($class);

        $code->forceFill(['used_count' => $code->max_uses])->save();

        $this->post(route('register'), $this->payload([
            'nis' => $roster->nis,
            'activation_code' => $plain,
        ]))->assertSessionHasErrors('activation_code');
    }

    public function test_email_yang_sudah_dipakai_ditolak(): void
    {
        $class = $this->createClass();
        $roster = $this->createRoster($class, 'R-008');
        ['plain' => $plain] = $this->createCode($class);

        $this->makeUser(User::ROLE_STUDENT, ['email' => 'sudah.ada@sapa-jiwa.test']);

        $this->post(route('register'), $this->payload([
            'nis' => $roster->nis,
            'email' => 'sudah.ada@sapa-jiwa.test',
            'activation_code' => $plain,
        ]))->assertSessionHasErrors('email');
    }

    public function test_password_kurang_dari_15_karakter_ditolak(): void
    {
        $class = $this->createClass();
        $roster = $this->createRoster($class, 'R-009');
        ['plain' => $plain] = $this->createCode($class);

        $this->post(route('register'), $this->payload([
            'nis' => $roster->nis,
            'activation_code' => $plain,
            'password' => 'pendek123',
            'password_confirmation' => 'pendek123',
        ]))->assertSessionHasErrors('password');
    }

    public function test_kode_tidak_dapat_dipakai_dua_kali_untuk_roster_yang_sama(): void
    {
        $class = $this->createClass();
        $roster = $this->createRoster($class, 'R-010');
        ['plain' => $plain] = $this->createCode($class);

        $payload = $this->payload([
            'nis' => $roster->nis,
            'activation_code' => $plain,
        ]);

        $this->post(route('register'), $payload)->assertRedirect(route('verification.notice'));
        $this->post(route('logout'));

        $this->post(route('register'), $payload)->assertSessionHasErrors('nis');
        $this->assertSame(1, User::where('role', User::ROLE_STUDENT)->count());
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Siswa Uji',
            'nis' => 'R-000',
            'email' => 'siswa.uji@sapa-jiwa.test',
            'activation_code' => 'AAAA-BBBB-CCCC',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ], $overrides);
    }

    private function createClass(string $name = '7A'): SchoolClass
    {
        return SchoolClass::create(['class_name' => $name, 'academic_year' => '2026/2027']);
    }

    private function createRoster(SchoolClass $class, string $nis, array $overrides = []): StudentRoster
    {
        return StudentRoster::create(array_merge([
            'nis' => $nis,
            'student_name' => 'Siswa '.$nis,
            'class_id' => $class->class_id,
            'student_status' => 'active',
        ], $overrides));
    }

    private function createCode(SchoolClass $class): array
    {
        // Kuota kode mengikuti jumlah siswa aktif kelas yang belum berakun.
        $pending = StudentRoster::where('class_id', $class->class_id)
            ->where('student_status', 'active')
            ->whereNull('user_id')
            ->count();

        if ($pending === 0) {
            $this->createRoster($class, 'KODE-'.$class->class_id);
        }

        $counselor = $this->makeUser(User::ROLE_COUNSELOR);

        return (new ActivationCodeService)->generate($class, $counselor);
    }
}
