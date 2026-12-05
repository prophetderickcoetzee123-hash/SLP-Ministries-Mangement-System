<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method:string, regex:string, handler:callable}> */
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    private function add(string $method, string $path, callable $handler): void
    {
        $normalized = $this->normalize($path);
        // {param} placeholders → named regex groups.
        $regex = preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $normalized);
        $this->routes[] = [
            'method'  => $method,
            'regex'   => '#^' . $regex . '$#',
            'handler' => $handler,
        ];
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri    = $this->requestPath();

        // Guest-accessible auth pages.
        $guestPages = ['/login', '/forgot-password', '/reset-password', '/mfa', '/welcome', '/enroll'];

        if (!Auth::check() && !in_array($uri, $guestPages, true)) {
            // Remember the intended destination so login can return the user there.
            $_SESSION['redirect_after_login'] = $uri .
                (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
            header('Location: ' . url('/login'));
            exit;
        }
        if (Auth::check() && $uri === '/login') {
            header('Location: ' . url('/dashboard'));
            exit;
        }

        // Forced password change (new students) - only the change-password page is reachable.
        if (Auth::check() && !empty($_SESSION['user']['must_change_password'])
            && !in_array($uri, ['/my-portal/password', '/logout'], true)) {
            header('Location: ' . url('/my-portal/password'));
            exit;
        }

        // CSRF enforcement on every state-changing request.
        if ($method === 'POST' && !csrf_verify()) {
            http_response_code(419);
            echo 'Invalid or missing CSRF token. Please go back and try again.';
            return;
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;
            if (!preg_match($route['regex'], $uri, $m)) continue;

            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            $params = array_map(static fn ($v) => ctype_digit($v) ? (int) $v : $v, $params);
            $handler = $route['handler'];
            $handler(...array_values($params));
            return;
        }

        http_response_code(404);
        (new View())->render('errors/404', ['title' => 'Page not found'], 'app');
    }

    private function requestPath(): string
    {
        $uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
        $uri = '/' . ltrim($uri, '/');

        if (BASE_URL !== '/' && str_starts_with($uri, BASE_URL)) {
            $uri = substr($uri, strlen(rtrim(BASE_URL, '/')));
        }

        return $this->normalize($uri === '' ? '/' : $uri);
    }

    private function normalize(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path === '/' ? '/' : rtrim($path, '/');
    }
}
