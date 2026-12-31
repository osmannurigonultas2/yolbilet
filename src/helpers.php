<?php

declare(strict_types=1);
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function money(int $kurus): string
{
    return number_format($kurus / 100, 2, ',', '.') . ' ₺';
}
function app_base_path(): string
{
    $script = rawurldecode(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $directory = rtrim(str_replace('\\', '/', dirname($script)), '/');
    return $directory === '.' ? '' : $directory;
}
function app_url(string $path = '/'): string
{
    $base = app_base_path();
    return $base . '/' . ltrim($path, '/');
}

function app_return_seat_url(): ?string
{
    $candidate = (string)($_POST['_return_seat_url'] ?? '');
    $base = app_base_path();
    $path = parse_url($candidate, PHP_URL_PATH);
    if (!is_string($path) || !preg_match('#^' . preg_quote($base, '#') . '/trips/[0-9]+/seats$#', rawurldecode($path))) {
        return null;
    }
    $query = parse_url($candidate, PHP_URL_QUERY);
    return rawurldecode($path) . ($query ? '?' . $query : '');
}
