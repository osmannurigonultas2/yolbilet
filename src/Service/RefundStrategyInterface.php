<?php

declare(strict_types=1);

namespace App\Service;

interface RefundStrategyInterface
{
    public function calculate(int $fareKurus): int;
}
