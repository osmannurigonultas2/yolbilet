<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];

    public function add(string $method, string $path, callable $handler, ?string $role = null): void
    {
        $pattern = preg_replace_callback('/\{([a-zA-Z][a-zA-Z0-9_]*)\}/', static fn (array $m): string => '(?P<' . $m[1] . '>[^/]+)', $path);
        $this->routes[] = [strtoupper($method), '#^' . $pattern . '$#', $handler, $role];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = rawurldecode(parse_url($uri, PHP_URL_PATH) ?: '/');
        $basePath = app_base_path();
        if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
            $path = substr($path, strlen($basePath)) ?: '/';
        }
        foreach ($this->routes as [$verb, $pattern, $handler, $role]) {
            if ($verb !== strtoupper($method) || !preg_match($pattern, $path, $matches)) {
                continue;
            }
            if ($role !== null && (Session::user()['role'] ?? null) !== $role) {
                throw new HttpException(403, 'Bu sayfaya erişim yetkiniz yok.');
            }
            if (strtoupper($method) === 'POST' && !Csrf::verify($_POST['_csrf'] ?? null)) {
                throw new HttpException(403, 'Oturum güvenlik anahtarı geçersiz. Sayfayı yenileyip tekrar deneyin.');
            }
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            $handler($params);

            return;
        }
        throw new HttpException(404, 'Sayfa bulunamadı.');
    }
}
