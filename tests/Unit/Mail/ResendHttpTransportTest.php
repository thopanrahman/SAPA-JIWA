<?php

namespace Tests\Unit\Mail;

use App\Mail\ResendHttpTransport;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class ResendHttpTransportTest extends TestCase
{
    public function test_mengirim_email_melalui_resend_https_api(): void
    {
        Http::fake([
            'https://api.resend.com/emails' => Http::response(['id' => 're_test_123'], 200),
        ]);

        $transport = new ResendHttpTransport('re_test_key_placeholder');
        $email = (new Email)
            ->from(new Address('noreply@example.test', 'SAPA JIWA'))
            ->to('pengguna@example.test')
            ->subject('Verifikasi Email')
            ->html('<p>Halo</p>')
            ->text('Halo');

        $transport->send($email);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.resend.com/emails'
                && $request->hasHeader('Authorization', 'Bearer re_test_key_placeholder')
                && $request['from'] === 'SAPA JIWA <noreply@example.test>'
                && $request['to'] === ['pengguna@example.test']
                && $request['subject'] === 'Verifikasi Email'
                && $request['html'] === '<p>Halo</p>'
                && $request['text'] === 'Halo';
        });
    }

    public function test_gagal_saat_api_key_kosong(): void
    {
        $transport = new ResendHttpTransport('');
        $email = (new Email)
            ->from('noreply@example.test')
            ->to('pengguna@example.test')
            ->subject('Tes')
            ->text('Isi');

        $this->expectException(RuntimeException::class);
        $transport->send($email);
    }

    public function test_melempar_exception_saat_resend_api_menolak(): void
    {
        Http::fake([
            'https://api.resend.com/emails' => Http::response(['message' => 'Domain belum diverifikasi'], 403),
        ]);

        $transport = new ResendHttpTransport('re_test_key_placeholder');
        $email = (new Email)
            ->from('noreply@example.test')
            ->to('pengguna@example.test')
            ->subject('Tes')
            ->text('Isi');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Domain belum diverifikasi');
        $transport->send($email);
    }
}
