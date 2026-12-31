<?php

declare(strict_types=1);

namespace App\Service;

use DomainException;

final class SeatLimitService
{
    public function assertCount(int $count): void
    {
        if ($count < 1 || $count > 5) {
            throw new DomainException('Bir işlemde en fazla 5 koltuk seçebilirsiniz.');
        }
    }
}
