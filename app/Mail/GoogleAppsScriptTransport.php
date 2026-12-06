<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

/**
 * Transport email HTTPS melalui Google Apps Script Web App + Gmail.
 *
 * Google Apps Script `doPost(e)` tidak mengekspos header HTTP kustom seperti
 * `Authorization`, serta merespons POST dengan HTTP 302 menuju endpoint echo
 * (`script.googleusercontent.com`). Oleh karena itu:
 * - Autentikasi memakai tanda tangan HMAC-SHA256 pada body JSON bersama
 *   `timestamp` dan `nonce` acak agar secret tidak pernah dikirim plaintext
 *   maupun berada di URL, serta terlindung dari replay attack.
 * - Redirect 302 diikuti otomatis dengan `strict => false` (POST -> GET echo)
 *   dan hanya melalui HTTPS.
 */
class GoogleAppsScriptTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $url,
        private readonly string $secret,
        private readonly int $timeout = 15,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $endpoint = trim($this->url);
        if ($endpoint === '' || ! str_starts_with($endpoint, 'https://')) {
            throw new RuntimeException('GOOGLE_APPS_SCRIPT_URL belum dikonfigurasi atau tidak menggunakan HTTPS.');
        }

        if (trim($this->secret) === '') {
            throw new RuntimeException('GOOGLE_APPS_SCRIPT_SECRET belum dikonfigurasi.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $recipients = $email->getTo();

        if ($recipients === []) {
            throw new RuntimeException('Alamat email penerima tidak ditemukan.');
        }

        $to = trim($recipients[0]->getAddress());
        $subject = trim((string) ($email->getSubject() ?? ''));
        $html = (string) ($email->getHtmlBody() ?? '');
        $text = (string) ($email->getTextBody() ?? '');

        if ($text === '' && $html !== '') {
            $text = trim(strip_tags($html));
        }

        $fromAddresses = $email->getFrom();
        $fromName = $fromAddresses !== [] ? trim($fromAddresses[0]->getName()) : '';
        if ($fromName === '') {
            $fromName = (string) config('mail.from.name', config('app.name', 'SAPA JIWA'));
        }

        $replyToAddresses = $email->getReplyTo();
        $replyTo = $replyToAddresses !== [] ? trim($replyToAddresses[0]->getAddress()) : null;

        $timestamp = time();
        $nonce = bin2hex(random_bytes(16));
        $signature = self::sign($this->secret, $timestamp, $nonce, $to, $subject, $html, $text);

        $payload = array_filter([
            'to' => $to,
            'subject' => $subject,
            'html' => $html,
            'text' => $text,
            'from_name' => $fromName,
            'reply_to' => $replyTo,
            'timestamp' => $timestamp,
            'nonce' => $nonce,
            'signature' => $signature,
        ], static fn (mixed $value): bool => $value !== null);

        $response = Http::acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(max(5, $this->timeout))
            ->withOptions([
                'allow_redirects' => [
                    'max' => 5,
                    'strict' => false,
                    'referer' => false,
                    'protocols' => ['https'],
                ],
            ])
            ->post($endpoint, $payload);

        if ($response->failed()) {
            throw new RuntimeException('Pengiriman email melalui Google Apps Script gagal (HTTP '.$response->status().').');
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new RuntimeException(
                'Respons Google Apps Script bukan JSON valid. Pastikan Web App di-deploy dengan akses "Anyone" dan mengembalikan JSON.'
            );
        }

        if (($data['ok'] ?? false) !== true) {
            $code = is_string($data['code'] ?? null) ? $data['code'] : 'GATEWAY_ERROR';
            $detail = is_string($data['message'] ?? null) ? $data['message'] : 'Permintaan ditolak oleh email gateway.';

            throw new RuntimeException("Pengiriman email ditolak ({$code}): {$detail}");
        }
    }

    public static function sign(
        string $secret,
        int $timestamp,
        string $nonce,
        string $to,
        string $subject,
        string $html,
        string $text,
    ): string {
        $canonical = implode("\n", [
            'v1',
            (string) $timestamp,
            $nonce,
            strtolower(trim($to)),
            trim($subject),
            hash('sha256', $html),
            hash('sha256', $text),
        ]);

        return hash_hmac('sha256', $canonical, $secret);
    }

    public function __toString(): string
    {
        return 'google_apps_script+https';
    }
}
