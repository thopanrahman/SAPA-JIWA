<?php

namespace Tests\Feature\Counselor;

use App\Models\ActivationCode;
use App\Models\SchoolClass;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class ActivationCodeTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_guru_bk_membuat_kode_dengan_kuota_dan_masa_berlaku_tujuh_hari(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $class = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027']);

        $this->createRoster($class, 'A-1');
        $this->createRoster($class, 'A-2');
        $this->createRoster($class, 'A-3');

        // Satu siswa sudah punya akun sehingga tidak dihitung dalam kuota.
        $existing = $this->makeUser(User::ROLE_STUDENT);
        $this->createRoster($class, 'A-4', $existing);

        $response = $this->actingAs($counselor)
            ->post(route('counselor.activation-codes.store'), ['class_id' => $class->class_id]);

        $code = ActivationCode::first();

        $this->assertNotNull($code);
        $this->assertSame(3, $code->max_uses);
        $this->assertSame(0, $code->used_count);
        $this->assertSame($counselor->user_id, $code->created_by);
        $this->assertTrue($code->expires_at->between(now()->addDays(6), now()->addDays(8)));

        $plain = session('activation_code_plain');
        $this->assertNotEmpty($plain);
        $response->assertRedirect(route('counselor.activation-codes.show', $code));

        $this->assertFalse($code->code_hash === $plain, 'Kode tidak boleh disimpan sebagai plaintext.');
    }

    public function test_kode_baru_mencabut_kode_sebelumnya_di_kelas_yang_sama(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $class = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027']);
        $this->createRoster($class, 'B-1');

        $this->actingAs($counselor)->post(route('counselor.activation-codes.store'), ['class_id' => $class->class_id]);
        $first = ActivationCode::latest('activation_code_id')->first();

        $this->actingAs($counselor)->post(route('counselor.activation-codes.store'), ['class_id' => $class->class_id]);
        $second = ActivationCode::latest('activation_code_id')->first();

        $this->assertNotNull($first->fresh()->revoked_at);
        $this->assertNull($second->revoked_at);
        $this->assertSame(1, ActivationCode::where('class_id', $class->class_id)->whereNull('revoked_at')->count());
    }

    public function test_kelas_dengan_semua_siswa_berakun_tidak_dapat_dibuatkan_kode(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $class = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027']);

        $this->createRoster($class, 'C-1', $this->makeUser(User::ROLE_STUDENT));

        $this->actingAs($counselor)
            ->post(route('counselor.activation-codes.store'), ['class_id' => $class->class_id])
            ->assertSessionHasErrors('class_id');

        $this->assertSame(0, ActivationCode::count());
    }

    public function test_siswa_tidak_dapat_membuat_kode_aktivasi(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $class = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027']);

        $this->actingAs($student)->get(route('counselor.activation-codes.index'))->assertForbidden();
        $this->actingAs($student)
            ->post(route('counselor.activation-codes.store'), ['class_id' => $class->class_id])
            ->assertForbidden();
    }

    public function test_guru_bk_dapat_mencabut_kode(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $class = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027']);
        $this->createRoster($class, 'D-1');

        $this->actingAs($counselor)->post(route('counselor.activation-codes.store'), ['class_id' => $class->class_id]);
        $code = ActivationCode::first();

        $this->actingAs($counselor)
            ->post(route('counselor.activation-codes.revoke', $code))
            ->assertRedirect(route('counselor.activation-codes.index'));

        $this->assertNotNull($code->fresh()->revoked_at);
    }

    public function test_halaman_detail_menampilkan_kode_hanya_sekali(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $class = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027']);
        $this->createRoster($class, 'E-1');

        $response = $this->actingAs($counselor)
            ->post(route('counselor.activation-codes.store'), ['class_id' => $class->class_id]);

        $plain = session('activation_code_plain');
        $code = ActivationCode::first();

        $this->actingAs($counselor)
            ->get(route('counselor.activation-codes.show', $code))
            ->assertOk()
            ->assertSee($plain);

        // Kunjungan kedua tidak lagi menampilkan kode.
        $this->actingAs($counselor)
            ->get(route('counselor.activation-codes.show', $code))
            ->assertOk()
            ->assertDontSee('Kode aktivasi (tampil sekali)');
    }

    private function createRoster(SchoolClass $class, string $nis, ?User $user = null): StudentRoster
    {
        return StudentRoster::create([
            'nis' => 'TEST-'.$nis,
            'student_name' => 'Siswa '.$nis,
            'class_id' => $class->class_id,
            'student_status' => 'active',
            'user_id' => $user?->user_id,
        ]);
    }
}
