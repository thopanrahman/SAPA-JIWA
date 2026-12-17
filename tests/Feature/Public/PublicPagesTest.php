<?php

namespace Tests\Feature\Public;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Enam halaman publik SAPA JIWA. Kedua role melihat alur yang sama.
 */
class PublicPagesTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    /**
     * @return array<int, array{0: string, 1: string}>
     */
    private function publicPages(): array
    {
        return [
            ['home', 'Setiap perasaanmu'],
            ['kenali-perasaan', 'Kenali Perasaan'],
            ['story', 'Ruang Cerita'],
            ['messages', 'Pesan untuk Jiwa'],
            ['bantuan', 'Butuh Bantuan'],
            ['tentang', 'Tentang Kami'],
        ];
    }

    public function test_semua_halaman_publik_dapat_dibuka_tamu(): void
    {
        foreach ($this->publicPages() as [$route, $text]) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee($text)
                ->assertSee('SAPA JIWA');
        }
    }

    public function test_beranda_memuat_elemen_bantuan_tanpa_kontak_palsu(): void
    {
        $response = $this->get(route('home'))->assertOk();

        $response->assertSee('bukan layanan darurat');
        $response->assertSee('orang dewasa tepercaya');
        $response->assertSee('Informasi bantuan resmi sedang dikonfirmasi dengan pihak sekolah.');
        $response->assertSee(route('bantuan'), false);
        $response->assertDontSee('mailto:', false);
        $response->assertDontSee('tel:', false);
        $response->assertDontSee('0812');
    }

    public function test_halaman_publik_tidak_memuat_kontak_belum_terverifikasi(): void
    {
        $responseBantuan = $this->get(route('bantuan'))->assertOk();
        $responseBantuan->assertSee('MTs Muhammadiyah Samarinda');
        $responseBantuan->assertSee('05414115327');
        $responseBantuan->assertDontSee('0812');
        $responseBantuan->assertDontSee('mailto:', false);

        $responseTentang = $this->get(route('tentang'))->assertOk();
        $responseTentang->assertSee('MTs Muhammadiyah 1 Samarinda');
        $responseTentang->assertDontSee('0812');
        $responseTentang->assertDontSee('mailto:', false);
    }

    public function test_halaman_publik_tidak_menampilkan_data_akun_atau_pesan_pribadi(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT, ['name' => 'Nama Siswa Rahasia']);

        foreach ($this->publicPages() as [$route]) {
            $this->get(route($route))
                ->assertOk()
                ->assertDontSee('Nama Siswa Rahasia')
                ->assertDontSee($student->email)
                ->assertDontSee('@sapa-jiwa.test');
        }
    }

    public function test_ruang_cerita_mengarahkan_tamu_ke_login(): void
    {
        $this->get(route('story'))
            ->assertOk()
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false)
            ->assertSee('bukan layanan anonim')
            ->assertSee('verifikasi email')
            ->assertDontSee(route('student.conversation.show'), false)
            ->assertDontSee(route('student.complaints.create'), false);
    }

    public function test_ruang_cerita_menampilkan_alur_yang_sama_untuk_kedua_role(): void
    {
        foreach ([User::ROLE_STUDENT, User::ROLE_TEACHER] as $role) {
            $user = $this->makeUser($role, ['email' => 'cerita.'.$role.'@sapa-jiwa.test']);

            $this->actingAs($user)
                ->get(route('story'))
                ->assertOk()
                ->assertSee(route('student.conversation.show'), false)
                ->assertSee(route('student.complaints.create'), false)
                ->assertDontSee('/bk', false)
                ->assertDontSee('/admin', false)
                ->assertDontSee('Anda masuk sebagai');
        }
    }

    public function test_tujuh_dialog_perasaan_memiliki_atribut_aksesibilitas(): void
    {
        $response = $this->get(route('kenali-perasaan'))->assertOk();

        foreach (['senang', 'sedih', 'marah', 'cemas', 'kecewa', 'bingung', 'lelah'] as $slug) {
            $response->assertSee('id="dialog-'.$slug.'"', false);
            $response->assertSee('data-dialog-target="dialog-'.$slug.'"', false);
            $response->assertSee('aria-labelledby="dialog-'.$slug.'-judul"', false);
        }

        $this->assertSame(7, substr_count($response->getContent(), 'role="dialog"'));
        $this->assertSame(7, substr_count($response->getContent(), 'aria-modal="true"'));
        $this->assertSame(7, substr_count($response->getContent(), 'aria-haspopup="dialog"'));
    }

    public function test_halaman_bantuan_publik_tersedia(): void
    {
        $this->get(route('bantuan'))
            ->assertOk()
            ->assertSee('Butuh Bantuan')
            ->assertSee('orang dewasa tepercaya')
            ->assertSee(route('story'), false);
    }

    public function test_halaman_edukasi_memuat_panduan_hubungan_anak_dan_orang_tua(): void
    {
        $this->get(route('bantuan'))
            ->assertOk()
            ->assertSee('Menjaga Komunikasi Sehat di Rumah')
            ->assertSee('Sampaikan perasaan dengan tenang')
            ->assertSee('Hadapi beda pendapat dengan sehat');

        $this->get(route('messages'))
            ->assertOk()
            ->assertSee('Beda pendapat dengan orang tua itu wajar');
    }
}
