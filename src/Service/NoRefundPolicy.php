<?php

declare(strict_types=1);

namespace App\Service;

final class NoRefundPolicy implements RefundStrategyInterface
{
    public function calculate(int $fareKurus): int
    {
        return 0;
    }
}
