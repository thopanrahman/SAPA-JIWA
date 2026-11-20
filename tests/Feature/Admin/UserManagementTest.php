<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Batas wewenang Manajemen Akun Pengelola Sistem (Tahap 4).
 */
class UserManagementTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_pengelola_tidak_dapat_menonaktifkan_akun_sendiri(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);

        $this->actingAs($admin)
            ->post(route('admin.users.toggle-active', $admin))
            ->assertSessionHasErrors('status');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_akun_pengelola_lain_tidak_dapat_dinonaktifkan(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $otherAdmin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);

        $this->actingAs($admin)
            ->post(route('admin.users.toggle-active', $otherAdmin))
            ->assertSessionHasErrors('status');

        $this->assertTrue($otherAdmin->fresh()->is_active);
    }

    public function test_pengelola_dapat_menonaktifkan_akun_guru_bk(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);

        $this->actingAs($admin)
            ->post(route('admin.users.toggle-active', $counselor))
            ->assertSessionHasNoErrors();

        $this->assertFalse($counselor->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.deactivated',
            'target_id' => (string) $counselor->user_id,
        ]);
    }

    public function test_guru_bk_tidak_dapat_menonaktifkan_akun(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $target = $this->makeUser(User::ROLE_COUNSELOR);

        $this->actingAs($counselor)
            ->post(route('admin.users.toggle-active', $target))
            ->assertForbidden();

        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_status_dashboard_hanya_mengklaim_koneksi_database(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Database Terhubung')
            ->assertDontSee('Layanan Aplikasi Aktif')
            ->assertDontSee('Sistem Berjalan');
    }

    public function test_role_tidak_dapat_diubah_lewat_pembuatan_akun(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Guru BK Uji',
            'email' => 'guru.bk.uji@sapa-jiwa.test',
            'password' => 'PasswordAwalYangPanjang!1',
            'password_confirmation' => 'PasswordAwalYangPanjang!1',
            'role' => User::ROLE_SYSTEM_ADMIN,
            'nip' => '198001012005011009',
        ])->assertSessionHasNoErrors();

        $created = User::where('email', 'guru.bk.uji@sapa-jiwa.test')->firstOrFail();

        $this->assertSame(User::ROLE_COUNSELOR, $created->role);
        $this->assertNull($created->nip);
    }
}
