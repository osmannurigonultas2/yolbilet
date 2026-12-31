<?php

declare(strict_types=1);

namespace App\Repository;

interface SeatLockRepositoryInterface
{
    public function findActive(int $tripId, int $seatNumber, int $fromStop, int $toStop, string $now): ?array;
    public function listActiveForTrip(int $tripId, string $now): array;
    public function create(array $lock): void;
    public function removeExpired(string $now): int;
    public function release(string $sessionId, int $tripId, int $seatNumber): void;
}
