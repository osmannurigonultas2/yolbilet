<?php

declare(strict_types=1);

namespace App\Service;

final class IdentityMasker
{
    public function mask(string $identityNumber): string
    {
        return strlen($identityNumber) === 11 ? substr($identityNumber, 0, 2).'*******'.substr($identityNumber, -2) : '***********';
    }
}
