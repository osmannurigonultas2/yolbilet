<?php

declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;

final class TripBatchService
{
    public function nextSevenDates(DateTimeImmutable $firstDeparture): array
    {
        return array_map(static fn (int $day): DateTimeImmutable => $firstDeparture->modify('+' . $day . ' days'), range(0, 6));
    }
}
