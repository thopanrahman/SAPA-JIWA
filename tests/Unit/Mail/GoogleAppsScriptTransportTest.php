<?php

namespace Tests\Unit\Mail;

use App\Mail\GoogleAppsScriptTransport;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class GoogleAppsScriptTransportTest extends TestCase
{
    private const TEST_URL = 'https://script.google.com/macros/s/AKfycb_test_deployment_id/exec';

    private const TEST_SECRET = '0123456789abcdef0123456789abcdef0123456789abcdef';

    public function test_mengirim_email_dengan_tanda_tangan_hmac_sha256_valid(): void
    {
        Http::fake([
            self::TEST_URL => Http::response(['ok' => true, 'remaining_quota' => 95], 200),
        ]);

        $transport = new GoogleAppsScriptTransport(self::TEST_URL, self::TEST_SECRET, 15);
        $email = (new Email)
            ->from(new Address('noreply@sapajiwa.local', 'SAPA JIWA'))
            ->to('responden.lain@gmail.com')
            ->subject('Verifikasi Email SAPA JIWA')
            ->html('<p>Klik <a href="https://sapa-jiwa-demo-production.up.railway.app/email/verify/1/abc">verifikasi</a></p>')
            ->text('Buka https://sapa-jiwa-demo-production.up.railway.app/email/verify/1/abc');

        $transport->send($email);

        Http::assertSent(function (Request $request): bool {
            if ($request->url() !== self::TEST_URL || $request->method() !== 'POST') {
                return false;
            }

            $expectedSignature = GoogleAppsScriptTransport::sign(
                self::TEST_SECRET,
                (int) $request['timestamp'],
                (string) $request['nonce'],
                (string) $request['to'],
                (string) $request['subject'],
                (string) $request['html'],
                (string) $request['text'],
            );

            return $request['to'] === 'responden.lain@gmail.com'
                && $request['from_name'] === 'SAPA JIWA'
                && $request['subject'] === 'Verifikasi Email SAPA JIWA'
                && hash_equals($expectedSignature, (string) $request['signature'])
                && ! str_contains($request->body(), self::TEST_SECRET);
        });
    }

    public function test_mailer_google_apps_script_terdaftar_di_laravel(): void
    {
        config()->set('services.google_apps_script.url', self::TEST_URL);
        config()->set('services.google_apps_script.secret', self::TEST_SECRET);
        config()->set('services.google_apps_script.timeout', 15);

        Http::fake([
            self::TEST_URL => Http::response(['ok' => true, 'remaining_quota' => 99], 200),
        ]);

        Mail::mailer('google_apps_script')->raw('Tautan uji https://sapa-jiwa-demo-production.up.railway.app', function ($message): void {
            $message->to('responden.non.gmail@example.org')->subject('Tes Mailer');
        });

        Http::assertSent(fn (Request $request): bool => $request->url() === self::TEST_URL
            && $request['to'] === 'responden.non.gmail@example.org');
    }

    public function test_menolak_endpoint_non_https_atau_secret_kosong(): void
    {
        $email = (new Email)
            ->from('noreply@sapajiwa.local')
            ->to('responden@example.test')
            ->subject('Tes')
            ->text('Isi');

        $this->expectException(RuntimeException::class);
        (new GoogleAppsScriptTransport('http://script.google.com/macros/s/abc/exec', self::TEST_SECRET))->send($email);
    }

    public function test_melempar_exception_saat_secret_kosong(): void
    {
        $email = (new Email)
            ->from('noreply@sapajiwa.local')
            ->to('responden@example.test')
            ->subject('Tes')
            ->text('Isi');

        $this->expectException(RuntimeException::class);
        (new GoogleAppsScriptTransport(self::TEST_URL, ''))->send($email);
    }

    public function test_melempar_exception_saat_respons_bukan_json_seperti_halaman_login_google(): void
    {
        Http::fake([
            self::TEST_URL => Http::response('<!DOCTYPE html><html><body>Sign in - Google Accounts</body></html>', 200, ['Content-Type' => 'text/html']),
        ]);

        $email = (new Email)
            ->from('noreply@sapajiwa.local')
            ->to('responden@example.test')
            ->subject('Tes')
            ->text('Isi');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('bukan JSON valid');
        (new GoogleAppsScriptTransport(self::TEST_URL, self::TEST_SECRET))->send($email);
    }

    public function test_melempar_exception_saat_gateway_menolak_permintaan(): void
    {
        Http::fake([
            self::TEST_URL => Http::response([
                'ok' => false,
                'code' => 'QUOTA_EXCEEDED',
                'message' => 'Kuota pengiriman harian Gmail Apps Script telah habis.',
            ], 200),
        ]);

        $email = (new Email)
            ->from('noreply@sapajiwa.local')
            ->to('responden@example.test')
            ->subject('Tes')
            ->text('Isi');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('QUOTA_EXCEEDED');
        (new GoogleAppsScriptTransport(self::TEST_URL, self::TEST_SECRET))->send($email);
    }
}
