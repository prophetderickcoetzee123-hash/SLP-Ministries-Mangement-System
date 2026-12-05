<?php

declare(strict_types=1);

use App\Core\Auth;

if (!function_exists('url')) {
    /** Build an app-relative URL. url('/dashboard') */
    function url(string $path = ''): string
    {
        return BASE_URL . ltrim($path, '/');
    }
}

if (!function_exists('e')) {
    /** HTML-escape output. */
    function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('icon')) {
    /**
     * Render a consistent duotone SVG icon.
     * Icons are defined in app/Views/partials/icons.php.
     */
    function icon(string $name, string $class = 'icon'): string
    {
        static $icons = null;
        if ($icons === null) {
            $icons = require BASE_PATH . '/app/Views/partials/icons.php';
        }
        $svg = $icons[$name] ?? $icons['dot'] ?? '';
        return str_replace('class="icon"', 'class="' . e($class) . '"', $svg);
    }
}

if (!function_exists('flash')) {
    /** Flash a message to the next request. */
    function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    /** Render and clear all flashed messages. */
    function flash_html(): string
    {
        $out = '';
        foreach ($_SESSION['_flash'] ?? [] as $f) {
            $out .= '<div class="alert alert-' . e($f['type']) . '">' . e($f['message']) . '</div>';
        }
        unset($_SESSION['_flash']);
        return $out;
    }
}

if (!function_exists('auth_user')) {
    function auth_user(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('env_is_local')) {
    function env_is_local(): bool
    {
        static $local = null;
        if ($local === null) {
            $cfg = require BASE_PATH . '/config/config.php';
            $local = ($cfg['app']['env'] ?? 'production') === 'local';
        }
        return $local;
    }
}

if (!function_exists('csrf_token')) {
    /** Per-session CSRF token (generated lazily). */
    function csrf_token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    /** Hidden input field for forms. */
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
    }

    /** Constant-time CSRF verification for POST requests. */
    function csrf_verify(): bool
    {
        $sent = $_POST['_csrf'] ?? '';
        return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
    }
}
