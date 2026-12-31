<?php

declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;

final class SeatAvailabilityService
{
    public function status(int $seatNumber, array $tickets, array $locks, int $fromStop, int $toStop, DateTimeImmutable $now, string $sessionId): string
    {
        foreach ($tickets as $t) {
            if (($t['status'] ?? 'active') === 'active' && (int)$t['seat_number'] === $seatNumber && RouteSegment::overlaps($fromStop, $toStop, (int)$t['from_stop'], (int)$t['to_stop'])) {
                return 'occupied';
            }
        }
        foreach ($locks as $l) {
            if ((int)$l['seat_number'] === $seatNumber && new DateTimeImmutable($l['expires_at']) > $now && RouteSegment::overlaps($fromStop, $toStop, (int)$l['from_stop'], (int)$l['to_stop'])) {
                return ($l['session_id'] === $sessionId) ? 'selected' : 'locked';
            }
        }
        return 'available';
    }
}
