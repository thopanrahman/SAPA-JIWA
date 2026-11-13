<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Rate limit login: batas percobaan per menit + penguncian progresif.
 *
 * Kunci gabungan email+IP mencegah satu akun dikunci dari IP lain sekaligus
 * mencegah satu IP menebak banyak akun.
 */
class LoginThrottle
{
    private const CACHE_PREFIX = 'login-throttle:';

    public function __construct(private readonly string $key) {}

    public static function for(string $email, string $ip): self
    {
        return new self(sha1(strtolower(trim($email)).'|'.$ip));
    }

    /**
     * Sisa detik penguncian, 0 bila tidak terkunci.
     */
    public function lockedFor(): int
    {
        $state = $this->state();

        if ($state['locked_until'] === null) {
            return 0;
        }

        return max(0, $state['locked_until'] - now()->getTimestamp());
    }

    public function isLocked(): bool
    {
        return $this->lockedFor() > 0;
    }

    /**
     * Catat satu kegagalan; kunci progresif bila mencapai ambang tahap.
     */
    public function recordFailure(): void
    {
        $state = $this->state();
        $state['failures']++;

        $perStage = max(1, (int) config('sapa.login_throttle.failures_per_stage', 5));
        $lockMinutes = config('sapa.login_throttle.lock_minutes', [15, 30, 60]);

        if ($state['failures'] % $perStage === 0) {
            $stageIndex = min($state['stage'], count($lockMinutes) - 1);
            $minutes = (int) $lockMinutes[$stageIndex];

            $state['locked_until'] = now()->addMinutes($minutes)->getTimestamp();
            $state['stage'] = min($state['stage'] + 1, count($lockMinutes) - 1);
        }

        Cache::put($this->cacheKey(), $state, now()->addDay());
    }

    public function clear(): void
    {
        Cache::forget($this->cacheKey());
        RateLimiter::clear($this->rateLimiterKey());
    }

    /**
     * Pembatas percobaan cepat (mis. 5 per menit) sebelum penguncian progresif.
     */
    public function tooManyAttempts(): bool
    {
        $max = (int) config('sapa.login_throttle.max_attempts_per_minute', 5);

        return RateLimiter::tooManyAttempts($this->rateLimiterKey(), $max);
    }

    public function hit(): void
    {
        RateLimiter::hit($this->rateLimiterKey(), 60);
    }

    public function clearRateLimiter(): void
    {
        RateLimiter::clear($this->rateLimiterKey());
    }

    /**
     * @return array{failures: int, locked_until: int|null, stage: int}
     */
    private function state(): array
    {
        $state = Cache::get($this->cacheKey(), [
            'failures' => 0,
            'locked_until' => null,
            'stage' => 0,
        ]);

        // Penguncian yang sudah lewat tidak lagi dihitung aktif.
        if ($state['locked_until'] !== null && $state['locked_until'] <= now()->getTimestamp()) {
            $state['locked_until'] = null;
        }

        return $state;
    }

    private function cacheKey(): string
    {
        return self::CACHE_PREFIX.$this->key;
    }

    private function rateLimiterKey(): string
    {
        return 'login-request:'.$this->key;
    }
}
