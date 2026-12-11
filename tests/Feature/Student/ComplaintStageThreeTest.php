<?php

namespace Tests\Feature\Student;

use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Tahap 3: penjelasan privasi sebelum cerita pertama dan umpan balik
 * yang hanya muncul setelah cerita benar-benar tersimpan di server.
 */
class ComplaintStageThreeTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_penjelasan_privasi_tampil_terbuka_sebelum_cerita_pertama(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        $response = $this->actingAs($student)->get(route('student.complaints.create'));

        $response->assertOk()
            ->assertSee('data-first-story="1"', false)
            ->assertSee('Sebelum bercerita, ini yang perlu kamu tahu')
            ->assertSee('hanya dapat dibuka dari akunmu sendiri')
            ->assertSee('Belum ada halaman atau akses untuk Guru BK maupun admin')
            ->assertSee('tidak dikirim otomatis ke Guru BK')
            ->assertSee('tidak dapat diubah atau dihapus')
            ->assertSee('menyembunyikannya dari tampilan akunmu')
            ->assertSee('bukan layanan darurat')
            ->assertSee('Saya mengerti, lanjutkan');

        $html = (string) $response->getContent();

        $this->assertSame(
            1,
            preg_match('/<details\b[^>]*\bdata-first-story="1"[^>]*\bopen\b/i', $html),
            'Penjelasan privasi harus terbuka sebelum cerita pertama.',
        );
    }

    public function test_penjelasan_privasi_tidak_terbuka_otomatis_setelah_ada_cerita_tetapi_tetap_dapat_dibaca(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        Complaint::create([
            'student_user_id' => $student->user_id,
            'feeling' => 'sedih',
            'category' => 'pribadi',
            'content' => 'Cerita pertama yang sudah tersimpan.',
        ]);

        $response = $this->actingAs($student)->get(route('student.complaints.create'));

        $response->assertOk()
            ->assertSee('data-first-story="0"', false)
            ->assertSee('Sebelum bercerita, ini yang perlu kamu tahu')
            ->assertSee('Saya mengerti, lanjutkan');

        $html = (string) $response->getContent();

        $this->assertSame(
            0,
            preg_match('/<details\b[^>]*\bdata-first-story="0"[^>]*\bopen\b/i', $html),
            'Penjelasan privasi tidak boleh terbuka otomatis setelah pengguna punya cerita.',
        );
    }

    public function test_cerita_tersimpan_menampilkan_konfirmasi_dan_pesan_supportif(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        $response = $this->actingAs($student)->post(route('student.complaints.store'), [
            'feeling' => 'cemas',
            'category' => 'akademik',
            'content' => 'Saya cemas menghadapi ujian minggu depan.',
        ]);

        $complaint = Complaint::firstOrFail();

        $response->assertRedirect(route('student.complaints.show', $complaint))
            ->assertSessionHas('complaint_created', true)
            ->assertSessionMissing('status');

        $this->actingAs($student)
            ->get(route('student.complaints.show', $complaint))
            ->assertOk()
            ->assertSee('Cerita kamu sudah tersimpan.')
            ->assertSee('Terima kasih sudah berani menceritakan ini.')
            ->assertSee('Tidak ada perasaan yang salah')
            ->assertSee('hanya bisa dibuka dari akunmu');

        // Flash hanya berlaku sekali; memuat ulang halaman tidak mengulang klaim sukses.
        $this->actingAs($student)
            ->get(route('student.complaints.show', $complaint))
            ->assertOk()
            ->assertDontSee('Cerita kamu sudah tersimpan.');
    }

    public function test_klik_ganda_dengan_isi_sama_tidak_membuat_cerita_ganda(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        $payload = [
            'feeling' => 'lelah',
            'category' => 'akademik',
            'content' => 'Saya lelah dengan tugas minggu ini.',
        ];

        $first = $this->actingAs($student)->post(route('student.complaints.store'), $payload);
        $complaint = Complaint::firstOrFail();

        $first->assertRedirect(route('student.complaints.show', $complaint));

        $second = $this->actingAs($student)->post(route('student.complaints.store'), $payload);

        $second->assertRedirect(route('student.complaints.show', $complaint));

        $this->assertSame(1, Complaint::count());
    }

    public function test_kegagalan_validasi_tidak_menampilkan_konfirmasi_sukses(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        $response = $this->from(route('student.complaints.create'))
            ->actingAs($student)
            ->post(route('student.complaints.store'), [
                'feeling' => 'tidak-valid',
                'category' => 'tidak-valid',
                'content' => '',
            ]);

        $response->assertRedirect(route('student.complaints.create'))
            ->assertSessionHasErrors(['feeling', 'category', 'content'])
            ->assertSessionMissing('complaint_created');

        $this->assertSame(0, Complaint::count());

        $this->actingAs($student)
            ->get(route('student.complaints.create'))
            ->assertOk()
            ->assertDontSee('Cerita kamu sudah tersimpan.');
    }

    public function test_formulir_memakai_penjaga_klik_ganda_yang_sudah_ada(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($student)->get(route('student.complaints.create'))
            ->assertOk()
            ->assertSee('x-data="submitState"', false)
            ->assertSee('x-on:submit="startSubmit"', false)
            ->assertSee('x-bind:disabled="submitting"', false)
            ->assertSee('Menyimpan cerita...');
    }
}
