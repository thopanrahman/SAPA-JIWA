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
        $user = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($user)->post(route('password.change.update'), [
            'current_password' => 'bukan-password-saya',
            'password' => 'PasswordBaruYangPanjang',
            'password_confirmation' => 'PasswordBaruYangPanjang',
        ])->assertSessionHasErrors('current_password');
    }

    public function test_guru_bk_wajib_mengganti_password_awal(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR, ['must_change_password' => true]);

        $this->actingAs($counselor)
            ->get(route('counselor.dashboard'))
            ->assertRedirect(route('password.change.edit'));

        $this->actingAs($counselor)
            ->get(route('password.change.edit'))
            ->assertOk();
    }

    public function test_setelah_ganti_password_kewajiban_hilang(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR, ['must_change_password' => true]);

        $this->actingAs($counselor)->post(route('password.change.update'), [
            'current_password' => 'password',
            'password' => 'PasswordBaruYangPanjang',
            'password_confirmation' => 'PasswordBaruYangPanjang',
        ])->assertRedirect(route('dashboard'));

        $this->assertFalse($counselor->fresh()->must_change_password);
        $this->actingAs($counselor->fresh())->get(route('counselor.dashboard'))->assertOk();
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
    }
}
