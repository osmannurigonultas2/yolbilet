<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\ClockInterface;
use App\Repository\SeatLockRepositoryInterface;
use DomainException;

final class SeatLockService
{
    public function __construct(private SeatLockRepositoryInterface $locks, private ClockInterface $clock)
    {
    }
    public function lock(int $tripId, int $seatNumber, string $sessionId, int $fromStop, int $toStop, array $tickets, int $seatCount): array
    {
        if ($seatNumber < 1 || $seatNumber > $seatCount) {
            throw new DomainException('Geçersiz koltuk numarası.');
        }
        $now = $this->clock->now();
        $this->locks->removeExpired($now->format('Y-m-d H:i:s'));
        foreach ($tickets as $ticket) {
            if (($ticket['status'] ?? 'active') === 'active' && (int)$ticket['seat_number'] === $seatNumber && RouteSegment::overlaps($fromStop, $toStop, (int)$ticket['from_stop'], (int)$ticket['to_stop'])) {
                throw new DomainException('Bu koltuk seçilen etapta dolu.');
            }
        }
        $existing = $this->locks->findActive($tripId, $seatNumber, $fromStop, $toStop, $now->format('Y-m-d H:i:s'));
        if ($existing && $existing['session_id'] !== $sessionId) {
            throw new DomainException('Bu koltuk başka bir yolcu tarafından 10 dakika için kilitlendi.');
        }
        if ($existing) {
            $this->locks->release($sessionId, $tripId, $seatNumber);
        }
        $expires = $now->modify('+600 seconds');
        $this->locks->create(['trip_id' => $tripId,'seat_number' => $seatNumber,'session_id' => $sessionId,'from_stop' => $fromStop,'to_stop' => $toStop,'created_at' => $now->format('Y-m-d H:i:s'),'expires_at' => $expires->format('Y-m-d H:i:s')]);
        return ['expires_at' => $expires->format(DATE_ATOM),'remaining_seconds' => 600];
    }
    public function release(int $tripId, int $seatNumber, string $sessionId): void
    {
        $this->locks->release($sessionId, $tripId, $seatNumber);
    }
}
