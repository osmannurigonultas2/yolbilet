<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\HttpException;

final class AccessControlService
{
    public function requireRole(?array $user, string $role): void
    {
        if (($user['role'] ?? null) !== $role) {
            throw new HttpException(403, 'Bu sayfaya erişim yetkiniz yok.');
        }
    }
}
