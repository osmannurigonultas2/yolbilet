<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

final class SeatLock
{
    public function __construct(public int $tripId, public int $seatNumber, public string $sessionId, public int $fromStop, public int $toStop, public DateTimeImmutable $expiresAt)
    {
    }
}
