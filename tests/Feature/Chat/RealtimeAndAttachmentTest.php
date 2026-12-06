<?php

namespace Tests\Feature\Chat;

use App\Events\MessageRead;
use App\Events\MessageSent;
use App\Events\MessageUpdated;
use App\Models\Attachment;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class RealtimeAndAttachmentTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_mengirim_pesan_menyiarkan_event_message_sent(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);

        Event::fake([MessageSent::class]);

        $this->actingAs($owner)
            ->postJson(route('messages.store', $conversation), ['content' => 'Halo real-time.'])
            ->assertOk()
            ->assertJsonPath('message.content', 'Halo real-time.');

        Event::assertDispatched(MessageSent::class);
    }

    public function test_mengedit_pesan_menyiarkan_event_message_updated(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);
        $message = $this->sendMessage($owner, $conversation, 'Pesan awal.');

        Event::fake([MessageUpdated::class]);

        $this->actingAs($owner)
            ->patchJson(route('messages.update', $message), ['content' => 'Pesan diedit.'])
            ->assertOk()
            ->assertJsonPath('message.content', 'Pesan diedit.');

        Event::assertDispatched(MessageUpdated::class);
    }

    public function test_membuka_percakapan_tidak_menandai_pesan_sendiri_terbaca(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);

        $message = $this->sendMessage($owner, $conversation, 'Pesan milik pemilik percakapan.');
        $this->assertNull($message->read_at);

        Event::fake([MessageRead::class]);

        $this->actingAs($owner)->get(route('student.conversation.show'))->assertOk();

        // V2 tidak memiliki pengirim lintas pengguna, sehingga pesan sendiri tidak
        // pernah dianggap sebagai pesan masuk dan tidak memicu event terbaca.
        Event::assertNotDispatched(MessageRead::class);
        $this->assertNull($message->fresh()->read_at);
    }

    public function test_lampiran_valid_tersimpan_privat_dan_dapat_diunduh_pemilik(): void
    {
        Storage::fake('local');

        $owner = $this->makeUser(User::ROLE_STUDENT);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);

        $pdf = UploadedFile::fake()->createWithContent('catatan.pdf', "%PDF-1.4\n% demo lampiran\n");

        $this->actingAs($owner)
            ->post(route('messages.store', $conversation), [
                'content' => 'Saya lampirkan catatan.',
                'attachments' => [$pdf],
            ])
            ->assertRedirect();

        $attachment = Attachment::first();
        $this->assertNotNull($attachment);
        $this->assertSame('clean', $attachment->scan_status);
        $this->assertStringStartsWith('attachments/', $attachment->storage_key);
        Storage::disk('local')->assertExists($attachment->storage_key);

        $this->actingAs($owner)
            ->get(route('attachments.download', $attachment))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_lampiran_tidak_dapat_diunduh_pengguna_tidak_berhak(): void
    {
        Storage::fake('local');

        $owner = $this->makeUser(User::ROLE_TEACHER);
        $other = $this->makeUser(User::ROLE_STUDENT);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);

        $this->actingAs($owner)->post(route('messages.store', $conversation), [
            'content' => 'Lampiran privat.',
            'attachments' => [UploadedFile::fake()->createWithContent('privat.pdf', "%PDF-1.4\n% x\n")],
        ]);

        $attachment = Attachment::first();

        $this->actingAs($other)->get(route('attachments.download', $attachment))->assertForbidden();
    }

    public function test_lampiran_belum_bersih_tidak_dapat_diunduh(): void
    {
        Storage::fake('local');

        $owner = $this->makeUser(User::ROLE_STUDENT);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);

        $this->actingAs($owner)->post(route('messages.store', $conversation), [
            'content' => 'Lampiran terkarantina.',
            'attachments' => [UploadedFile::fake()->createWithContent('karantina.pdf', "%PDF-1.4\n% x\n")],
        ]);

        $attachment = Attachment::first();
        $attachment->forceFill(['scan_status' => 'quarantined'])->save();

        $this->actingAs($owner)
            ->get(route('attachments.download', $attachment))
            ->assertNotFound();
    }

    public function test_ekstensi_berbahaya_ditolak(): void
    {
        Storage::fake('local');

        $owner = $this->makeUser(User::ROLE_STUDENT);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);

        $this->actingAs($owner)->post(route('messages.store', $conversation), [
            'content' => 'Berkas berbahaya.',
            'attachments' => [UploadedFile::fake()->createWithContent('evil.php', "<?php echo 'x';")],
        ])->assertSessionHasErrors('attachments');

        $this->assertSame(0, Attachment::count());
    }

    public function test_isi_berkas_tidak_sesuai_ekstensi_ditolak(): void
    {
        Storage::fake('local');

        $owner = $this->makeUser(User::ROLE_STUDENT);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);

        $this->actingAs($owner)->post(route('messages.store', $conversation), [
            'content' => 'Palsu.',
            'attachments' => [UploadedFile::fake()->createWithContent('palsu.pdf', 'bukan pdf sama sekali')],
        ])->assertSessionHasErrors('attachments');

        $this->assertSame(0, Attachment::count());
    }

    public function test_maksimal_lima_lampiran_ditolak(): void
    {
        Storage::fake('local');

        $owner = $this->makeUser(User::ROLE_STUDENT);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);

        $files = [];
        for ($i = 1; $i <= 6; $i++) {
            $files[] = UploadedFile::fake()->createWithContent("file{$i}.pdf", "%PDF-1.4\n% x\n");
        }

        $this->actingAs($owner)->post(route('messages.store', $conversation), [
            'content' => 'Terlalu banyak lampiran.',
            'attachments' => $files,
        ])->assertSessionHasErrors('attachments');

        $this->assertSame(0, Attachment::count());
    }

    public function test_lampiran_lebih_dari_10_mb_ditolak(): void
    {
        Storage::fake('local');

        $owner = $this->makeUser(User::ROLE_STUDENT);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);

        $this->actingAs($owner)->post(route('messages.store', $conversation), [
            'content' => 'Berkas besar.',
            'attachments' => [UploadedFile::fake()->create('besar.pdf', 11 * 1024)],
        ])->assertSessionHasErrors('attachments');

        $this->assertSame(0, Attachment::count());
    }

    private function sendMessage(User $sender, Conversation $conversation, string $content): Message
    {
        $this->actingAs($sender)->post(route('messages.store', $conversation), ['content' => $content]);

        return Message::latest('message_id')->firstOrFail();
    }
}
