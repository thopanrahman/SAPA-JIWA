<?php

namespace Tests\Feature\Security;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Verifikasi pengerasan CSP Tahap 1 (Non-Breaking):
 * - Tidak ada `'unsafe-inline'` pada `script-src` dan `style-src`.
 * - Seluruh halaman publik serta area kedua role bebas dari blok `<script>`
 *   inline dan handler event DOM inline (`on*=`).
 * - Perilaku tema anti-flicker dan modal `<dialog>` tetap terjaga.
 */
class CspStageOneTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_csp_script_src_ketat_pada_halaman_publik_dan_kedua_role(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        Conversation::create(['student_user_id' => $student->user_id]);
        $teacher = $this->makeUser(User::ROLE_TEACHER);
        Conversation::create(['student_user_id' => $teacher->user_id]);

        $responses = [
            'home' => $this->get(route('home')),
            'login' => $this->get(route('login')),
            'register' => $this->get(route('register')),
            'kenali-perasaan' => $this->get(route('kenali-perasaan')),
            'story' => $this->get(route('story')),
            'messages' => $this->get(route('messages')),
            'bantuan' => $this->get(route('bantuan')),
            'tentang' => $this->get(route('tentang')),
            'student.dashboard' => $this->actingAs($student)->get(route('dashboard')),
            'student.complaints.index' => $this->actingAs($student)->get(route('student.complaints.index')),
            'student.complaints.create' => $this->actingAs($student)->get(route('student.complaints.create')),
            'student.conversation.show' => $this->actingAs($student)->get(route('student.conversation.show')),
            'student.profile' => $this->actingAs($student)->get(route('profile.show')),
            'teacher.dashboard' => $this->actingAs($teacher)->get(route('dashboard')),
            'teacher.profile' => $this->actingAs($teacher)->get(route('profile.show')),
        ];

        foreach ($responses as $label => $response) {
            $response->assertOk();

            $csp = (string) $response->headers->get('Content-Security-Policy');
            $directives = $this->parseCspDirectives($csp);

            $this->assertArrayHasKey('script-src', $directives, "Directif script-src wajib ada pada {$label}.");
            $this->assertStringContainsString("'self'", $directives['script-src'], "script-src wajib memuat 'self' pada {$label}.");
            $this->assertStringNotContainsString("'unsafe-inline'", $directives['script-src'], "script-src tidak boleh memuat 'unsafe-inline' pada {$label}.");
            $this->assertStringNotContainsString("'unsafe-eval'", $directives['script-src'], "script-src tidak boleh memuat 'unsafe-eval' pada {$label}.");

            $this->assertArrayHasKey('style-src', $directives, "Directif style-src wajib ada pada {$label}.");
            $this->assertStringContainsString("'self'", $directives['style-src']);
            $this->assertStringNotContainsString("'unsafe-inline'", $directives['style-src']);

            $html = (string) $response->getContent();
            $this->assertSame(
                0,
                preg_match('/<script(?![^>]*\bsrc=)[^>]*>/i', $html),
                "HTML hasil render pada {$label} tidak boleh memuat tag <script> inline tanpa src."
            );
            $this->assertSame(
                0,
                preg_match('/(?<![A-Za-z0-9_:-])on(?:submit|error|click|change|input|load)\s*=/i', $html),
                "HTML hasil render pada {$label} tidak boleh memuat atribut event DOM inline."
            );
        }

        // Dua layout utama bertema wajib memuat skrip eksternal anti-flicker.
        $this->get(route('home'))->assertSee('assets/js/theme-init.js', false);
        $this->actingAs($student)->get(route('dashboard'))->assertSee('assets/js/theme-init.js', false);
        $this->actingAs($teacher)->get(route('dashboard'))->assertSee('assets/js/theme-init.js', false);
    }

    public function test_halaman_publik_dialog_tetap_mempertahankan_atribut_dialog_tanpa_script_inline(): void
    {
        foreach (['kenali-perasaan', 'messages', 'bantuan'] as $routeName) {
            $response = $this->get(route($routeName));
            $response->assertOk();

            $html = (string) $response->getContent();

            $this->assertStringContainsString('assets/js/theme-init.js', $html);
            $this->assertStringContainsString('data-dialog-target=', $html, "Pemicu modal dialog harus tetap ada pada {$routeName}.");
            $this->assertStringContainsString('data-dialog-close', $html, "Tombol tutup modal dialog harus tetap ada pada {$routeName}.");
            $this->assertStringContainsString('<dialog', $html, "Elemen <dialog> harus tetap ada pada {$routeName}.");
            $this->assertSame(0, preg_match('/<script(?![^>]*\bsrc=)[^>]*>/i', $html));
        }
    }

    public function test_halaman_profil_kedua_role_menggunakan_fallback_gambar_deklaratif_tanpa_onerror(): void
    {
        foreach ([User::ROLE_STUDENT, User::ROLE_TEACHER] as $role) {
            $user = $this->makeUser($role, ['email' => 'profil.csp.'.$role.'@sapa-jiwa.test']);

            $response = $this->actingAs($user)->get(route('profile.show'));
            $response->assertOk();
            $response->assertDontSee('onerror=', false);
            $response->assertSee('data-img-fallback-', false);
        }
    }

    public function test_seluruh_template_blade_dan_aset_js_bebas_dari_inline_script_dan_dom_event_handler(): void
    {
        $viewsRoot = resource_path('views');
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsRoot));

        $inlineScripts = [];
        $inlineHandlers = [];
        $jsUrls = [];

        foreach ($iterator as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $relative = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
            $content = (string) file_get_contents($file->getPathname());

            if (preg_match('/<script(?![^>]*\bsrc=)[^>]*>/i', $content) === 1) {
                $inlineScripts[] = $relative;
            }

            if (preg_match('/(?<![A-Za-z0-9_:-])on[a-z]+\s*=/i', $content) === 1) {
                $inlineHandlers[] = $relative;
            }

            if (preg_match('/\bjavascript\s*:/i', $content) === 1) {
                $jsUrls[] = $relative;
            }
        }

        $this->assertSame([], $inlineScripts, 'Ditemukan blok <script> inline tanpa src di Blade: '.implode(', ', $inlineScripts));
        $this->assertSame([], $inlineHandlers, 'Ditemukan atribut event handler DOM inline (on*=) di Blade: '.implode(', ', $inlineHandlers));
        $this->assertSame([], $jsUrls, 'Ditemukan URL javascript: di Blade: '.implode(', ', $jsUrls));

        // Pastikan seluruh modul JS eksternal CSP Tahap 1 tersedia dan terhubung.
        $themeInitPath = public_path('assets/js/theme-init.js');
        $this->assertFileExists($themeInitPath);
        $themeInitCode = (string) file_get_contents($themeInitPath);
        $this->assertStringContainsString("localStorage.getItem('theme')", $themeInitCode);
        $this->assertStringContainsString("classList.add('dark')", $themeInitCode);

        $appJs = (string) file_get_contents(resource_path('js/app.js'));
        $this->assertFileExists(resource_path('js/dialogs.js'));
        $this->assertFileExists(resource_path('js/confirm-forms.js'));
        $this->assertFileExists(resource_path('js/image-fallbacks.js'));
        $this->assertFileExists(resource_path('js/print-actions.js'));
        $this->assertStringContainsString('initDialogs', $appJs);
        $this->assertStringContainsString('initConfirmForms', $appJs);
        $this->assertStringContainsString('initImageFallbacks', $appJs);
        $this->assertStringContainsString('initPrintActions', $appJs);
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
