<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Central audit trail - every sensitive action is recorded here.
 * Blueprint requirement: "All important actions must be recorded in an audit trail."
 */
final class Audit
{
    public static function log(string $action, ?string $module = null, ?string $description = null, ?int $userId = null): void
    {
        try {
            Database::run(
                'INSERT INTO audit_log (user_id, action, module, description, ip_address) VALUES (?, ?, ?, ?, ?)',
                [
                    $userId ?? ($_SESSION['user']['id'] ?? null),
                    $action,
                    $module,
                    $description,
                    $_SERVER['REMOTE_ADDR'] ?? null,
                ]
            );
        } catch (\Throwable) {
            // Audit must never break the request path.
        }
    }
}
