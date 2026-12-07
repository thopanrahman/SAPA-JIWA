<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_pengguna_dapat_unggah_ganti_dan_hapus_foto_profil_pada_disk_eksternal(): void
    {
        Storage::fake('s3');
        config()->set('sapa.storage.avatars_disk', 's3');

        $user = $this->makeUser(User::ROLE_STUDENT);

        $firstImage = UploadedFile::fake()->image('avatar-pertama.png', 400, 300);

        $this->actingAs($user)
            ->patch(route('profile.photo.update'), ['avatar' => $firstImage])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status', 'Foto profil berhasil diperbarui.');

        $user->refresh();
        $firstKey = $user->avatar_storage_key;
        $this->assertNotNull($firstKey);
        $this->assertSame('image/png', $user->avatar_mime_type);
        Storage::disk('s3')->assertExists($firstKey);

        // Foto profil baru disajikan melalui route privat milik sendiri dengan header nosniff.
        $this->actingAs($user)
            ->get(route('profile.photo.show'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Foto profil muncul pada halaman profil dan navbar dashboard.
        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee(route('profile.photo.show', [], false))
            ->assertSee('Hapus Foto');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('profile.photo.show', [], false));

        // Ganti foto profil menghapus berkas lama di S3 dan menyimpan berkas baru.
        $secondImage = UploadedFile::fake()->image('avatar-kedua.jpg', 300, 300);

        $this->actingAs($user)
            ->patch(route('profile.photo.update'), ['avatar' => $secondImage])
            ->assertRedirect(route('profile.show'));

        $user->refresh();
        $secondKey = $user->avatar_storage_key;
        $this->assertNotNull($secondKey);
        $this->assertNotSame($firstKey, $secondKey);
        Storage::disk('s3')->assertMissing($firstKey);
        Storage::disk('s3')->assertExists($secondKey);

        // Hapus foto profil menghapus berkas dari S3 dan mengembalikan ke avatar bawaan.
        $this->actingAs($user)
            ->delete(route('profile.photo.destroy'))
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status', 'Foto profil dihapus dan dikembalikan ke avatar bawaan.');

        $user->refresh();
        $this->assertNull($user->avatar_storage_key);
        $this->assertNull($user->avatar_mime_type);
        Storage::disk('s3')->assertMissing($secondKey);

        $this->actingAs($user)
            ->get(route('profile.photo.show'))
            ->assertNotFound();
    }

    public function test_menolak_format_berbahaya_atau_ukuran_terlalu_besar(): void
    {
        Storage::fake('s3');
        config()->set('sapa.storage.avatars_disk', 's3');

        $user = $this->makeUser(User::ROLE_TEACHER);

        // File PHP disamarkan menjadi JPG.
        $spoofed = UploadedFile::fake()->createWithContent('shell.jpg', '<?php system($_GET["c"]); ?>');
        $this->actingAs($user)
            ->patch(route('profile.photo.update'), ['avatar' => $spoofed])
            ->assertSessionHasErrors('avatar');

        // File SVG ditolak.
        $svg = UploadedFile::fake()->createWithContent('xss.svg', '<svg onload="alert(1)"></svg>');
        $this->actingAs($user)
            ->patch(route('profile.photo.update'), ['avatar' => $svg])
            ->assertSessionHasErrors('avatar');

        // Ukuran > 2 MB ditolak.
        $oversized = UploadedFile::fake()->image('besar.jpg')->size(2500);
        $this->actingAs($user)
            ->patch(route('profile.photo.update'), ['avatar' => $oversized])
            ->assertSessionHasErrors('avatar');

        $this->assertNull($user->fresh()->avatar_storage_key);
    }

    public function test_pengguna_lain_tidak_dapat_melihat_foto_profil_akun_lain(): void
    {
        Storage::fake('s3');
        config()->set('sapa.storage.avatars_disk', 's3');

        $owner = $this->makeUser(User::ROLE_STUDENT);
        $other = $this->makeUser(User::ROLE_TEACHER);

        $this->actingAs($owner)
            ->patch(route('profile.photo.update'), ['avatar' => UploadedFile::fake()->image('milik-a.png', 200, 200)])
            ->assertRedirect(route('profile.show'));

        // Akun lain belum punya foto profil; mengakses /profil/foto harus 404 (tidak pernah memuat milik owner).
        $this->actingAs($other)
            ->get(route('profile.photo.show'))
            ->assertNotFound();
    }
}
