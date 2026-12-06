<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * V2 hanya memiliki role `student` dan `teacher` dengan pengalaman yang sama.
 * Seluruh route, halaman, dan navigasi administratif V1 (Pengelola Sistem/Guru BK)
 * harus benar-benar tidak tersedia, bukan sekadar disembunyikan di UI.
 */
class DataGovernanceTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_route_administratif_dan_guru_bk_v1_tidak_lagi_terdaftar(): void
    {
        $legacyRouteNames = [
            'admin.dashboard',
            'admin.users.index',
            'admin.users.show',
            'admin.classes.index',
            'admin.rosters.index',
            'admin.rosters.import.preview',
            'admin.audit.index',
            'admin.audit.ledger',
            'admin.backup.index',
            'admin.alerts.index',
            'admin.settings.index',
            'admin.settings.update',
            'counselor.students.index',
            'counselor.students.show',
            'counselor.students.destroy',
            'counselor.conversations.index',
            'counselor.activation-codes.index',
            'counselor.reports.index',
        ];

        foreach ($legacyRouteNames as $routeName) {
            $this->assertFalse(Route::has($routeName), "Route V1 {$routeName} tidak boleh terdaftar di V2.");
        }
    }

    public function test_kedua_role_tidak_dapat_mengakses_jalur_administratif_maupun_guru_bk(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $teacher = $this->makeUser(User::ROLE_TEACHER);

        $legacyPaths = [
            '/admin',
            '/admin/dashboard',
            '/admin/pengguna',
            '/admin/kelas',
            '/admin/roster',
            '/admin/audit',
            '/admin/backup',
            '/admin/pengaturan',
            '/bk',
            '/bk/siswa',
            '/bk/percakapan',
            '/bk/kode-aktivasi',
            '/bk/laporan',
        ];

        foreach ([$student, $teacher] as $user) {
            foreach ($legacyPaths as $path) {
                $this->actingAs($user)->get($path)->assertNotFound();
            }
        }
    }

    public function test_dashboard_bersama_tidak_menampilkan_navigasi_governance_atau_kode_aktivasi(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $teacher = $this->makeUser(User::ROLE_TEACHER);

        foreach ([$student, $teacher] as $user) {
            $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

            $response->assertDontSee('Audit Log');
            $response->assertDontSee('Manajemen Pengguna');
            $response->assertDontSee('Roster Siswa');
            $response->assertDontSee('Backup &amp; Pemulihan', false);
            $response->assertDontSee('Konfigurasi Sistem');
            $response->assertDontSee('Kode Aktivasi');
            $response->assertDontSee('Panel Pengelola Sistem');
            $response->assertDontSee('Dashboard Guru BK');
        }
    }
}
