<?php

declare(strict_types=1);

namespace App\Services;

/**
 * RFC 6238 TOTP (Google Authenticator compatible) - pure PHP, no deps.
 * 6 digits, 30-second step, ±1 step tolerance on verify.
 */
final class Totp
{
    private const PERIOD = 30;
    private const DIGITS = 6;

    /** Generate a new random base32 secret. */
    public static function generateSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    /** otpauth:// URI for QR code generation in authenticator apps. */
    public static function provisioningUri(string $secret, string $account): string
    {
        return 'otpauth://totp/' . rawurlencode('SLPM:' . $account)
            . '?secret=' . $secret . '&issuer=' . rawurlencode('Springs of Life')
            . '&digits=' . self::DIGITS . '&period=' . self::PERIOD;
    }

    public static function code(string $secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();
        $counter = intdiv($timestamp, self::PERIOD);
        $key = self::base32Decode($secret);
        $msg = pack('N*', 0) . pack('N*', $counter);
        $hash = hash_hmac('sha1', $msg, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $value = (
            ((ord($hash[$offset]) & 0x7F) << 24)
            | (ord($hash[$offset + 1]) << 16)
            | (ord($hash[$offset + 2]) << 8)
            | ord($hash[$offset + 3])
        );
        return str_pad((string) ($value % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    /** Verify a user-supplied code, allowing one step of clock drift. */
    public static function verify(string $secret, string $code, ?int $timestamp = null): bool
    {
        $code = preg_replace('/\s+/', '', $code);
        if (!preg_match('/^\d{6}$/', $code)) {
            return false;
        }
        $timestamp ??= time();
        foreach ([-1, 0, 1] as $step) {
            if (hash_equals(self::code($secret, $timestamp + $step * self::PERIOD), $code)) {
                return true;
            }
        }
        return false;
    }

    private static function base32Encode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split($data) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= $alphabet[bindec(str_pad($chunk, 5, '0'))];
        }
        return $out;
    }

    private static function base32Decode(string $secret): string
    {
        $alphabet = array_flip(str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'));
        $bits = '';
        foreach (str_split(strtoupper($secret)) as $c) {
            if (!isset($alphabet[$c])) continue;
            $bits .= str_pad(decbin($alphabet[$c]), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) $out .= chr(bindec($byte));
        }
        return $out;
    }
}
