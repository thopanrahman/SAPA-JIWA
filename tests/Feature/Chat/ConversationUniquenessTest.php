<?php

namespace Tests\Feature\Chat;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Satu siswa hanya punya satu ruang percakapan permanen.
 */
class ConversationUniquenessTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_keluhan_berulang_tidak_membuat_percakapan_ganda(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        foreach (['Cerita pertama.', 'Cerita kedua.'] as $content) {
            $this->actingAs($student)
                ->post(route('student.complaints.store'), [
                    'feeling' => 'sedih',
                    'category' => 'akademik',
                    'content' => $content,
                ])
                ->assertRedirect();
        }

        $this->assertSame(1, Conversation::where('student_user_id', $student->user_id)->count());
    }

    public function test_penyisipan_percakapan_ganda_diabaikan_diam_diam(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        foreach ([1, 2] as $attempt) {
            Conversation::query()->insertOrIgnore([
                'student_user_id' => $student->user_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->assertSame(1, Conversation::where('student_user_id', $student->user_id)->count());
    }
}
