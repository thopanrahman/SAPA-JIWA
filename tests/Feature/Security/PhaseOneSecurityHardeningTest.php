<?php

namespace Tests\Feature\Security;

use App\Models\Attachment;
use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Pengerasan keamanan V2:
 * - Akses keluhan, percakapan, pesan, dan lampiran hanya untuk pemilik akun.
 * - Channel WebSocket privat memakai policy yang sama.
 * - Storage lokal privat, CSP, Reverb, trusted proxy, dan rate limiting aktif.
 */
class PhaseOneSecurityHardeningTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_policy_menolak_akses_lintas_pengguna_untuk_kedua_role(): void
    {
        Storage::fake('local');

        $fixture = $this->buildOwnedFixture();
        $otherStudent = $this->makeUser(User::ROLE_STUDENT);
        $otherTeacher = $this->makeUser(User::ROLE_TEACHER);

        foreach ([$otherStudent, $otherTeacher] as $other) {
            $this->assertFalse(Gate::forUser($other)->allows('view', $fixture['complaint']));
            $this->assertFalse(Gate::forUser($other)->allows('hide', $fixture['complaint']));

            $this->assertFalse(Gate::forUser($other)->allows('view', $fixture['conversation']));
            $this->assertFalse(Gate::forUser($other)->allows('sendMessage', $fixture['conversation']));
            $this->assertFalse(Gate::forUser($other)->allows('hide', $fixture['conversation']));

            $this->assertFalse(Gate::forUser($other)->allows('view', $fixture['message']));
            $this->assertFalse(Gate::forUser($other)->allows('update', $fixture['message']));
            $this->assertFalse(Gate::forUser($other)->allows('delete', $fixture['message']));
            $this->assertFalse(Gate::forUser($other)->allows('hide', $fixture['message']));

            $this->assertFalse(Gate::forUser($other)->allows('download', $fixture['attachment']));
            $this->assertFalse(Gate::forUser($other)->allows('hide', $fixture['attachment']));
        }

        $owner = $fixture['owner'];
        $this->assertTrue(Gate::forUser($owner)->allows('view', $fixture['complaint']));
        $this->assertTrue(Gate::forUser($owner)->allows('view', $fixture['conversation']));
        $this->assertTrue(Gate::forUser($owner)->allows('view', $fixture['message']));
        $this->assertTrue(Gate::forUser($owner)->allows('download', $fixture['attachment']));
    }

    public function test_endpoint_http_konseling_menolak_pengguna_lain(): void
    {
        Storage::fake('local');

        $fixture = $this->buildOwnedFixture();
        $other = $this->makeUser(User::ROLE_TEACHER);

        $this->actingAs($other)->get(route('attachments.download', $fixture['attachment']))->assertForbidden();
        $this->actingAs($other)->post(route('attachments.hide', $fixture['attachment']))->assertForbidden();
        $this->actingAs($other)->post(route('messages.store', $fixture['conversation']), ['content' => 'Akses ilegal'])->assertForbidden();
        $this->actingAs($other)->patch(route('messages.update', $fixture['message']), ['content' => 'Edit ilegal'])->assertForbidden();
        $this->actingAs($other)->post(route('messages.hide', $fixture['message']))->assertForbidden();
        $this->actingAs($other)->get(route('student.complaints.show', $fixture['complaint']))->assertForbidden();

        // Pemilik tetap dapat memakai seluruh jalur.
        $this->actingAs($fixture['owner'])->get(route('attachments.download', $fixture['attachment']))->assertOk();
        $this->actingAs($fixture['owner'])->get(route('student.complaints.show', $fixture['complaint']))->assertOk();
        $this->actingAs($fixture['owner'])->post(route('messages.store', $fixture['conversation']), ['content' => 'Pesan sah pemilik.'])->assertRedirect();
    }

    public function test_channel_websocket_percakapan_hanya_untuk_pemilik_aktif(): void
    {
        Storage::fake('local');

        $fixture = $this->buildOwnedFixture();
        $other = $this->makeUser(User::ROLE_TEACHER);
        $inactiveOwner = $this->makeUser(User::ROLE_STUDENT, ['is_active' => false]);
        $inactiveConversation = Conversation::create(['student_user_id' => $inactiveOwner->user_id]);

        $channels = Broadcast::getChannels();
        $conversationAuth = $channels['conversation.{conversation}'];
        $onlineAuth = $channels['online.{conversation}'];

        $conversationId = $fixture['conversation']->conversation_id;

        $this->assertTrue($conversationAuth($fixture['owner'], $conversationId));
        $this->assertIsArray($onlineAuth($fixture['owner'], $conversationId));

        $this->assertFalse($conversationAuth($other, $conversationId));
        $this->assertFalse($onlineAuth($other, $conversationId));
        $this->assertFalse($conversationAuth($inactiveOwner, $inactiveConversation->conversation_id));
        $this->assertFalse($onlineAuth($inactiveOwner, $inactiveConversation->conversation_id));

        // Tidak ada channel administratif di V2.
        $this->assertArrayNotHasKey('admin.alerts', $channels);
    }

    public function test_rute_storage_local_dinonaktifkan_dan_file_privat_tidak_dapat_diakses_publik(): void
    {
        $this->assertFalse((bool) config('filesystems.disks.local.serve'));
        $this->assertFalse(Route::has('storage.local'));
        $this->assertFalse(Route::has('storage.local.upload'));

        $this->get('/storage/attachments/rahasia.pdf')->assertNotFound();
    }

    public function test_konfigurasi_reverb_eksplisit_tanpa_wildcard_dan_rate_limiting_aktif(): void
    {
        $allowedOrigins = config('reverb.apps.apps.0.allowed_origins');

        $this->assertIsArray($allowedOrigins);
        $this->assertNotEmpty($allowedOrigins);
        $this->assertNotContains('*', $allowedOrigins);
        $this->assertContains('localhost', $allowedOrigins);
        $this->assertTrue((bool) config('reverb.apps.apps.0.rate_limiting.enabled'));
    }

    public function test_header_csp_dikirim_pada_halaman_publik_dan_kedua_role(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $teacher = $this->makeUser(User::ROLE_TEACHER);

        $responses = [
            $this->get(route('login')),
            $this->actingAs($student)->get(route('dashboard')),
            $this->actingAs($teacher)->get(route('dashboard')),
        ];

        foreach ($responses as $response) {
            $response->assertOk();
            $csp = (string) $response->headers->get('Content-Security-Policy');
            $this->assertNotSame('', $csp);
            $this->assertStringContainsString("default-src 'self'", $csp);
            $this->assertStringContainsString("frame-ancestors 'none'", $csp);
            $this->assertStringContainsString("object-src 'none'", $csp);
            $this->assertStringContainsString("base-uri 'self'", $csp);
            $this->assertStringContainsString("form-action 'self'", $csp);
            $this->assertStringNotContainsString('https://fonts.googleapis.com', $csp);
            $this->assertStringNotContainsString('https://fonts.gstatic.com', $csp);
        }
    }

    public function test_rate_limiting_endpoint_sensitif_aktif_dan_terisolasi_per_pengguna(): void
    {
        foreach ([
            'chat-messages',
            'chat-attachments-download',
            'student-complaints',
            'verification-resend',
        ] as $limiterName) {
            $this->assertNotNull(RateLimiter::limiter($limiterName), "Rate limiter {$limiterName} harus terdaftar.");
        }

        $studentA = $this->makeUser(User::ROLE_STUDENT);
        $studentB = $this->makeUser(User::ROLE_STUDENT);

        // 10 keluhan pertama dari siswa A diterima; percobaan ke-11 terkena 429.
        for ($i = 1; $i <= 10; $i++) {
            $this->actingAs($studentA)->post(route('student.complaints.store'), [
                'feeling' => 'cemas',
                'category' => 'akademik',
                'content' => "Keluhan uji rate limit ke-{$i} yang cukup panjang.",
            ])->assertRedirect();
        }

        $this->actingAs($studentA)->post(route('student.complaints.store'), [
            'feeling' => 'cemas',
            'category' => 'akademik',
            'content' => 'Keluhan ke-11 harus dibatasi rate limiter.',
        ])->assertTooManyRequests();

        // Siswa B dari IP NAT yang sama tetap dapat mengirim keluhan (isolasi per user_id).
        $this->actingAs($studentB)->post(route('student.complaints.store'), [
            'feeling' => 'sedih',
            'category' => 'pertemanan',
            'content' => 'Keluhan normal siswa lain dari jaringan sekolah yang sama.',
        ])->assertRedirect();
    }

    public function test_trusted_proxies_tidak_mempercayai_header_spoofing_saat_kosong(): void
    {
        $response = $this->withHeaders([
            'X-Forwarded-For' => '203.0.113.55',
            'X-Forwarded-Proto' => 'https',
        ])->get(route('login'));

        $response->assertOk();
        $this->assertSame('127.0.0.1', request()->ip());
        $this->assertFalse(request()->isSecure());
    }

    /**
     * @return array{owner: User, complaint: Complaint, conversation: Conversation, message: Message, attachment: Attachment}
     */
    private function buildOwnedFixture(): array
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);

        $complaint = Complaint::create([
            'student_user_id' => $owner->user_id,
            'feeling' => 'sedih',
            'category' => 'pribadi',
            'content' => 'Isi keluhan rahasia pemilik akun.',
        ]);

        $conversation = Conversation::create([
            'student_user_id' => $owner->user_id,
        ]);

        $message = new Message([
            'conversation_id' => $conversation->conversation_id,
            'assignment_id' => null,
            'sender_user_id' => $owner->user_id,
            'content' => 'Pesan pribadi pemilik akun.',
        ]);
        $message->save();

        Storage::disk('local')->put('attachments/test/rahasia.pdf', "%PDF-1.4\n% isi privat\n");

        $attachment = new Attachment([
            'message_id' => $message->message_id,
            'storage_key' => 'attachments/test/rahasia.pdf',
            'original_name' => 'rahasia.pdf',
            'mime_type_detected' => 'application/pdf',
            'size_bytes' => 24,
            'scan_status' => 'clean',
        ]);
        $attachment->created_at = now();
        $attachment->save();

        return [
            'owner' => $owner,
            'complaint' => $complaint,
            'conversation' => $conversation,
            'message' => $message,
            'attachment' => $attachment,
        ];
    }
}
