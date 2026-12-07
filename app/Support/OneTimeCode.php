<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\AuthCode;
use Illuminate\Support\Facades\Cache;

class OneTimeCode
{
    public const TTL = 600;

    public const RESEND_AFTER = 60;

    public const MAX_ATTEMPTS = 5;

    private static function key(User $user, string $purpose): string
    {
        return "otp:{$purpose}:{$user->getKey()}";
    }

    private static function digest(string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }

    public static function issue(User $user, string $purpose): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put(self::key($user, $purpose), [
            'digest' => self::digest($code),
            'attempts' => 0,
            'sent_at' => now()->getTimestamp(),
        ], self::TTL);

        $user->notify(new AuthCode($code, $purpose));
    }

    public static function issueIfDue(User $user, string $purpose): bool
    {
        if (self::secondsUntilResend($user, $purpose) > 0) {
            return false;
        }

        self::issue($user, $purpose);

        return true;
    }

    public static function secondsUntilResend(User $user, string $purpose): int
    {
        $entry = Cache::get(self::key($user, $purpose));

        return $entry ? max(0, self::RESEND_AFTER - (now()->getTimestamp() - $entry['sent_at'])) : 0;
    }

    public static function check(User $user, string $purpose, string $code): string
    {
        $key = self::key($user, $purpose);
        $entry = Cache::get($key);

        if (! $entry) {
            return 'expired';
        }

        if (hash_equals($entry['digest'], self::digest($code))) {
            Cache::forget($key);

            return 'ok';
        }

        $entry['attempts']++;

        if ($entry['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($key);

            return 'locked';
        }

        Cache::put($key, $entry, max(1, self::TTL - (now()->getTimestamp() - $entry['sent_at'])));

        return 'wrong';
    }

    public static function message(string $result): string
    {
        return match ($result) {
            'expired' => 'Kodenya sudah kedaluwarsa. Minta kode baru, ya.',
            'locked' => 'Terlalu sering salah. Minta kode baru dulu.',
            default => 'Kodenya belum cocok. Cek lagi emailmu.',
        };
    }

    public static function mask(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $visible = mb_substr($name, 0, min(2, max(1, mb_strlen($name) - 1)));

        return $visible.str_repeat('•', max(2, mb_strlen($name) - mb_strlen($visible))).'@'.$domain;
    }
}
