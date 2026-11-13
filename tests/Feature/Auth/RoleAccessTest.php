<?php

namespace Tests\Feature\Auth;

use App\Models\SchoolClass;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Pengujian akses antar-role dan IDOR lewat URL.
 */
class RoleAccessTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('counselor.dashboard'))->assertRedirect(route('login'));
        $this->get(route('student.dashboard'))->assertRedirect(route('login'));
    }

    public function test_siswa_tidak_dapat_membuka_halaman_guru_bk_maupun_pengelola(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($student)->get(route('student.dashboard'))->assertOk();
        $this->actingAs($student)->get(route('counselor.dashboard'))->assertForbidden();
        $this->actingAs($student)->get(route('counselor.students.index'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_guru_bk_tidak_dapat_membuka_halaman_pengelola(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);

        $this->actingAs($counselor)->get(route('counselor.dashboard'))->assertOk();
        $this->actingAs($counselor)->get(route('counselor.students.index'))->assertOk();
        $this->actingAs($counselor)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($counselor)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($counselor)->get(route('student.dashboard'))->assertForbidden();
    }

    public function test_pengelola_memiliki_hak_operasional_penuh(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $target = $this->makeUser(User::ROLE_COUNSELOR);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.show', $target))->assertOk();
    }

    public function test_siswa_tidak_bisa_membuka_data_pengguna_lain_lewat_id_url(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $victim = $this->makeUser(User::ROLE_COUNSELOR);

        $this->actingAs($student)
            ->get("/admin/users/{$victim->user_id}")
            ->assertForbidden();
    }

    public function test_guru_bk_tidak_bisa_membuka_data_akun_milik_orang_lain(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $other = $this->makeUser(User::ROLE_COUNSELOR);

        $this->actingAs($counselor)
            ->get("/admin/users/{$other->user_id}")
            ->assertForbidden();
    }

    public function test_pengelola_dapat_membuat_akun_guru_bk_dengan_password_awal(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Guru BK Baru',
            'email' => 'bk.baru@sapa-jiwa.test',
            'password' => 'PasswordAwalYangPanjang!1',
            'password_confirmation' => 'PasswordAwalYangPanjang!1',
        ]);

        $created = User::where('email', 'bk.baru@sapa-jiwa.test')->first();

        $this->assertNotNull($created);
        $this->assertSame(User::ROLE_COUNSELOR, $created->role);
        $this->assertTrue($created->must_change_password);
        $response->assertRedirect(route('admin.users.show', $created));
    }

    public function test_guru_bk_melihat_detail_roster_siswa(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);

        $class = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027']);
        $roster = StudentRoster::create([
            'nis' => 'UJI-7A-001',
            'student_name' => 'Siswa Uji Tujuh A',
            'class_id' => $class->class_id,
            'student_status' => 'active',
        ]);

        $this->actingAs($counselor)
            ->get(route('counselor.students.show', $roster))
            ->assertOk()
            ->assertSee('Siswa Uji Tujuh A');
    }
}
