<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class PasswordSecurityTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_password_kurang_dari_15_karakter_ditolak(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT);

        $response = $this->actingAs($user)->from(route('password.change.edit'))->post(route('password.change.update'), [
            'current_password' => 'password',
            'password' => 'pendek123',
            'password_confirmation' => 'pendek123',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_password_15_karakter_dapat_diterima(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT);

        $response = $this->actingAs($user)->post(route('password.change.update'), [
            'current_password' => 'password',
            'password' => 'PasswordBaruYangPanjang',
            'password_confirmation' => 'PasswordBaruYangPanjang',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertTrue(Hash::check('PasswordBaruYangPanjang', $user->fresh()->password));
    }

    public function test_password_saat_ini_harus_benar(): void
    {
        $user = $this->makeUser(User::ROLE_TEACHER);

        $this->actingAs($user)->post(route('password.change.update'), [
            'current_password' => 'bukan-password-saya',
            'password' => 'PasswordBaruYangPanjang',
            'password_confirmation' => 'PasswordBaruYangPanjang',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_kewajiban_ganti_password_berlaku_untuk_siswa_dan_guru(): void
    {
        foreach ([User::ROLE_STUDENT, User::ROLE_TEACHER] as $role) {
            $user = $this->makeUser($role, [
                'email' => 'wajib.'.$role.'@sapa-jiwa.test',
                'must_change_password' => true,
            ]);

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertRedirect(route('password.change.edit'));

            $this->actingAs($user)
                ->get(route('password.change.edit'))
                ->assertOk();
        }
    }

    public function test_setelah_ganti_password_kewajiban_hilang(): void
    {
        $user = $this->makeUser(User::ROLE_TEACHER, ['must_change_password' => true]);

        $this->actingAs($user)->post(route('password.change.update'), [
            'current_password' => 'password',
            'password' => 'PasswordBaruYangPanjang',
            'password_confirmation' => 'PasswordBaruYangPanjang',
        ])->assertRedirect(route('dashboard'));

        $this->assertFalse($user->fresh()->must_change_password);
        $this->actingAs($user->fresh())->get(route('dashboard'))->assertOk();
    }

    public function test_password_melebihi_72_byte_ditolak(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT);
        $tooLong = str_repeat('a', 73);

        $this->actingAs($user)->post(route('password.change.update'), [
            'current_password' => 'password',
            'password' => $tooLong,
            'password_confirmation' => $tooLong,
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_password_baru_harus_berbeda_dari_password_lama(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($user)->post(route('password.change.update'), [
            'current_password' => 'password',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('password');
    }
}
