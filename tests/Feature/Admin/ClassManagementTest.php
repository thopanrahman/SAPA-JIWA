<?php

namespace Tests\Feature\Admin;

use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class ClassManagementTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_pengelola_dapat_membuat_kelas(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);

        $this->actingAs($admin)->post(route('admin.classes.store'), [
            'class_name' => '8A',
            'academic_year' => '2026/2027',
            'is_active' => '1',
        ])->assertRedirect(route('admin.classes.index'));

        $this->assertDatabaseHas('classes', [
            'class_name' => '8A',
            'academic_year' => '2026/2027',
            'is_active' => true,
        ]);
    }

    public function test_kelas_ganda_pada_tahun_ajaran_sama_ditolak(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);

        SchoolClass::create(['class_name' => '8A', 'academic_year' => '2026/2027']);

        $this->actingAs($admin)->post(route('admin.classes.store'), [
            'class_name' => '8A',
            'academic_year' => '2026/2027',
        ])->assertSessionHasErrors();
    }

    public function test_guru_bk_tidak_dapat_mengelola_kelas(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);

        $this->actingAs($counselor)->get(route('admin.classes.index'))->assertForbidden();
        $this->actingAs($counselor)->post(route('admin.classes.store'), [
            'class_name' => '8B',
            'academic_year' => '2026/2027',
        ])->assertForbidden();
    }

    public function test_pengelola_dapat_mengubah_kelas(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $class = SchoolClass::create(['class_name' => '9A', 'academic_year' => '2026/2027', 'is_active' => true]);

        $this->actingAs($admin)->put(route('admin.classes.update', $class), [
            'class_name' => '9A',
            'academic_year' => '2026/2027',
            'is_active' => '0',
        ])->assertRedirect(route('admin.classes.index'));

        $this->assertFalse($class->fresh()->is_active);
    }
}
