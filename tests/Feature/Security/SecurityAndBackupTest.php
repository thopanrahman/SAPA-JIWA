<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityAndBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_keamanan_dikirim(): void
    {
        $response = $this->get(route('bantuan'));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    public function test_backup_dry_run_menampilkan_rencana(): void
    {
        $this->artisan('sapa:backup', ['--dry-run' => true])
            ->expectsOutputToContain('Rencana backup')
            ->assertSuccessful();
    }

    public function test_daftar_backup_dapat_dijalankan(): void
    {
        $this->artisan('sapa:backup:list')->assertSuccessful();
    }

    public function test_restore_menolak_tanpa_force(): void
    {
        $this->artisan('sapa:restore', ['file' => 'tidak-ada.dump'])
            ->expectsOutputToContain('destruktif')
            ->assertFailed();
    }

    public function test_restore_menolak_berkas_tidak_ada_walau_dengan_force(): void
    {
        $this->artisan('sapa:restore', ['file' => 'tidak-ada.dump', '--force' => true])
            ->expectsOutputToContain('tidak ditemukan')
            ->assertFailed();
    }
}
