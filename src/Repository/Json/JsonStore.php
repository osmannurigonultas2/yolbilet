<?php

declare(strict_types=1);

namespace App\Repository\Json;

final class JsonStore
{
    public function __construct(private string $path, ?string $seedPath = null)
    {
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        if (!is_file($path)) {
            $seed = $seedPath && is_file($seedPath) ? json_decode((string) file_get_contents($seedPath), true) : [];
            file_put_contents($path, json_encode($seed ?: ['users' => [], 'orders' => [], 'tickets' => [], 'seat_locks' => []], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        }
    }

    public function read(): array
    {
        $handle = fopen($this->path, 'r');
        if ($handle === false) {
            return [];
        }
        flock($handle, LOCK_SH);
        $raw = stream_get_contents($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
        $data = json_decode($raw ?: '{}', true);
        return is_array($data) ? $data : [];
    }

    public function update(callable $callback): mixed
    {
        $handle = fopen($this->path, 'c+');
        if ($handle === false) {
            throw new \RuntimeException('JSON deposu açılamadı.');
        }
        flock($handle, LOCK_EX);
        $raw = stream_get_contents($handle);
        $data = json_decode($raw ?: '{}', true) ?: [];
        $result = $callback($data);
        rewind($handle);
        ftruncate($handle, 0);
        fwrite($handle, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
        return $result;
    }
}
