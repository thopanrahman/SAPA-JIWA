<?php

namespace Tests\Feature\Authorization;

use App\Models\Attachment;
use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * V2 hanya mengizinkan akses ke resource milik akun sendiri.
 */
class PolicyTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_keluhan_hanya_dapat_dilihat_pemilik(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $otherStudent = $this->makeUser(User::ROLE_STUDENT);
        $teacher = $this->makeUser(User::ROLE_TEACHER);

        $complaint = Complaint::create([
            'student_user_id' => $owner->user_id,
            'feeling' => 'sedih',
            'category' => 'akademik',
            'content' => 'Keluhan uji policy.',
        ]);

        $this->assertTrue(Gate::forUser($owner)->allows('view', $complaint));
        $this->assertFalse(Gate::forUser($otherStudent)->allows('view', $complaint));
        $this->assertFalse(Gate::forUser($teacher)->allows('view', $complaint));

        $this->assertFalse(Gate::forUser($owner)->allows('update', $complaint));
        $this->assertFalse(Gate::forUser($teacher)->allows('delete', $complaint));
    }

    public function test_percakapan_hanya_dapat_diakses_pemilik(): void
    {
        $owner = $this->makeUser(User::ROLE_TEACHER);
        $other = $this->makeUser(User::ROLE_STUDENT);

        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);

        $this->assertTrue(Gate::forUser($owner)->allows('view', $conversation));
        $this->assertTrue(Gate::forUser($owner)->allows('sendMessage', $conversation));
        $this->assertFalse(Gate::forUser($other)->allows('view', $conversation));
        $this->assertFalse(Gate::forUser($other)->allows('sendMessage', $conversation));
    }

    public function test_pesan_hanya_dapat_diedit_pengirim_dan_dilihat_pemilik_ruang(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $other = $this->makeUser(User::ROLE_TEACHER);

        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);
        $message = new Message([
            'conversation_id' => $conversation->conversation_id,
            'sender_user_id' => $owner->user_id,
            'content' => 'Pesan pribadi.',
        ]);
        $message->save();

        $this->assertTrue(Gate::forUser($owner)->allows('view', $message));
        $this->assertTrue(Gate::forUser($owner)->allows('update', $message));
        $this->assertFalse(Gate::forUser($other)->allows('view', $message));
        $this->assertFalse(Gate::forUser($other)->allows('update', $message));
        $this->assertFalse(Gate::forUser($other)->allows('delete', $message));
    }

    public function test_lampiran_mengikuti_akses_pesan_induknya(): void
    {
        Storage::fake('local');

        $owner = $this->makeUser(User::ROLE_STUDENT);
        $other = $this->makeUser(User::ROLE_TEACHER);

        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);
        $message = new Message([
            'conversation_id' => $conversation->conversation_id,
            'sender_user_id' => $owner->user_id,
            'content' => 'Pesan dengan lampiran.',
        ]);
        $message->save();

        $attachment = Attachment::create([
            'message_id' => $message->message_id,
            'storage_key' => 'attachments/test/policy.pdf',
            'original_name' => 'policy.pdf',
            'mime_type_detected' => 'application/pdf',
            'size_bytes' => 8,
            'scan_status' => 'clean',
        ]);

        $this->assertTrue(Gate::forUser($owner)->allows('download', $attachment));
        $this->assertFalse(Gate::forUser($other)->allows('download', $attachment));
    }

    public function test_pengguna_hanya_boleh_melihat_akunnya_sendiri(): void
    {
        $actor = $this->makeUser(User::ROLE_STUDENT);
        $other = $this->makeUser(User::ROLE_TEACHER);

        $this->assertTrue(Gate::forUser($actor)->allows('view', $actor));
        $this->assertFalse(Gate::forUser($actor)->allows('view', $other));
        $this->assertFalse(Gate::forUser($actor)->allows('viewAny', User::class));
    }
}
