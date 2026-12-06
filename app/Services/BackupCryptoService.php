<?php

namespace App\Services;

use RuntimeException;

/**
 * Enkripsi, dekripsi, dan verifikasi integritas berkas backup menggunakan
 * Authenticated Encryption AES-256-GCM berpotongan (chunked AEAD) via OpenSSL.
 *
 * Format biner `SAPABKP1`:
 * - 8 byte magic header: `SAPABKP1`
 * - 4 byte uint32 big-endian: ukuran chunk (default 4 MB)
 * - Rangkaian chunk: [4-byte cipherLen][12-byte IV][16-byte GCM tag][ciphertext]
 *   dengan AAD `SAPABKP1|<uint32 chunkIndex>` untuk mencegah penyusunan ulang/pemotongan.
 * - 4 byte sentinel EOF: `0x00000000`
 *
 * Kunci enkripsi HANYA dibaca dari environment (`SAPA_BACKUP_ENCRYPTION_KEY`)
 * dalam format `base64:<32 byte>` dan tidak pernah disimpan di database, kode
 * sumber, maupun di dalam arsip backup.
 */
class BackupCryptoService
{
    public const ALGORITHM = 'aes-256-gcm';

    private const MAGIC = 'SAPABKP1';

    private const CHUNK_BYTES = 4 * 1024 * 1024; // 4 MB agar hemat memori

    private const IV_BYTES = 12;

    private const TAG_BYTES = 16;

    public function isConfigured(): bool
    {
        $raw = trim((string) config('sapa.backup.encryption_key', ''));

        return $raw !== '';
    }

    public function checksum(string $path): string
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('Berkas tidak dapat dibaca untuk perhitungan checksum SHA-256.');
        }

        $hash = hash_file('sha256', $path);

        if ($hash === false) {
            throw new RuntimeException('Gagal menghitung checksum SHA-256 berkas backup.');
        }

        return $hash;
    }

    /**
     * Mengenkripsi berkas sumber menjadi berkas tujuan berformat SAPABKP1 (AES-256-GCM).
     *
     * @return array{algorithm: string, sha256: string, size_bytes: int}
     */
    public function encryptFile(string $sourcePath, string $destinationPath): array
    {
        $key = $this->resolveKey();

        if (! is_file($sourcePath) || ! is_readable($sourcePath)) {
            throw new RuntimeException('Berkas sumber backup tidak ditemukan atau tidak dapat dibaca.');
        }

        $in = @fopen($sourcePath, 'rb');
        if ($in === false) {
            throw new RuntimeException('Gagal membuka berkas sumber untuk enkripsi.');
        }

        $out = @fopen($destinationPath, 'wb');
        if ($out === false) {
            fclose($in);
            throw new RuntimeException('Gagal membuat berkas tujuan backup terenkripsi.');
        }

        try {
            $this->writeAll($out, self::MAGIC.pack('N', self::CHUNK_BYTES));

            $chunkIndex = 0;

            while (! feof($in)) {
                $plaintext = fread($in, self::CHUNK_BYTES);

                if ($plaintext === false) {
                    throw new RuntimeException('Gagal membaca potongan berkas saat enkripsi.');
                }

                if ($plaintext === '') {
                    break;
                }

                $iv = random_bytes(self::IV_BYTES);
                $tag = '';
                $aad = self::MAGIC.'|'.pack('N', $chunkIndex);

                $ciphertext = openssl_encrypt(
                    $plaintext,
                    self::ALGORITHM,
                    $key,
                    OPENSSL_RAW_DATA,
                    $iv,
                    $tag,
                    $aad,
                    self::TAG_BYTES,
                );

                if ($ciphertext === false || strlen($tag) !== self::TAG_BYTES) {
                    throw new RuntimeException('Operasi enkripsi AES-256-GCM gagal.');
                }

                $this->writeAll($out, pack('N', strlen($ciphertext)).$iv.$tag.$ciphertext);
                $chunkIndex++;
            }

            // Sentinel EOF menandai akhir arsip sah (mendeteksi pemotongan berkas).
            $this->writeAll($out, pack('N', 0));
        } catch (\Throwable $exception) {
            fclose($in);
            fclose($out);
            @unlink($destinationPath);
            throw $exception;
        }

        fclose($in);
        fclose($out);

        return [
            'algorithm' => self::ALGORITHM,
            'sha256' => $this->checksum($destinationPath),
            'size_bytes' => (int) filesize($destinationPath),
        ];
    }

    /**
     * Mendekripsi berkas terenkripsi SAPABKP1 ke berkas tujuan dengan verifikasi autentikasi tiap chunk.
     */
    public function decryptFile(string $encryptedPath, string $destinationPath): void
    {
        $out = @fopen($destinationPath, 'wb');

        if ($out === false) {
            throw new RuntimeException('Gagal membuat berkas sementara untuk dekripsi backup.');
        }

        try {
            $this->streamDecrypt($encryptedPath, function (string $plaintext) use ($out): void {
                $this->writeAll($out, $plaintext);
            });
        } catch (\Throwable $exception) {
            fclose($out);
            @unlink($destinationPath);
            throw $exception;
        }

        fclose($out);
    }

    /**
     * Memverifikasi checksum SHA-256 dan kemampuan dekripsi AEAD seluruh chunk
     * tanpa menulis berkas hasil dekripsi ke disk.
     *
     * @return array{valid: bool, sha256: string, algorithm: string, message: string}
     */
    public function verifyEncryptedFile(string $encryptedPath, ?string $expectedSha256 = null): array
    {
        $actualSha = $this->checksum($encryptedPath);

        if ($expectedSha256 !== null && $expectedSha256 !== '' && ! hash_equals(strtolower($expectedSha256), strtolower($actualSha))) {
            return [
                'valid' => false,
                'sha256' => $actualSha,
                'algorithm' => self::ALGORITHM,
                'message' => 'Checksum SHA-256 berkas terenkripsi tidak cocok dengan catatan integritas.',
            ];
        }

        try {
            $this->streamDecrypt($encryptedPath, static function (string $plaintext): void {
                // Verifikasi dekripsi penuh pada memori tanpa menulis ke disk.
            });
        } catch (\Throwable $exception) {
            return [
                'valid' => false,
                'sha256' => $actualSha,
                'algorithm' => self::ALGORITHM,
                'message' => $exception->getMessage(),
            ];
        }

        return [
            'valid' => true,
            'sha256' => $actualSha,
            'algorithm' => self::ALGORITHM,
            'message' => 'Checksum SHA-256 dan autentikasi dekripsi AES-256-GCM valid.',
        ];
    }

    /**
     * @param  callable(string): void  $onChunk
     */
    private function streamDecrypt(string $encryptedPath, callable $onChunk): void
    {
        $key = $this->resolveKey();

        if (! is_file($encryptedPath) || ! is_readable($encryptedPath)) {
            throw new RuntimeException('Berkas backup terenkripsi tidak ditemukan atau tidak dapat dibaca.');
        }

        $in = @fopen($encryptedPath, 'rb');
        if ($in === false) {
            throw new RuntimeException('Gagal membuka berkas backup terenkripsi.');
        }

        try {
            $header = $this->readExact($in, 12);
            if ($header === null || substr($header, 0, 8) !== self::MAGIC) {
                throw new RuntimeException('Format header berkas backup terenkripsi tidak valid.');
            }

            $chunkIndex = 0;
            $eofReached = false;

            while (true) {
                $lenRaw = $this->readExact($in, 4);
                if ($lenRaw === null) {
                    throw new RuntimeException('Berkas backup terenkripsi terpotong sebelum penanda akhir.');
                }

                $unpacked = unpack('Nlen', $lenRaw);
                $cipherLen = (int) ($unpacked['len'] ?? 0);

                if ($cipherLen === 0) {
                    $eofReached = true;
                    break;
                }

                if ($cipherLen > self::CHUNK_BYTES + 1024) {
                    throw new RuntimeException('Ukuran potongan berkas backup terenkripsi tidak valid.');
                }

                $iv = $this->readExact($in, self::IV_BYTES);
                $tag = $this->readExact($in, self::TAG_BYTES);
                $ciphertext = $this->readExact($in, $cipherLen);

                if ($iv === null || $tag === null || $ciphertext === null) {
                    throw new RuntimeException('Data terenkripsi tidak lengkap atau rusak.');
                }

                $aad = self::MAGIC.'|'.pack('N', $chunkIndex);
                $plaintext = openssl_decrypt(
                    $ciphertext,
                    self::ALGORITHM,
                    $key,
                    OPENSSL_RAW_DATA,
                    $iv,
                    $tag,
                    $aad,
                );

                if ($plaintext === false) {
                    throw new RuntimeException('Dekripsi gagal: kunci enkripsi tidak cocok atau berkas telah dimodifikasi/rusak.');
                }

                $onChunk($plaintext);
                $chunkIndex++;
            }

            if (! $eofReached || fread($in, 1) !== '') {
                throw new RuntimeException('Berkas backup terenkripsi memiliki data tambahan tak sah di akhir berkas.');
            }
        } finally {
            fclose($in);
        }
    }

    /**
     * Mengambil kunci biner 32 byte dari SAPA_BACKUP_ENCRYPTION_KEY (`base64:...`).
     */
    private function resolveKey(): string
    {
        $raw = trim((string) config('sapa.backup.encryption_key', ''));

        if ($raw === '') {
            throw new RuntimeException('SAPA_BACKUP_ENCRYPTION_KEY belum dikonfigurasi pada environment server.');
        }

        if (str_starts_with($raw, 'base64:')) {
            $decoded = base64_decode(substr($raw, 7), true);
            if ($decoded === false || strlen($decoded) !== 32) {
                throw new RuntimeException('Format SAPA_BACKUP_ENCRYPTION_KEY tidak valid: harus base64 dari tepat 32 byte.');
            }

            return $decoded;
        }

        if (strlen($raw) !== 32) {
            throw new RuntimeException('SAPA_BACKUP_ENCRYPTION_KEY harus berformat base64:<32 byte> (buat dengan php artisan key:generate --show).');
        }

        return $raw;
    }

    /**
     * @param  resource  $stream
     */
    private function readExact($stream, int $length): ?string
    {
        $buffer = '';

        while (strlen($buffer) < $length) {
            $chunk = fread($stream, $length - strlen($buffer));
            if ($chunk === false || $chunk === '') {
                return null;
            }
            $buffer .= $chunk;
        }

        return $buffer;
    }

    /**
     * @param  resource  $stream
     */
    private function writeAll($stream, string $data): void
    {
        $written = 0;
        $total = strlen($data);

        while ($written < $total) {
            $bytes = fwrite($stream, substr($data, $written));
            if ($bytes === false || $bytes === 0) {
                throw new RuntimeException('Gagal menulis data ke berkas backup.');
            }
            $written += $bytes;
        }
    }
}
