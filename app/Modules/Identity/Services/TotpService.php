<?php

declare(strict_types=1);

namespace App\Modules\Identity\Services;

use Illuminate\Support\Str;

/**
 * Pure PHP RFC 6238 TOTP generator/verifier using Base32 secrets and HMAC-SHA1.
 * Avoids unnecessary third-party crypto dependencies for Phase 1.
 */
final class TotpService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const PERIOD_SECONDS = 30;

    private const DIGITS = 6;

    public function generateSecret(int $length = 32): string
    {
        $alphabet = self::BASE32_ALPHABET;
        $secret = '';

        for ($i = 0; $i < $length; $i++) {
            $secret .= $alphabet[random_int(0, 31)];
        }

        return $secret;
    }

    public function provisioningUri(string $secret, string $accountEmail, string $issuer = 'ApnaExim'): string
    {
        $label = rawurlencode("{$issuer}:{$accountEmail}");
        $encodedIssuer = rawurlencode($issuer);

        return "otpauth://totp/{$label}?secret={$secret}&issuer={$encodedIssuer}&algorithm=SHA1&digits=".self::DIGITS.'&period='.self::PERIOD_SECONDS;
    }

    public function codeAt(string $base32Secret, int $timestamp): string
    {
        $key = $this->base32Decode($base32Secret);
        $counter = intdiv($timestamp, self::PERIOD_SECONDS);
        $binaryCounter = pack('N*', 0).pack('N*', $counter);

        $hash = hash_hmac('sha1', $binaryCounter, $key, true);
        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        );

        return str_pad((string) ($truncated % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    public function verify(string $base32Secret, string $code, int $window = 1, ?int $now = null): bool
    {
        $normalized = preg_replace('/\s+/', '', $code) ?? '';
        if (preg_match('/^\d{6}$/', $normalized) !== 1) {
            return false;
        }

        $timestamp = $now ?? time();

        for ($i = -$window; $i <= $window; $i++) {
            $expected = $this->codeAt($base32Secret, $timestamp + ($i * self::PERIOD_SECONDS));
            if (hash_equals($expected, $normalized)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(Str::random(5).'-'.Str::random(5));
        }

        return $codes;
    }

    private function base32Decode(string $input): string
    {
        $cleaned = strtoupper(rtrim($input, '='));
        $buffer = 0;
        $bitsLeft = 0;
        $output = '';

        for ($i = 0, $len = strlen($cleaned); $i < $len; $i++) {
            $val = strpos(self::BASE32_ALPHABET, $cleaned[$i]);
            if ($val === false) {
                continue;
            }

            $buffer = ($buffer << 5) | $val;
            $bitsLeft += 5;

            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }
}
