<?php

declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;

final class RefundPolicy implements RefundPolicyInterface
{
    public function __construct(private RefundStrategyInterface $full = new FullRefundPolicy(), private RefundStrategyInterface $half = new HalfRefundPolicy(), private RefundStrategyInterface $none = new NoRefundPolicy())
    {
    }

    public function refundKurus(int $fareKurus, DateTimeImmutable $departure, DateTimeImmutable $now): int
    {
        $seconds = $departure->getTimestamp() - $now->getTimestamp();
        return $seconds > 86400 ? $this->full->calculate($fareKurus) : ($seconds >= 21600 ? $this->half->calculate($fareKurus) : $this->none->calculate($fareKurus));
    }
}
