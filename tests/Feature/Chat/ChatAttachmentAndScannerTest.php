<?php

namespace Tests\Feature\Chat;

use App\Models\Attachment;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class ChatAttachmentAndScannerTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('s3');
        config()->set('sapa.storage.attachments_disk', 's3');
        config()->set('sapa.clamav.enabled', false);
        config()->set('sapa.malware_scanner_mode', 'content_validation');
    }

    public function test_kirim_foto_dan_dokumen_ke_disk_s3_dengan_pratinjau_dan_isolasi_antar_akun(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $other = $this->makeUser(User::ROLE_TEACHER);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);

        $photo = UploadedFile::fake()->image('bukti-catatan.png', 320, 240);
        $pdf = UploadedFile::fake()->createWithContent('ringkasan.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");

        $response = $this->actingAs($owner)
            ->postJson(route('messages.store', $conversation), [
                'content' => '',
                'attachments' => [$photo, $pdf],
            ]);

        $response->assertOk()
            ->assertJsonPath('message.attachments.0.is_image', true)
            ->assertJsonPath('message.attachments.0.type_label', 'PNG')
            ->assertJsonPath('message.attachments.1.is_image', false)
            ->assertJsonPath('message.attachments.1.type_label', 'PDF');

        $attachments = Attachment::orderBy('attachment_id')->get();
        $this->assertCount(2, $attachments);

        foreach ($attachments as $attachment) {
            $this->assertSame('content_validation', $attachment->scan_engine);
            $this->assertSame(Attachment::SCAN_CLEAN, $attachment->scan_status);
            Storage::disk('s3')->assertExists($attachment->storage_key);
        }

        $imageAttachment = $attachments[0];
        $pdfAttachment = $attachments[1];

        // Pemilik dapat melihat pratinjau gambar (?inline=1) dan mengunduh dokumen.
        $this->actingAs($owner)
            ->get(route('attachments.download', ['attachment' => $imageAttachment, 'inline' => 1]))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($owner)
            ->get(route('attachments.download', $pdfAttachment))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Pengguna lain ditolak 403 untuk unduh maupun pratinjau gambar.
        $this->actingAs($other)
            ->get(route('attachments.download', ['attachment' => $imageAttachment, 'inline' => 1]))
            ->assertForbidden();

        $this->actingAs($other)
            ->get(route('attachments.download', $pdfAttachment))
            ->assertForbidden();
    }

    public function test_pemindai_content_validation_menolak_eicar_script_dan_berkas_terlalu_besar(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);

        // EICAR dalam file teks.
        $eicar = UploadedFile::fake()->createWithContent(
            'eicar.txt',
            'X5O!P%@AP[4\PZX54(P^)7CC)7}$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*',
        );
        $this->actingAs($owner)
            ->postJson(route('messages.store', $conversation), [
                'content' => 'Uji EICAR',
                'attachments' => [$eicar],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('attachments');

        // Script PHP dalam ekstensi .txt.
        $phpInTxt = UploadedFile::fake()->createWithContent('catatan.txt', '<?php echo "evil"; ?>');
        $this->actingAs($owner)
            ->postJson(route('messages.store', $conversation), [
                'content' => 'Uji PHP',
                'attachments' => [$phpInTxt],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('attachments');

        // Ekstensi berbahaya .exe ditolak.
        $exe = UploadedFile::fake()->createWithContent('malware.exe', "MZ\x90\x00\x03\x00");
        $this->actingAs($owner)
            ->postJson(route('messages.store', $conversation), [
                'content' => 'Uji EXE',
                'attachments' => [$exe],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('attachments');

        // Ukuran > 10 MB ditolak.
        $tooBig = UploadedFile::fake()->create('terlalu-besar.pdf', 11000, 'application/pdf');
        $this->actingAs($owner)
            ->postJson(route('messages.store', $conversation), [
                'content' => 'Uji besar',
                'attachments' => [$tooBig],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('attachments');

        $this->assertSame(0, Attachment::count());
    }

    public function test_footer_publik_menampilkan_pemberdayaan_masyarakat_kelompok_9(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Pemberdayaan Masyarakat Kelompok 9')
            ->assertDontSee('KKN Kelompok 9');
    }
}
