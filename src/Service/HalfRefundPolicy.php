<?php

declare(strict_types=1);

namespace App\Service;

final class HalfRefundPolicy implements RefundStrategyInterface
{
    public function calculate(int $fareKurus): int
    {
        return intdiv($fareKurus, 2);
    }
}
