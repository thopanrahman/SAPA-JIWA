<?php

namespace Tests\Feature\Profile;

use App\Models\SchoolClass;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Profil akun V2 untuk kedua role.
 *
 * Hanya nama, email, dan nomor telepon yang dapat diubah. Role dan data
 * identitas lain tidak pernah diterima dari formulir.
 */
class ProfileTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_pengguna_dapat_melihat_profil_sendiri(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT, ['name' => 'Nama Akun Siswa']);
        $this->attachRoster($student, '2026-001', 'VII A');

        $this->actingAs($student)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Nama Akun Siswa')
            ->assertSee($student->email)
            ->assertSee('Peran')
            ->assertDontSee('2026-001');
    }

    public function test_guru_dapat_melihat_profil_sendiri(): void
    {
        $teacher = $this->makeUser(User::ROLE_TEACHER, [
            'name' => 'Guru Uji',
            'phone_number' => '081234567890',
        ]);

        $this->actingAs($teacher)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Guru Uji')
            ->assertSee($teacher->email)
            ->assertSeeText('Guru');
    }

    public function test_pengguna_tidak_dapat_melihat_profil_pengguna_lain(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $other = $this->makeUser(User::ROLE_TEACHER, ['name' => 'Pengguna Lain']);

        // Halaman profil tidak menerima parameter pengguna sama sekali.
        $this->actingAs($student)
            ->get('/profil/'.$other->user_id)
            ->assertNotFound();

        $this->assertFalse(Gate::forUser($student)->allows('view', $other));
        $this->assertTrue(Gate::forUser($student)->allows('view', $student));
    }

    public function test_role_dan_identitas_lain_tidak_dapat_diubah_melalui_profil(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'role' => User::ROLE_TEACHER,
                'nip' => '198001012005011001',
                'is_active' => false,
                'email_verified_at' => now()->toDateTimeString(),
                'nis' => '9999-999',
                'student_name' => 'Nama Karangan',
                'class_id' => 1,
                'academic_year' => '2027/2028',
            ])
            ->assertSessionHasErrors([
                'role',
                'nip',
                'is_active',
                'email_verified_at',
                'nis',
                'student_name',
                'class_id',
                'academic_year',
            ]);

        $fresh = $user->fresh();
        $this->assertSame(User::ROLE_STUDENT, $fresh->role);
        $this->assertTrue($fresh->is_active);
        $this->assertNotNull($fresh->email_verified_at);
    }

    public function test_kedua_role_dapat_memperbarui_nama_dan_nomor_telepon(): void
    {
        foreach ([User::ROLE_STUDENT, User::ROLE_TEACHER] as $role) {
            $user = $this->makeUser($role, ['email' => 'profil.'.$role.'@sapa-jiwa.test']);

            $this->actingAs($user)
                ->put(route('profile.update'), [
                    'name' => 'Nama Baru '.$role,
                    'email' => $user->email,
                    'phone_number' => '0812-3456-7890',
                ])
                ->assertRedirect(route('profile.show'));

            $fresh = $user->fresh();
            $this->assertSame('Nama Baru '.$role, $fresh->name);
            $this->assertSame('0812-3456-7890', $fresh->phone_number);
            $this->assertNotNull($fresh->email_verified_at);

            $this->assertDatabaseHas('audit_logs', [
                'action' => 'profile.updated',
                'target_id' => (string) $user->user_id,
            ]);
        }
    }

    public function test_email_harus_unik_tanpa_memandang_kapitalisasi(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT, ['email' => 'siswa.utama@sapa-jiwa.test']);
        $other = $this->makeUser(User::ROLE_TEACHER, ['email' => 'guru.lain@sapa-jiwa.test']);

        $this->actingAs($student)
            ->put(route('profile.update'), [
                'name' => $student->name,
                'email' => strtoupper($other->email),
            ])
            ->assertSessionHasErrors('email');

        $this->assertSame('siswa.utama@sapa-jiwa.test', $student->fresh()->email);
    }

    public function test_email_baru_tidak_otomatis_terverifikasi(): void
    {
        Notification::fake();

        $student = $this->makeUser(User::ROLE_STUDENT, ['email' => 'email.lama@sapa-jiwa.test']);

        $this->actingAs($student)
            ->put(route('profile.update'), [
                'name' => $student->name,
                'email' => 'Email.Baru@SAPA-JIWA.TEST',
            ])
            ->assertRedirect(route('verification.notice'));

        $fresh = $student->fresh();
        $this->assertSame('email.baru@sapa-jiwa.test', $fresh->email);
        $this->assertNull($fresh->email_verified_at);

        Notification::assertSentTo($fresh, VerifyEmail::class);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'profile.email_changed',
            'target_id' => (string) $student->user_id,
        ]);

        // Email belum terverifikasi: halaman profil terkunci sampai verifikasi.
        $this->actingAs($fresh)
            ->get(route('profile.show'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_halaman_ubah_profil_dapat_dibuka_kedua_role(): void
    {
        foreach ([User::ROLE_STUDENT, User::ROLE_TEACHER] as $role) {
            $user = $this->makeUser($role, ['email' => 'ubah.'.$role.'@sapa-jiwa.test']);

            $this->actingAs($user)
                ->get(route('profile.edit'))
                ->assertOk()
                ->assertSee($user->email);
        }
    }

    public function test_ganti_password_tetap_berjalan(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($student)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee(route('password.change.edit'));

        $this->actingAs($student)->post(route('password.change.update'), [
            'current_password' => 'password',
            'password' => 'PasswordBaruYangPanjang',
            'password_confirmation' => 'PasswordBaruYangPanjang',
        ])->assertRedirect(route('dashboard'));

        $this->assertTrue(Hash::check('PasswordBaruYangPanjang', $student->fresh()->password));
    }

    public function test_pengguna_belum_login_tidak_dapat_membuka_profil(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->put(route('profile.update'), ['email' => 'x@sapa-jiwa.test'])
            ->assertRedirect(route('login'));
    }

    private function attachRoster(
        User $student,
        string $nis = '2026-001',
        string $className = 'VII A',
    ): StudentRoster {
        $class = SchoolClass::create([
            'class_name' => $className,
            'academic_year' => '2026/2027',
            'is_active' => true,
        ]);

        return StudentRoster::create([
            'nis' => $nis,
            'student_name' => 'Nama Roster',
            'class_id' => $class->class_id,
            'student_status' => 'active',
            'user_id' => $student->user_id,
        ]);
    }
}
