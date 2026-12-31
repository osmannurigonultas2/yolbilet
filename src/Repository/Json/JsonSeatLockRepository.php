<?php

declare(strict_types=1);

namespace App\Repository\Json;

use App\Repository\SeatLockRepositoryInterface;

final class JsonSeatLockRepository implements SeatLockRepositoryInterface
{
    public function __construct(private JsonStore $store)
    {
    }
    public function findActive(int $tripId, int $seatNumber, int $fromStop, int $toStop, string $now): ?array
    {
        foreach ($this->listActiveForTrip($tripId, $now) as $lock) {
            if ((int)$lock['seat_number'] === $seatNumber && $fromStop < (int)$lock['to_stop'] && (int)$lock['from_stop'] < $toStop) {
                return $lock;
            }
        }
        return null;
    }
    public function listActiveForTrip(int $tripId, string $now): array
    {
        return array_values(array_filter($this->store->read()['seat_locks'] ?? [], static fn (array $l): bool => (int)$l['trip_id'] === $tripId && $l['expires_at'] > $now));
    }
    public function create(array $lock): void
    {
        $this->store->update(static function (array &$data) use ($lock): void {
            foreach ($data['seat_locks'] ?? [] as $l) {
                if ((int)$l['trip_id'] === (int)$lock['trip_id'] && (int)$l['seat_number'] === (int)$lock['seat_number'] && $l['expires_at'] > $lock['created_at'] && $lock['from_stop'] < (int)$l['to_stop'] && (int)$l['from_stop'] < $lock['to_stop']) {
                    throw new \DomainException('Bu koltuk kilitli.');
                }
            } $data['seat_locks'][] = $lock;
        });
    }
    public function removeExpired(string $now): int
    {
        return $this->store->update(static function (array &$data) use ($now): int {
            $before = count($data['seat_locks'] ?? []);
            $data['seat_locks'] = array_values(array_filter($data['seat_locks'] ?? [], static fn (array $l): bool => $l['expires_at'] > $now));
            return $before - count($data['seat_locks']);
        });
    }
    public function release(string $sessionId, int $tripId, int $seatNumber): void
    {
        $this->store->update(static function (array &$data) use ($sessionId, $tripId, $seatNumber): void {
            $data['seat_locks'] = array_values(array_filter($data['seat_locks'] ?? [], static fn (array $l): bool => !($l['session_id'] === $sessionId && (int)$l['trip_id'] === $tripId && (int)$l['seat_number'] === $seatNumber)));
        });
    }
}
