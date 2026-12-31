<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Repository\SeatLockRepositoryInterface;
use DomainException;
use PDO;
use Throwable;

final class PdoSeatLockRepository implements SeatLockRepositoryInterface
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findActive(int $tripId, int $seatNumber, int $fromStop, int $toStop, string $now): ?array
    {
        $s = $this->pdo->prepare(
            'SELECT * FROM seat_locks
             WHERE trip_id = ? AND seat_number = ? AND expires_at > ? AND from_stop < ? AND to_stop > ?
             LIMIT 1'
        );
        $s->execute([$tripId, $seatNumber, $now, $toStop, $fromStop]);

        return $s->fetch() ?: null;
    }

    public function listActiveForTrip(int $tripId, string $now): array
    {
        $s = $this->pdo->prepare('SELECT * FROM seat_locks WHERE trip_id = ? AND expires_at > ?');
        $s->execute([$tripId, $now]);

        return $s->fetchAll();
    }

    public function create(array $lock): void
    {
        if ((int)$lock['from_stop'] < 0 || (int)$lock['to_stop'] <= (int)$lock['from_stop']) {
            throw new DomainException('Yolculuk etap aralığı geçersiz.');
        }

        $this->pdo->beginTransaction();
        try {
            $trip = $this->pdo->prepare('SELECT id, status, departure_at FROM trips WHERE id = ? FOR UPDATE');
            $trip->execute([$lock['trip_id']]);
            $tripRow = $trip->fetch();
            if (!$tripRow || $tripRow['status'] !== 'active') {
                throw new DomainException('Sefer bulunamadı veya satışa kapalı.');
            }
            if (strtotime((string)$tripRow['departure_at']) <= time()) {
                throw new DomainException('Kalkış saati geçmiş sefer için koltuk seçilemez.');
            }

            $conflict = $this->pdo->prepare(
                'SELECT 1 FROM seat_locks
                 WHERE trip_id = ? AND seat_number = ? AND session_id <> ? AND expires_at > NOW()
                   AND from_stop < ? AND to_stop > ?
                 LIMIT 1'
            );
            $conflict->execute([$lock['trip_id'], $lock['seat_number'], $lock['session_id'], $lock['to_stop'], $lock['from_stop']]);
            if ($conflict->fetchColumn()) {
                throw new DomainException('Bu koltuk başka bir yolcu tarafından kilitlendi.');
            }

            $ticket = $this->pdo->prepare(
                "SELECT 1 FROM tickets
                 WHERE trip_id = ? AND seat_number = ? AND status = 'active'
                   AND from_stop < ? AND to_stop > ?
                 LIMIT 1"
            );
            $ticket->execute([$lock['trip_id'], $lock['seat_number'], $lock['to_stop'], $lock['from_stop']]);
            if ($ticket->fetchColumn()) {
                throw new DomainException('Bu koltuk seçilen etapta dolu.');
            }

            $clearOwn = $this->pdo->prepare('DELETE FROM seat_locks WHERE session_id = ? AND trip_id = ? AND seat_number = ?');
            $clearOwn->execute([$lock['session_id'], $lock['trip_id'], $lock['seat_number']]);

            $s = $this->pdo->prepare(
                'INSERT INTO seat_locks (trip_id, seat_number, session_id, from_stop, to_stop, expires_at)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $s->execute([
                $lock['trip_id'],
                $lock['seat_number'],
                $lock['session_id'],
                $lock['from_stop'],
                $lock['to_stop'],
                $lock['expires_at'],
            ]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function removeExpired(string $now): int
    {
        $s = $this->pdo->prepare('DELETE FROM seat_locks WHERE expires_at <= ?');
        $s->execute([$now]);

        return $s->rowCount();
    }

    public function release(string $sessionId, int $tripId, int $seatNumber): void
    {
        $s = $this->pdo->prepare('DELETE FROM seat_locks WHERE session_id = ? AND trip_id = ? AND seat_number = ?');
        $s->execute([$sessionId, $tripId, $seatNumber]);
    }
}
