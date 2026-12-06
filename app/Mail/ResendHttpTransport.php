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
 * Transport HTTP Resend tanpa dependency eksternal tambahan.
 *
 * Railway memblokir port SMTP keluar (25/465/587/2525) pada paket Free, Trial,
 * dan Hobby. Transport ini mengirim email transaksional melalui Resend HTTPS API
 * (port 443) ketika `MAIL_MAILER=resend` dipakai, sementara `MAIL_MAILER=smtp`
 * tetap tersedia untuk server/paket yang mengizinkan SMTP keluar.
 */
class ResendHttpTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $endpoint = 'https://api.resend.com/emails',
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if (trim($this->apiKey) === '') {
            throw new RuntimeException('Resend API key belum dikonfigurasi (RESEND_API_KEY / MAIL_PASSWORD).');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $payload = array_filter([
            'from' => $this->formatFrom($email),
            'to' => $this->formatAddresses($email->getTo()),
            'cc' => $this->formatAddresses($email->getCc()),
            'bcc' => $this->formatAddresses($email->getBcc()),
            'reply_to' => $this->formatAddresses($email->getReplyTo()),
            'subject' => $email->getSubject() ?? '',
            'html' => $email->getHtmlBody(),
            'text' => $email->getTextBody(),
        ], static fn (mixed $value): bool => $value !== null && $value !== []);

        $response = Http::withToken($this->apiKey)
            ->acceptJson()
            ->timeout(15)
            ->post($this->endpoint, $payload);

        if ($response->failed()) {
            $detail = $response->json('message') ?? $response->json('error') ?? ('HTTP '.$response->status());
            throw new RuntimeException('Pengiriman email melalui Resend API gagal: '.(is_string($detail) ? $detail : 'HTTP '.$response->status()));
        }
    }

    public function __toString(): string
    {
        return 'resend+https';
    }

    private function formatFrom(Email $email): string
    {
        $from = $email->getFrom();
        if ($from === []) {
            throw new RuntimeException('Alamat pengirim (MAIL_FROM_ADDRESS) tidak ditemukan.');
        }

        return $this->formatAddress($from[0]);
    }

    /**
     * @param  array<int, Address>  $addresses
     * @return array<int, string>
     */
    private function formatAddresses(array $addresses): array
    {
        return array_map(fn (Address $address): string => $this->formatAddress($address), $addresses);
    }

    private function formatAddress(Address $address): string
    {
        $name = trim($address->getName());

        return $name !== '' ? sprintf('%s <%s>', $name, $address->getAddress()) : $address->getAddress();
    }
}
