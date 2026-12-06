<?php

namespace Tests\Feature\Security;

use App\Contracts\MalwareScanner;
use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Notification;
use App\Models\SystemAlert;
use App\Models\User;
use App\Services\AttachmentService;
use App\Services\Malware\MalwareScanResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Pengujian end-to-end integrasi pemindaian malware ClamAV (fail-closed)
 * pada lampiran V2. Lampiran hanya dapat diakses pemilik percakapan.
 */
class ClamAvAttachmentIntegrationTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    /**
     * Penanda sampel uji EICAR non-eksekusi untuk pengujian feature pada host Windows
     * (menghindari penguncian file sementara %TEMP% oleh Windows Defender; protokol
     * string EICAR 68-byte penuh diuji in-memory pada ClamAvSocketScannerTest).
     */
    private const SIMULATED_EICAR_MARKER = 'SAPA-JIWA-SIMULATED-EICAR-TEST-SAMPLE-NON-EXECUTABLE';

    // =========================================================================
    // 1. FILE BERSIH BERHASIL DIUNGGAH (TANPA DUPLIKASI PEMINDAIAN)
    // =========================================================================

    public function test_file_bersih_berhasil_diunggah_dipindai_sekali_dan_staging_bersih(): void
    {
        Storage::fake('local');
        config()->set('sapa.clamav.enabled', true);

        $scanner = $this->bindFakeScanner(fn (): MalwareScanResult => MalwareScanResult::clean('clamav', 12));

        [$owner, $conversation] = $this->ownedConversation();
        $other = $this->makeUser(User::ROLE_TEACHER);

        $pdf = UploadedFile::fake()->createWithContent('catatan-aman.pdf', "%PDF-1.4\n% dokumen bersih\n");

        $response = $this->actingAs($owner)
            ->postJson(route('messages.store', $conversation), [
                'content' => 'Berikut lampiran catatan saya.',
                'attachments' => [$pdf],
            ])
            ->assertOk()
            ->assertJsonPath('message.attachments.0.available', true)
            ->assertJsonPath('message.attachments.0.scan_status', 'clean');

        $this->assertSame(1, $scanner->calls, 'Setiap berkas harus dipindai tepat satu kali.');

        $attachment = Attachment::firstOrFail();
        $this->assertSame(Attachment::SCAN_CLEAN, $attachment->scan_status);
        $this->assertSame('clamav', $attachment->scan_engine);
        $this->assertNotNull($attachment->scanned_at);
        $this->assertStringStartsWith('attachments/', $attachment->storage_key);

        Storage::disk('local')->assertExists($attachment->storage_key);
        $this->assertSame([], Storage::disk('local')->allFiles('attachments-staging'));
        $this->assertSame([], Storage::disk('local')->allFiles('attachments-quarantine'));

        $this->assertSame(route('attachments.download', $attachment), $response->json('message.attachments.0.download_url'));

        // Pemilik dapat mengunduh dengan header keamanan ketat.
        $this->actingAs($owner)
            ->get(route('attachments.download', $attachment))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Pengguna lain, termasuk role teacher, tidak memiliki akses.
        $this->actingAs($other)
            ->get(route('attachments.download', $attachment))
            ->assertForbidden();
    }

    // =========================================================================
    // 2. FILE TERINFEKSI (EICAR) DITOLAK & DIKARANTINA AMAN
    // =========================================================================

    public function test_file_terinfeksi_eicar_ditolak_dikarantina_aman_dan_tanpa_bocor_detail_deteksi(): void
    {
        Storage::fake('local');
        config()->set('sapa.clamav.enabled', true);
        config()->set('sapa.clamav.infected_action', 'quarantine');

        $eicar = self::SIMULATED_EICAR_MARKER;
        $this->bindFakeScanner(function (string $path) use ($eicar): MalwareScanResult {
            $contents = (string) file_get_contents($path);

            return str_contains($contents, $eicar)
                ? MalwareScanResult::infected('Win.Test.EICAR_HDB-1', 'clamav', 9)
                : MalwareScanResult::clean('clamav', 4);
        });

        [$owner, $conversation] = $this->ownedConversation();
        $other = $this->makeUser(User::ROLE_TEACHER);

        $eicarFile = UploadedFile::fake()->createWithContent('catatan-eicar.txt', $eicar);

        $response = $this->actingAs($owner)
            ->postJson(route('messages.store', $conversation), [
                'content' => 'Pesan uji dengan sampel EICAR.',
                'attachments' => [$eicarFile],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('attachments');

        $errorMessage = (string) $response->json('errors.attachments.0');
        $this->assertStringContainsString('pemeriksaan keamanan berkas', $errorMessage);
        // Jangan pernah membocorkan nama signature malware atau detail server internal ke pengguna.
        $this->assertStringNotContainsString('EICAR', $errorMessage);
        $this->assertStringNotContainsString('3310', $errorMessage);
        $this->assertStringNotContainsString('127.0.0.1', $errorMessage);

        // Pesan dan lampiran tidak dipublikasikan; tidak ada notifikasi lintas pengguna.
        $this->assertSame(0, Message::count());
        $this->assertSame(0, Attachment::count());
        $this->assertSame(0, Notification::count());
        $this->assertSame(0, Notification::where('user_id', $other->user_id)->count());

        // Berkas dipindahkan ke karantina privat (bukan di `attachments/` dan bukan di `public/`), staging kosong.
        $this->assertSame([], Storage::disk('local')->allFiles('attachments'));
        $this->assertSame([], Storage::disk('local')->allFiles('attachments-staging'));

        $quarantinedFiles = Storage::disk('local')->allFiles('attachments-quarantine');
        $this->assertCount(1, $quarantinedFiles);
        $this->assertStringEndsWith('.quarantine', $quarantinedFiles[0]);

        // Peristiwa operasional tercatat pada SystemAlert dan AuditLog tanpa data sensitif.
        $alert = SystemAlert::where('exception_class', 'MalwareDetected')->firstOrFail();
        $this->assertSame('attachment', $alert->category);
        $this->assertSame(SystemAlert::SEVERITY_HIGH, $alert->severity);
        $this->assertNull($alert->reporter_user_id);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'attachment.malware_rejected',
            'actor_user_id' => $owner->user_id,
            'target_type' => 'attachments',
            'result' => 'rejected',
        ]);

        // Mode `delete` menghapus berkas terinfeksi segera tanpa menyimpan di karantina.
        Storage::fake('local');
        config()->set('sapa.clamav.infected_action', 'delete');

        $this->actingAs($owner)
            ->post(route('messages.store', $conversation), [
                'content' => 'Uji mode hapus segera.',
                'attachments' => [UploadedFile::fake()->createWithContent('eicar-hapus.txt', $eicar)],
            ])
            ->assertSessionHasErrors('attachments');

        $this->assertSame([], Storage::disk('local')->allFiles('attachments-quarantine'));
        $this->assertSame([], Storage::disk('local')->allFiles('attachments-staging'));
    }

    // =========================================================================
    // 3, 4, 5. SCANNER UNAVAILABLE, TIMEOUT, DAN RESPONS TIDAK VALID (FAIL-CLOSED)
    // =========================================================================

    public function test_scanner_tidak_tersedia_timeout_dan_respons_tidak_valid_ditolak_fail_closed(): void
    {
        $scenarios = [
            'unavailable' => MalwareScanResult::unavailable('Daemon clamd di 127.0.0.1:3310 tidak merespons.', 'clamav', 5),
            'timeout' => MalwareScanResult::timeout('Timeout membaca respons socket /run/clamav/clamd.ctl.', 'clamav', 15000),
            'invalid_response' => MalwareScanResult::invalidResponse('Respons daemon tidak valid: HTTP/1.1 200 OK', 'clamav', 10),
            'error' => MalwareScanResult::error('ClamAV error: INSTREAM size limit exceeded.', 'clamav', 8),
        ];

        [$owner, $conversation] = $this->ownedConversation();

        foreach ($scenarios as $label => $result) {
            Storage::fake('local');
            config()->set('sapa.clamav.enabled', true);

            $this->bindFakeScanner(fn (): MalwareScanResult => $result);

            $pdf = UploadedFile::fake()->createWithContent("uji-{$label}.pdf", "%PDF-1.4\n% isi aman\n");

            $response = $this->actingAs($owner)
                ->postJson(route('messages.store', $conversation), [
                    'content' => "Pesan saat scanner {$label}.",
                    'attachments' => [$pdf],
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors('attachments');

            $errorMessage = (string) $response->json('errors.attachments.0');
            $this->assertStringContainsString('tidak tersedia', $errorMessage);
            // Informasi internal server (host, port, socket path) tidak boleh bocor ke pengguna.
            $this->assertStringNotContainsString('127.0.0.1', $errorMessage);
            $this->assertStringNotContainsString('3310', $errorMessage);
            $this->assertStringNotContainsString('/run/clamav', $errorMessage);

            $this->assertSame(0, Message::count(), "Skenario {$label} tidak boleh mempublikasikan pesan.");
            $this->assertSame(0, Attachment::count(), "Skenario {$label} tidak boleh membuat lampiran.");
            $this->assertSame([], Storage::disk('local')->allFiles('attachments'), "Skenario {$label} tidak boleh menulis ke attachments/.");
            $this->assertSame([], Storage::disk('local')->allFiles('attachments-staging'), "Skenario {$label} wajib membersihkan file staging.");

            $this->assertDatabaseHas('system_alerts', [
                'category' => 'attachment',
                'exception_class' => 'MalwareScanFailure',
            ]);
            $this->assertDatabaseHas('audit_logs', [
                'action' => 'attachment.scan_failed',
                'result' => 'failed',
            ]);
        }
    }

    // =========================================================================
    // 6, 7, 8, 9, 10. KONTROL AKSES UNDUHAN BERDASARKAN STATUS & KEPEMILIKAN
    // =========================================================================

    public function test_lampiran_pending_infected_failed_dan_legacy_tidak_dapat_diakses_maupun_diberi_tautan(): void
    {
        Storage::fake('local');

        [$owner, $conversation] = $this->ownedConversation();
        $message = $this->createMessage($owner, $conversation, 'Pesan dengan berbagai status lampiran.');

        $blockedStatuses = [
            Attachment::SCAN_PENDING,
            Attachment::SCAN_INFECTED,
            Attachment::SCAN_FAILED,
            Attachment::SCAN_QUARANTINED,
            Attachment::SCAN_REJECTED,
            Attachment::SCAN_ERROR,
        ];

        $blockedAttachments = [];

        foreach ($blockedStatuses as $status) {
            $key = "attachments/2026/11/status-{$status}.pdf";
            Storage::disk('local')->put($key, "%PDF-1.4\n% {$status}\n");

            $attachment = new Attachment([
                'message_id' => $message->message_id,
                'storage_key' => $key,
                'original_name' => "file-{$status}.pdf",
                'mime_type_detected' => 'application/pdf',
                'size_bytes' => 32,
                'scan_status' => $status,
            ]);
            $attachment->created_at = now();
            $attachment->save();

            $blockedAttachments[$status] = $attachment;

            // Tidak dapat diunduh bahkan oleh pemilik akun.
            $this->actingAs($owner)->get(route('attachments.download', $attachment))->assertNotFound();

            // Payload chat tidak menyediakan URL unduhan dan tidak membocorkan status `infected`.
            $payload = $attachment->toChatPayload();
            $this->assertFalse($payload['available']);
            $this->assertNull($payload['download_url']);
            $this->assertNotSame('infected', $payload['scan_status']);
        }

        // Halaman percakapan pemilik tidak merender tautan unduhan untuk lampiran belum bersih.
        $ownerView = $this->actingAs($owner)->get(route('student.conversation.show'))->assertOk();

        foreach ($blockedAttachments as $attachment) {
            $downloadHref = 'href="'.route('attachments.download', $attachment).'"';
            $ownerView->assertDontSee($downloadHref, false);
        }

        $ownerView->assertSee('Lampiran sedang diperiksa...');
        $ownerView->assertSee('Lampiran tidak tersedia');
    }

    public function test_lampiran_clean_dapat_diakses_pemilik_dan_pengguna_tidak_berwenang_tetap_ditolak(): void
    {
        Storage::fake('local');

        [$owner, $conversation] = $this->ownedConversation();
        $otherStudent = $this->makeUser(User::ROLE_STUDENT);
        $otherTeacher = $this->makeUser(User::ROLE_TEACHER);

        $message = $this->createMessage($owner, $conversation, 'Pesan dengan lampiran bersih.');
        $key = 'attachments/2026/11/bersih-terotorisasi.pdf';
        Storage::disk('local')->put($key, "%PDF-1.4\n% isi sah\n");

        $attachment = new Attachment([
            'message_id' => $message->message_id,
            'storage_key' => $key,
            'original_name' => 'bersih-terotorisasi.pdf',
            'mime_type_detected' => 'application/pdf',
            'size_bytes' => 18,
            'scan_status' => Attachment::SCAN_CLEAN,
            'scanned_at' => now(),
            'scan_engine' => 'clamav',
        ]);
        $attachment->created_at = now();
        $attachment->save();

        // Pemilik berhasil mengunduh.
        $downloadResponse = $this->actingAs($owner)
            ->get(route('attachments.download', $attachment))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $cacheControl = (string) $downloadResponse->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);

        // Pengguna lain tetap ditolak 403, termasuk role teacher.
        $this->actingAs($otherStudent)->get(route('attachments.download', $attachment))->assertForbidden();
        $this->actingAs($otherTeacher)->get(route('attachments.download', $attachment))->assertForbidden();

        // Tidak ada route percakapan lintas pengguna pada V2.
        $this->actingAs($otherTeacher)
            ->get("/bk/percakapan/{$conversation->conversation_id}")
            ->assertNotFound();

        // Tamu belum login dialihkan ke login.
        auth()->logout();
        $this->get(route('attachments.download', $attachment))->assertRedirect(route('login'));
    }

    // =========================================================================
    // 11. PEMBERSIHAN BERKAS SEMENTARA PADA KEGAGALAN BATCH & EXCEPTION
    // =========================================================================

    public function test_berkas_sementara_dibersihkan_tuntas_ketika_batch_gagal_di_tengah_proses(): void
    {
        Storage::fake('local');
        config()->set('sapa.clamav.enabled', true);

        [$owner, $conversation] = $this->ownedConversation();

        // Kasus A: Berkas pertama bersih, berkas kedua timeout -> berkas pertama di staging wajib ikut terhapus.
        $call = 0;
        $this->bindFakeScanner(function () use (&$call): MalwareScanResult {
            $call++;

            return $call === 1
                ? MalwareScanResult::clean('clamav', 5)
                : MalwareScanResult::timeout('Timeout pada berkas kedua.', 'clamav', 15000);
        });

        $this->actingAs($owner)
            ->postJson(route('messages.store', $conversation), [
                'content' => 'Batch dengan kegagalan di berkas kedua.',
                'attachments' => [
                    UploadedFile::fake()->createWithContent('satu.pdf', "%PDF-1.4\n% 1\n"),
                    UploadedFile::fake()->createWithContent('dua.pdf', "%PDF-1.4\n% 2\n"),
                ],
            ])
            ->assertStatus(422);

        $this->assertSame([], Storage::disk('local')->allFiles('attachments-staging'));
        $this->assertSame([], Storage::disk('local')->allFiles('attachments'));
        $this->assertSame(0, Attachment::count());

        // Kasus B: Berkas pertama bersih, berkas kedua terinfeksi -> berkas pertama dihapus, kedua dikarantina, staging kosong.
        $call = 0;
        $this->bindFakeScanner(function () use (&$call): MalwareScanResult {
            $call++;

            return $call === 1
                ? MalwareScanResult::clean('clamav', 5)
                : MalwareScanResult::infected('Win.Test.EICAR_HDB-1', 'clamav', 6);
        });

        $this->actingAs($owner)
            ->postJson(route('messages.store', $conversation), [
                'content' => 'Batch dengan malware di berkas kedua.',
                'attachments' => [
                    UploadedFile::fake()->createWithContent('aman.pdf', "%PDF-1.4\n% ok\n"),
                    UploadedFile::fake()->createWithContent('bahaya.txt', self::SIMULATED_EICAR_MARKER),
                ],
            ])
            ->assertStatus(422);

        $this->assertSame([], Storage::disk('local')->allFiles('attachments-staging'));
        $this->assertSame([], Storage::disk('local')->allFiles('attachments'));
        $this->assertCount(1, Storage::disk('local')->allFiles('attachments-quarantine'));

        // Kasus C: Scanner melempar exception tak terduga -> fail-closed & staging bersih.
        $this->bindFakeScanner(function (): MalwareScanResult {
            throw new RuntimeException('Simulasi error internal socket');
        });

        $this->actingAs($owner)
            ->postJson(route('messages.store', $conversation), [
                'content' => 'Batch dengan exception scanner.',
                'attachments' => [UploadedFile::fake()->createWithContent('err.pdf', "%PDF-1.4\n% e\n")],
            ])
            ->assertStatus(422);

        $this->assertSame([], Storage::disk('local')->allFiles('attachments-staging'));
        $this->assertSame([], Storage::disk('local')->allFiles('attachments'));
    }

    // =========================================================================
    // 12. TIDAK ADA KEBOCORAN ISI BERKAS ATAU PESAN PERCAKAPAN KE LOG/ALERT/AUDIT
    // =========================================================================

    public function test_tidak_ada_kebocoran_isi_berkas_atau_pesan_percakapan_ke_log_alert_audit_dan_notifikasi(): void
    {
        Storage::fake('local');
        config()->set('sapa.clamav.enabled', true);
        config()->set('sapa.clamav.infected_action', 'quarantine');

        [$owner, $conversation] = $this->ownedConversation();
        $this->makeUser(User::ROLE_TEACHER);

        $secretChat = 'CURHAT_RAHASIA_SISWA_TIDAK_BOLEH_BOCOR_998877';
        $secretFileBody = 'ISI_DOKUMEN_PRIBADI_SISWA_665544';
        $secretFileName = 'curhat_pribadi_andi_998877.txt';

        $capturedLogs = [];
        Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$capturedLogs): void {
            $capturedLogs[] = $event->message.' '.json_encode($event->context);
        });

        // 1. Skenario malware ditemukan.
        $this->bindFakeScanner(fn (): MalwareScanResult => MalwareScanResult::infected('Win.Test.EICAR_HDB-1', 'clamav', 7));

        $this->actingAs($owner)
            ->postJson(route('messages.store', $conversation), [
                'content' => $secretChat,
                'attachments' => [UploadedFile::fake()->createWithContent($secretFileName, $secretFileBody)],
            ])
            ->assertStatus(422);

        // 2. Skenario scanner gagal / unavailable.
        $this->bindFakeScanner(fn (): MalwareScanResult => MalwareScanResult::unavailable('Daemon clamd tidak dapat dihubungi.', 'clamav', 4));

        $this->actingAs($owner)
            ->postJson(route('messages.store', $conversation), [
                'content' => $secretChat,
                'attachments' => [UploadedFile::fake()->createWithContent($secretFileName, $secretFileBody)],
            ])
            ->assertStatus(422);

        $this->assertNotEmpty($capturedLogs);

        $allLogText = implode("\n", $capturedLogs);
        $allAlertText = SystemAlert::all()->map(fn (SystemAlert $a): string => $a->title.' '.$a->description.' '.$a->log_reference)->implode("\n");
        $allAuditText = AuditLog::all()->map(fn (AuditLog $a): string => $a->action.' '.$a->target_id.' '.json_encode($a->metadata))->implode("\n");
        $allNotifText = Notification::all()->map(fn (Notification $n): string => $n->title.' '.$n->message)->implode("\n");

        foreach ([$secretChat, $secretFileBody, $secretFileName] as $sensitive) {
            $this->assertStringNotContainsString($sensitive, $allLogText, 'Data sensitif tidak boleh bocor ke log.');
            $this->assertStringNotContainsString($sensitive, $allAlertText, 'Data sensitif tidak boleh bocor ke system_alerts.');
            $this->assertStringNotContainsString($sensitive, $allAuditText, 'Data sensitif tidak boleh bocor ke audit_logs.');
            $this->assertStringNotContainsString($sensitive, $allNotifText, 'Data sensitif tidak boleh bocor ke notifications.');
        }
    }

    // =========================================================================
    // PENGAMANAN TAMBAHAN: PATH TRAVERSAL, FAIL-CLOSED PRODUKSI, HEALTH
    // =========================================================================

    public function test_path_traversal_dan_storage_key_karantina_ditolak_saat_unduh(): void
    {
        Storage::fake('local');

        [$owner, $conversation] = $this->ownedConversation();
        $message = $this->createMessage($owner, $conversation, 'Uji anti path traversal.');

        Storage::disk('local')->put('attachments-quarantine/2026/11/QRT-1.quarantine', 'infected-bytes');
        Storage::disk('local')->put('attachments-staging/tmp-1.pdf', "%PDF-1.4\n% tmp\n");

        $maliciousKeys = [
            'attachments-quarantine/2026/11/QRT-1.quarantine',
            'attachments-staging/tmp-1.pdf',
            'attachments/../attachments-quarantine/2026/11/QRT-1.quarantine',
            '../.env',
            '/etc/passwd',
        ];

        foreach ($maliciousKeys as $index => $badKey) {
            $attachment = new Attachment([
                'message_id' => $message->message_id,
                'storage_key' => $badKey,
                'original_name' => "uji-{$index}.pdf",
                'mime_type_detected' => 'application/pdf',
                'size_bytes' => 16,
                'scan_status' => Attachment::SCAN_CLEAN,
            ]);
            $attachment->created_at = now();
            $attachment->save();

            $this->actingAs($owner)
                ->get(route('attachments.download', $attachment))
                ->assertNotFound();
        }
    }

    public function test_produksi_tetap_fail_closed_ketika_clamav_nonaktif_meskipun_flag_bypass_diaktifkan(): void
    {
        Storage::fake('local');
        config()->set('sapa.clamav.enabled', false);
        config()->set('sapa.clamav.allow_bypass_in_non_production', true);

        [$owner, $conversation] = $this->ownedConversation();

        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->actingAs($owner)
                ->withSession(['_token' => 'prod-fail-closed-csrf'])
                ->withHeader('X-CSRF-TOKEN', 'prod-fail-closed-csrf')
                ->postJson(route('messages.store', $conversation), [
                    'content' => 'Uji produksi tanpa ClamAV aktif.',
                    'attachments' => [UploadedFile::fake()->createWithContent('uji-prod.pdf', "%PDF-1.4\n% prod\n")],
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors('attachments');

            $this->assertSame(0, Attachment::count());
            $this->assertSame([], Storage::disk('local')->allFiles('attachments-staging'));

            $alert = SystemAlert::where('exception_class', 'MalwareScanFailure')->latest('alert_id')->firstOrFail();
            $this->assertSame(SystemAlert::SEVERITY_CRITICAL, $alert->severity);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_tidak_ada_route_pengaturan_admin_dan_perintah_health_clamav_akurat(): void
    {
        // Pengaturan server ClamAV tidak dapat dimodifikasi lewat HTTP pada V2.
        $this->assertFalse(Route::has('admin.settings.update'));
        $this->assertFalse(Route::has('admin.settings.index'));

        $teacher = $this->makeUser(User::ROLE_TEACHER);

        $this->actingAs($teacher)
            ->put('/admin/pengaturan', ['clamav_enabled' => '0'])
            ->assertNotFound();

        // Perintah CLI sapa:clamav:health dengan fake scanner sehat & tidak sehat.
        config()->set('sapa.clamav.enabled', true);
        $this->bindFakeScanner(fn (): MalwareScanResult => MalwareScanResult::clean(), pingResult: true);
        $this->artisan('sapa:clamav:health')->assertSuccessful();

        $this->bindFakeScanner(fn (): MalwareScanResult => MalwareScanResult::unavailable('down'), pingResult: false);
        $this->artisan('sapa:clamav:health')->assertFailed();
    }

    /**
     * @param  callable(string): MalwareScanResult  $handler
     */
    private function bindFakeScanner(callable $handler, bool $pingResult = true): object
    {
        $fake = new class($handler, $pingResult) implements MalwareScanner
        {
            public int $calls = 0;

            /** @var callable(string): MalwareScanResult */
            private $handler;

            public function __construct(
                callable $handler,
                private readonly bool $pingResult,
            ) {
                $this->handler = $handler;
            }

            public function scanFile(string $absolutePath): MalwareScanResult
            {
                $this->calls++;

                return ($this->handler)($absolutePath);
            }

            public function ping(): bool
            {
                return $this->pingResult;
            }

            public function engineName(): string
            {
                return 'clamav';
            }
        };

        $this->app->instance(MalwareScanner::class, $fake);
        $this->app->forgetInstance(AttachmentService::class);

        return $fake;
    }

    /**
     * @return array{0: User, 1: Conversation}
     */
    private function ownedConversation(): array
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);

        return [$owner, $conversation];
    }

    private function createMessage(User $sender, Conversation $conversation, string $content): Message
    {
        $this->actingAs($sender)->post(route('messages.store', $conversation), ['content' => $content]);

        return Message::latest('message_id')->firstOrFail();
    }
}
