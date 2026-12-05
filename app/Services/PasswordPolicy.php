<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Password policy - enforced whenever a password is set or changed.
 * Rules: min 10 chars, upper + lower + digit, not a common password.
 */
final class PasswordPolicy
{
    private const MIN_LENGTH = 10;
    private const COMMON = [
        'password', 'password123', '12345678', 'qwerty123', 'letmein123',
        'welcome123', 'admin1234', 'springs123',
    ];

    /** @return string[] list of violations (empty = valid) */
    public static function validate(string $password): array
    {
        $errors = [];
        if (strlen($password) < self::MIN_LENGTH) {
            $errors[] = 'Password must be at least ' . self::MIN_LENGTH . ' characters.';
        }
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password must contain a lowercase letter.';
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password must contain an uppercase letter.';
        }
        if (!preg_match('/\d/', $password)) {
            $errors[] = 'Password must contain a number.';
        }
        if (in_array(strtolower($password), self::COMMON, true)) {
            $errors[] = 'Password is too common.';
        }
        return $errors;
    }

    public static function isValid(string $password): bool
    {
        return self::validate($password) === [];
    }

    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}
