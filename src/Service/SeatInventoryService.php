<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\ClockInterface;
use App\Repository\SeatLockRepositoryInterface;
use App\Repository\TicketRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;

final class SeatInventoryService
{
    public function __construct(
        private TicketRepositoryInterface $tickets,
        private SeatLockRepositoryInterface $locks,
        private SeatAvailabilityService $availability,
        private SeatLockService $lockService,
        private ClockInterface $clock
    ) {
    }

    /**
     * @param array<int, array<string, mixed>> $stops
     */
    public function map(int $tripId, int $seatCount, int $fromStop, int $toStop, string $sessionId, array $stops = []): array
    {
        $now = $this->clock->now();
        $tz = new DateTimeZone('Europe/Istanbul');
        $ticketRows = $this->tickets->findByTrip($tripId);
        $lockRows = $this->locks->listActiveForTrip($tripId, $now->format('Y-m-d H:i:s'));

        $stopNames = [];
        foreach ($stops as $idx => $stop) {
            $order = (int)($stop['order'] ?? $idx);
            $stopNames[$order] = (string)($stop['city'] ?? ('Durak ' . ($order + 1)));
        }

        $seats = [];
        $earliestMyExpiry = null;

        for ($n = 1; $n <= $seatCount; $n++) {
            $gender = null;
            $occupiedSegments = [];
            foreach ($ticketRows as $ticket) {
                if ((int)$ticket['seat_number'] !== $n || ($ticket['status'] ?? 'active') !== 'active') {
                    continue;
                }
                $tFrom = (int)$ticket['from_stop'];
                $tTo = (int)$ticket['to_stop'];
                $fromLabel = $stopNames[$tFrom] ?? ('Durak ' . ($tFrom + 1));
                $toLabel = $stopNames[$tTo] ?? ('Durak ' . ($tTo + 1));
                $occupiedSegments[] = $fromLabel . ' → ' . $toLabel;

                if ($gender === null && RouteSegment::overlaps($fromStop, $toStop, $tFrom, $tTo)) {
                    $gender = in_array($ticket['gender'] ?? '', ['male', 'female'], true) ? $ticket['gender'] : null;
                }
            }

            $status = $this->availability->status($n, $ticketRows, $lockRows, $fromStop, $toStop, $now, $sessionId);
            $expiresAt = null;
            if ($status === 'selected') {
                foreach ($lockRows as $lock) {
                    if (
                        (int)$lock['seat_number'] === $n
                        && $lock['session_id'] === $sessionId
                        && RouteSegment::overlaps($fromStop, $toStop, (int)$lock['from_stop'], (int)$lock['to_stop'])
                    ) {
                        $expDt = new DateTimeImmutable((string)$lock['expires_at'], $tz);
                        $expiresAt = $expDt->format(DATE_ATOM);
                        if ($earliestMyExpiry === null || $expDt < $earliestMyExpiry) {
                            $earliestMyExpiry = $expDt;
                        }
                        break;
                    }
                }
            }

            $seats[] = [
                'number' => $n,
                'status' => $status,
                'gender' => $gender,
                'expires_at' => $expiresAt,
                'occupied_segments' => $occupiedSegments,
            ];
        }

        return [
            'seats' => $seats,
            'server_time' => $now->format(DATE_ATOM),
            'my_earliest_expires_at' => $earliestMyExpiry?->format(DATE_ATOM),
        ];
    }

    public function lock(int $tripId, int $seat, int $seatCount, int $fromStop, int $toStop, string $sessionId): array
    {
        return $this->lockService->lock($tripId, $seat, $sessionId, $fromStop, $toStop, $this->tickets->findByTrip($tripId), $seatCount);
    }

    public function release(int $tripId, int $seat, string $sessionId): void
    {
        $this->lockService->release($tripId, $seat, $sessionId);
    }

    public function isOwnedLock(int $tripId, int $seat, int $fromStop, int $toStop, string $sessionId): bool
    {
        $now = $this->clock->now();
        $status = $this->availability->status(
            $seat,
            $this->tickets->findByTrip($tripId),
            $this->locks->listActiveForTrip($tripId, $now->format('Y-m-d H:i:s')),
            $fromStop,
            $toStop,
            $now,
            $sessionId
        );

        return $status === 'selected';
    }

    /**
     * @param list<int> $seats
     */
    public function earliestOwnedLockExpiry(int $tripId, array $seats, int $fromStop, int $toStop, string $sessionId): ?string
    {
        $now = $this->clock->now();
        $tz = new DateTimeZone('Europe/Istanbul');
        $locks = $this->locks->listActiveForTrip($tripId, $now->format('Y-m-d H:i:s'));
        $earliest = null;

        foreach ($seats as $seat) {
            $found = null;
            foreach ($locks as $lock) {
                if (
                    (int)$lock['seat_number'] === $seat
                    && $lock['session_id'] === $sessionId
                    && RouteSegment::overlaps($fromStop, $toStop, (int)$lock['from_stop'], (int)$lock['to_stop'])
                ) {
                    $exp = new DateTimeImmutable((string)$lock['expires_at'], $tz);
                    if ($exp > $now) {
                        $found = $exp;
                        break;
                    }
                }
            }
            if ($found === null) {
                return null;
            }
            if ($earliest === null || $found < $earliest) {
                $earliest = $found;
            }
        }

        return $earliest?->format(DATE_ATOM);
    }

    public function tickets(int $tripId): array
    {
        return $this->tickets->findByTrip($tripId);
    }
}
