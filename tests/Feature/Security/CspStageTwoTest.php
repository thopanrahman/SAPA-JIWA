<?php

namespace Tests\Feature\Security;

use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\SchoolClass;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Verifikasi pengerasan CSP Tahap 2 pada halaman V2:
 * - `script-src 'self'` tanpa `'unsafe-inline'` dan tanpa `'unsafe-eval'` (@alpinejs/csp).
 * - `style-src 'self'` tanpa `'unsafe-inline'` dan tanpa Google Fonts CDN.
 * - `font-src 'self' data:` dengan seluruh font disajikan secara self-hosted (Fontsource OFL-1.1).
 * - Seluruh template Blade bebas dari inline script/handler/style, tag `<style>`, CDN font,
 *   dan ekspresi Alpine.js yang tidak kompatibel dengan `@alpinejs/csp`.
 * - Halaman publik serta area bersama kedua role tidak memuat komponen dashboard
 *   Guru BK/Pengelola Sistem yang sudah tidak dirutekan di V2.
 */
class CspStageTwoTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_csp_tahap_2_ketat_tanpa_unsafe_eval_unsafe_inline_dan_cdn_font_pada_semua_halaman_v2(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $teacher = $this->makeUser(User::ROLE_TEACHER);

        $class = SchoolClass::create([
            'class_name' => '7A',
            'academic_year' => '2026/2027',
            'is_active' => true,
        ]);

        StudentRoster::create([
            'nis' => '2026999',
            'student_name' => $student->name,
            'class_id' => $class->class_id,
            'student_status' => 'active',
            'user_id' => $student->user_id,
        ]);

        $complaint = Complaint::create([
            'student_user_id' => $student->user_id,
            'feeling' => 'cemas',
            'category' => 'akademik',
            'content' => 'Keluhan uji untuk verifikasi CSP Tahap 2 pada semua tampilan V2.',
        ]);

        Conversation::create(['student_user_id' => $student->user_id]);
        Conversation::create(['student_user_id' => $teacher->user_id]);

        $responses = [
            // Publik & autentikasi
            'home' => $this->get(route('home')),
            'login' => $this->get(route('login')),
            'register' => $this->get(route('register')),
            'forgot-password' => $this->get(route('password.request')),
            'kenali-perasaan' => $this->get(route('kenali-perasaan')),
            'story' => $this->get(route('story')),
            'messages' => $this->get(route('messages')),
            'bantuan' => $this->get(route('bantuan')),
            'tentang' => $this->get(route('tentang')),

            // Area bersama role student
            'dashboard.student' => $this->actingAs($student)->get(route('dashboard')),
            'complaints.index' => $this->actingAs($student)->get(route('student.complaints.index')),
            'complaints.create' => $this->actingAs($student)->get(route('student.complaints.create')),
            'complaints.show' => $this->actingAs($student)->get(route('student.complaints.show', $complaint)),
            'conversation.show' => $this->actingAs($student)->get(route('student.conversation.show')),
            'profile.show' => $this->actingAs($student)->get(route('profile.show')),
            'profile.edit' => $this->actingAs($student)->get(route('profile.edit')),
            'notifications.index' => $this->actingAs($student)->get(route('notifications.index')),
            'announcements.index' => $this->actingAs($student)->get(route('student.announcements.index')),
            'issue-reports.create' => $this->actingAs($student)->get(route('issue-reports.create')),
            'password.change.edit' => $this->actingAs($student)->get(route('password.change.edit')),

            // Area bersama role teacher
            'dashboard.teacher' => $this->actingAs($teacher)->get(route('dashboard')),
            'conversation.teacher' => $this->actingAs($teacher)->get(route('student.conversation.show')),
            'profile.teacher' => $this->actingAs($teacher)->get(route('profile.show')),
            'profile.edit.teacher' => $this->actingAs($teacher)->get(route('profile.edit')),
            'announcements.teacher' => $this->actingAs($teacher)->get(route('student.announcements.index')),
        ];

        foreach ($responses as $label => $response) {
            $response->assertOk();

            $csp = (string) $response->headers->get('Content-Security-Policy');
            $directives = $this->parseCspDirectives($csp);

            $this->assertArrayHasKey('script-src', $directives, "script-src wajib ada pada {$label}.");
            $this->assertStringContainsString("'self'", $directives['script-src'], "script-src wajib memuat 'self' pada {$label}.");
            $this->assertStringNotContainsString("'unsafe-inline'", $directives['script-src'], "script-src tidak boleh memuat 'unsafe-inline' pada {$label}.");
            $this->assertStringNotContainsString("'unsafe-eval'", $directives['script-src'], "script-src tidak boleh memuat 'unsafe-eval' pada {$label}.");

            $this->assertArrayHasKey('style-src', $directives, "style-src wajib ada pada {$label}.");
            $this->assertStringContainsString("'self'", $directives['style-src'], "style-src wajib memuat 'self' pada {$label}.");
            $this->assertStringNotContainsString("'unsafe-inline'", $directives['style-src'], "style-src tidak boleh memuat 'unsafe-inline' pada {$label}.");
            $this->assertStringNotContainsString('fonts.googleapis.com', $directives['style-src'], "style-src tidak boleh memuat Google Fonts pada {$label}.");

            $this->assertArrayHasKey('font-src', $directives, "font-src wajib ada pada {$label}.");
            $this->assertStringContainsString("'self'", $directives['font-src'], "font-src wajib memuat 'self' pada {$label}.");
            $this->assertStringNotContainsString('fonts.gstatic.com', $directives['font-src'], "font-src tidak boleh memuat fonts.gstatic.com pada {$label}.");
            $this->assertStringNotContainsString('fonts.bunny.net', $directives['font-src'], "font-src tidak boleh memuat fonts.bunny.net pada {$label}.");

            $html = (string) $response->getContent();
            $this->assertSame(0, preg_match('/<script(?![^>]*\bsrc=)[^>]*>/i', $html), "Ditemukan <script> inline pada {$label}.");
            $this->assertSame(0, preg_match('/(?<![A-Za-z0-9_:-])on[a-z]+\s*=/i', $html), "Ditemukan handler event inline pada {$label}.");
            $this->assertSame(0, preg_match('/<style\b/i', $html), "Ditemukan blok <style> pada {$label}.");
            $this->assertSame(0, preg_match('/(?<![A-Za-z0-9_:-])style\s*=/i', $html), "Ditemukan atribut inline style= pada {$label}.");
            $this->assertStringNotContainsString('fonts.googleapis.com', $html, "HTML masih memuat Google Fonts pada {$label}.");
            $this->assertStringNotContainsString('fonts.gstatic.com', $html, "HTML masih memuat fonts.gstatic.com pada {$label}.");
            $this->assertStringNotContainsString('fonts.bunny.net', $html, "HTML masih memuat fonts.bunny.net pada {$label}.");

            // V2 hanya memiliki satu pengalaman bersama; komponen dashboard V1
            // tidak boleh muncul kembali di halaman yang dapat diakses.
            $this->assertStringNotContainsString('x-data="appShell"', $html, "Komponen appShell V1 muncul pada {$label}.");
            $this->assertStringNotContainsString('x-data="bkShell"', $html, "Komponen bkShell V1 muncul pada {$label}.");
            $this->assertStringNotContainsString('x-data="counselorDashboardStats"', $html, "Komponen dashboard Guru BK muncul pada {$label}.");
        }
    }

    public function test_seluruh_template_blade_bebas_inline_style_font_eksternal_dan_ekspresi_alpine_non_csp(): void
    {
        $viewsRoot = resource_path('views');
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsRoot));

        $scannedCount = 0;
        $styleBlocks = [];
        $inlineStyleAttrs = [];
        $stringBindStyles = [];
        $externalFonts = [];
        $inlineXData = [];
        $forbiddenAlpineExprs = [];

        foreach ($iterator as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $scannedCount++;
            $relative = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
            $content = (string) file_get_contents($file->getPathname());

            if (preg_match('/<style\b/i', $content) === 1) {
                $styleBlocks[] = $relative;
            }

            if (preg_match('/(?<![A-Za-z0-9_:-])style\s*=/i', $content) === 1) {
                $inlineStyleAttrs[] = $relative;
            }

            if (preg_match('/(?:x-bind)?:style\s*=\s*["\']\s*`/i', $content) === 1) {
                $stringBindStyles[] = $relative;
            }

            if (preg_match('/fonts\.(?:googleapis|gstatic|bunny)\.(?:com|net)/i', $content) === 1) {
                $externalFonts[] = $relative;
            }

            // Setiap x-data harus merujuk ke nama komponen terdaftar (identifier murni, tanpa objek inline).
            if (preg_match_all('/\bx-data\s*=\s*(["\'])(.*?)\1/s', $content, $xDataMatches)) {
                foreach ($xDataMatches[2] as $expr) {
                    if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', trim($expr))) {
                        $inlineXData[] = "{$relative}: {$expr}";
                    }
                }
            }

            // Audit semua direktif Alpine.js dari pola yang tidak didukung @alpinejs/csp.
            if (preg_match_all('/(?:x-(?:show|text|html|if|for|init|effect|model(?:\.[a-z0-9]+)*|on:[a-z0-9.-]+|bind:[a-z0-9-]+)|:[a-z0-9-]+|@[a-z0-9.-]+)\s*=\s*(["\'])(.*?)\1/si', $content, $dirMatches)) {
                foreach ($dirMatches[2] as $expr) {
                    if (preg_match('/\b(?:localStorage|window|document|JSON|fetch|setInterval|URL|Math|Object|const|let|var|function)\b|\?\.|\?\?|=>|;|`|@js\(/i', $expr) === 1) {
                        $forbiddenAlpineExprs[] = "{$relative}: {$expr}";
                    }
                }
            }
        }

        $this->assertGreaterThanOrEqual(80, $scannedCount, 'Audit rekursif wajib memindai seluruh template Blade yang tersisa.');
        $this->assertSame([], $styleBlocks, 'Masih ada blok <style>: '.implode(', ', $styleBlocks));
        $this->assertSame([], $inlineStyleAttrs, 'Masih ada atribut style= inline: '.implode(', ', $inlineStyleAttrs));
        $this->assertSame([], $stringBindStyles, 'Masih ada :style bertipe string/template literal: '.implode(', ', $stringBindStyles));
        $this->assertSame([], $externalFonts, 'Masih ada referensi CDN font eksternal: '.implode(', ', $externalFonts));
        $this->assertSame([], $inlineXData, 'Ditemukan x-data non-CSP (bukan nama komponen terdaftar): '.implode(' | ', $inlineXData));
        $this->assertSame([], $forbiddenAlpineExprs, 'Ditemukan ekspresi Alpine non-CSP: '.implode(' | ', $forbiddenAlpineExprs));
    }

    public function test_dependensi_frontend_dan_aset_vite_memakai_alpine_csp_dan_font_self_hosted(): void
    {
        $packageJson = json_decode((string) file_get_contents(base_path('package.json')), true, 512, JSON_THROW_ON_ERROR);
        $allDeps = array_merge($packageJson['dependencies'] ?? [], $packageJson['devDependencies'] ?? []);

        $this->assertArrayHasKey('@alpinejs/csp', $allDeps, '@alpinejs/csp wajib terpasang di package.json.');
        $this->assertArrayNotHasKey('alpinejs', $allDeps, 'Paket alpinejs non-CSP tidak boleh lagi terpasang di package.json.');
        $this->assertArrayHasKey('@fontsource-variable/plus-jakarta-sans', $allDeps);
        $this->assertArrayHasKey('@fontsource-variable/space-grotesk', $allDeps);
        $this->assertArrayHasKey('@fontsource-variable/nunito', $allDeps);

        $viteConfig = (string) file_get_contents(base_path('vite.config.js'));
        $this->assertStringNotContainsString('bunny', $viteConfig);

        $appJs = (string) file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("from '@alpinejs/csp'", $appJs);
        $this->assertStringNotContainsString("from 'alpinejs'", $appJs);

        $manifestPath = public_path('build/manifest.json');
        $this->assertFileExists($manifestPath, 'Build Vite (public/build/manifest.json) wajib tersedia.');

        $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        $builtJsFile = public_path('build/'.($manifest['resources/js/app.js']['file'] ?? ''));
        $builtCssFile = public_path('build/'.($manifest['resources/css/app.css']['file'] ?? ''));

        $this->assertFileExists($builtJsFile);
        $this->assertFileExists($builtCssFile);

        $builtJs = (string) file_get_contents($builtJsFile);
        $this->assertStringNotContainsString('new Function', $builtJs, 'Bundel JS hasil build tidak boleh mengandung new Function.');

        $builtCss = (string) file_get_contents($builtCssFile);
        $this->assertStringContainsString('Plus Jakarta Sans Variable', $builtCss);
        $this->assertStringContainsString('Space Grotesk Variable', $builtCss);
        $this->assertStringContainsString('Nunito Variable', $builtCss);
        $this->assertStringNotContainsString('fonts.googleapis.com', $builtCss);
        $this->assertStringNotContainsString('fonts.gstatic.com', $builtCss);

        $woff2Files = glob(public_path('build/assets/*.woff2')) ?: [];
        $this->assertNotEmpty($woff2Files, 'Berkas font self-hosted (.woff2) wajib dihasilkan di public/build/assets.');
    }

    public function test_halaman_interaktif_kritis_terhubung_ke_komponen_alpine_csp_dan_alur_bisnis_tanpa_regresi(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $teacher = $this->makeUser(User::ROLE_TEACHER);

        Conversation::create(['student_user_id' => $student->user_id]);
        Conversation::create(['student_user_id' => $teacher->user_id]);

        // 1. Login memakai submitState & passwordToggle.
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('x-data="submitState"', false)
            ->assertSee('x-data="passwordToggle"', false);

        // 2. Pesan untuk Jiwa memakai publicShell & dialog native; template
        //    halaman juga memakai komponen pesanUntukJiwaPage.
        $this->get(route('messages'))
            ->assertOk()
            ->assertSee('x-data="publicShell"', false)
            ->assertSee('data-dialog-target=', false);

        $renderedPesanPage = view('pages.pesan-untuk-jiwa')->render();
        $this->assertStringContainsString('x-data="pesanUntukJiwaPage"', $renderedPesanPage);
        $this->assertStringContainsString('data-quotes=', $renderedPesanPage);
        $this->assertStringContainsString('data-msg-title=', $renderedPesanPage);

        // 3. Kedua role memakai form keluhan bersama.
        foreach ([$student, $teacher] as $user) {
            $this->actingAs($user)->get(route('student.complaints.create'))
                ->assertOk()
                ->assertSee('x-data="studentComplaintForm"', false);
        }

        $this->actingAs($student)->post(route('student.complaints.store'), [
            'feeling' => 'sedih',
            'category' => 'pribadi',
            'content' => 'Uji pengiriman keluhan pengguna di bawah CSP ketat Tahap 2.',
        ])->assertRedirect();

        $this->assertDatabaseHas('complaints', [
            'student_user_id' => $student->user_id,
            'category' => 'pribadi',
            'feeling' => 'sedih',
        ]);

        // 4. Dashboard dan ruang chat bersama memakai studentShell dan chatRoom.
        $this->actingAs($student)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('x-data="studentShell"', false)
            ->assertDontSee('x-data="appShell"', false);

        $this->actingAs($student)->get(route('student.conversation.show'))
            ->assertOk()
            ->assertSee('x-data="chatRoom"', false)
            ->assertSee('realtimeStatusText', false);

        // 5. Profil dan halaman notifikasi memakai layout yang sama.
        $this->actingAs($teacher)->get(route('profile.show'))
            ->assertOk()
            ->assertSee('x-data="profileModals"', false)
            ->assertSee('x-data="studentShell"', false);

        $this->actingAs($teacher)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('x-data="studentShell"', false);
    }

    /**
     * @return array<string, string>
     */
    private function parseCspDirectives(string $header): array
    {
        $parsed = [];

        foreach (explode(';', $header) as $segment) {
            $trimmed = trim($segment);
            if ($trimmed === '') {
                continue;
            }

            $parts = preg_split('/\s+/', $trimmed, 2);
            if ($parts === false || $parts === []) {
                continue;
            }

            $parsed[strtolower($parts[0])] = $parts[1] ?? '';
        }

        return $parsed;
    }
}
