<?php

declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;

interface RefundPolicyInterface
{
    public function refundKurus(int $fareKurus, DateTimeImmutable $departure, DateTimeImmutable $now): int;
}
