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
        [$student, , $conversation] = $this->assignedConversation();

        Event::fake([MessageSent::class]);

        $this->actingAs($student)
            ->postJson(route('messages.store', $conversation), ['content' => 'Halo real-time.'])
            ->assertOk()
            ->assertJsonPath('message.content', 'Halo real-time.');

        Event::assertDispatched(MessageSent::class);
    }

    public function test_mengedit_pesan_menyiarkan_event_message_updated(): void
    {
        [$student, , $conversation] = $this->assignedConversation();
        $message = $this->sendMessage($student, $conversation, 'Pesan awal.');

        Event::fake([MessageUpdated::class]);

        $this->actingAs($student)
            ->patchJson(route('messages.update', $message), ['content' => 'Pesan diedit.'])
            ->assertOk()
            ->assertJsonPath('message.content', 'Pesan diedit.');

        Event::assertDispatched(MessageUpdated::class);
    }

    public function test_membuka_percakapan_menyiarkan_event_terbaca(): void
    {
        [$student, $counselor, $conversation] = $this->assignedConversation();
        $this->sendMessage($counselor, $conversation, 'Balasan untuk siswa.');

        Event::fake([MessageRead::class]);

        $this->actingAs($student)->get(route('student.conversation.show'))->assertOk();

        Event::assertDispatched(MessageRead::class);
    }

    public function test_lampiran_valid_tersimpan_privat_dan_dapat_diunduh(): void
    {
        Storage::fake('local');

        [$student, $counselor, $conversation] = $this->assignedConversation();

        $pdf = UploadedFile::fake()->createWithContent('catatan.pdf', "%PDF-1.4\n% demo lampiran\n");

        $this->actingAs($student)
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

        // Pengirim dan Guru BK yang ditugaskan dapat mengunduh.
        $this->actingAs($student)
            ->get(route('attachments.download', $attachment))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($counselor)
            ->get(route('attachments.download', $attachment))
            ->assertOk();
    }

    public function test_lampiran_tidak_dapat_diunduh_pengguna_tidak_berhak(): void
    {
        Storage::fake('local');

        [$student, , $conversation] = $this->assignedConversation();
        $other = $this->makeUser(User::ROLE_STUDENT);
        $unassignedCounselor = $this->makeUser(User::ROLE_COUNSELOR);

        $this->actingAs($student)->post(route('messages.store', $conversation), [
            'content' => 'Lampiran privat.',
            'attachments' => [UploadedFile::fake()->createWithContent('privat.pdf', "%PDF-1.4\n% x\n")],
        ]);

        $attachment = Attachment::first();

        $this->actingAs($other)->get(route('attachments.download', $attachment))->assertForbidden();
        $this->actingAs($unassignedCounselor)->get(route('attachments.download', $attachment))->assertForbidden();
    }

    public function test_lampiran_belum_bersih_tidak_dapat_diunduh(): void
    {
        Storage::fake('local');

        [$student, , $conversation] = $this->assignedConversation();

        $this->actingAs($student)->post(route('messages.store', $conversation), [
            'content' => 'Lampiran terkarantina.',
            'attachments' => [UploadedFile::fake()->createWithContent('karantina.pdf', "%PDF-1.4\n% x\n")],
        ]);

        $attachment = Attachment::first();
        $attachment->forceFill(['scan_status' => 'quarantined'])->save();

        $this->actingAs($student)
            ->get(route('attachments.download', $attachment))
            ->assertNotFound();
    }

    public function test_ekstensi_berbahaya_ditolak(): void
    {
        Storage::fake('local');

        [$student, , $conversation] = $this->assignedConversation();

        $this->actingAs($student)->post(route('messages.store', $conversation), [
            'content' => 'Berkas berbahaya.',
            'attachments' => [UploadedFile::fake()->createWithContent('evil.php', "<?php echo 'x';")],
        ])->assertSessionHasErrors('attachments');

        $this->assertSame(0, Attachment::count());
    }

    public function test_isi_berkas_tidak_sesuai_ekstensi_ditolak(): void
    {
        Storage::fake('local');

        [$student, , $conversation] = $this->assignedConversation();

        $this->actingAs($student)->post(route('messages.store', $conversation), [
            'content' => 'Palsu.',
            'attachments' => [UploadedFile::fake()->createWithContent('palsu.pdf', 'bukan pdf sama sekali')],
        ])->assertSessionHasErrors('attachments');

        $this->assertSame(0, Attachment::count());
    }

    public function test_maksimal_lima_lampiran_ditolak(): void
    {
        Storage::fake('local');

        [$student, , $conversation] = $this->assignedConversation();

        $files = [];
        for ($i = 1; $i <= 6; $i++) {
            $files[] = UploadedFile::fake()->createWithContent("file{$i}.pdf", "%PDF-1.4\n% x\n");
        }

        $this->actingAs($student)->post(route('messages.store', $conversation), [
            'content' => 'Terlalu banyak lampiran.',
            'attachments' => $files,
        ])->assertSessionHasErrors('attachments');

        $this->assertSame(0, Attachment::count());
    }

    public function test_lampiran_lebih_dari_10_mb_ditolak(): void
    {
        Storage::fake('local');

        [$student, , $conversation] = $this->assignedConversation();

        $this->actingAs($student)->post(route('messages.store', $conversation), [
            'content' => 'Berkas besar.',
            'attachments' => [UploadedFile::fake()->create('besar.pdf', 11 * 1024)],
        ])->assertSessionHasErrors('attachments');

        $this->assertSame(0, Attachment::count());
    }

    /**
     * @return array{0: User, 1: User, 2: Conversation}
     */
    private function assignedConversation(): array
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $conversation = Conversation::create(['student_user_id' => $student->user_id]);

        $this->actingAs($student)
            ->post(route('student.conversation.assign'), ['teacher_user_id' => $counselor->user_id]);

        return [$student, $counselor, $conversation];
    }

    private function sendMessage(User $sender, Conversation $conversation, string $content): Message
    {
        $this->actingAs($sender)->post(route('messages.store', $conversation), ['content' => $content]);

        return Message::latest('message_id')->firstOrFail();
    }
}
