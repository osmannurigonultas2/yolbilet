<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Repository\TicketRepositoryInterface;
use DomainException;
use PDO;
use Throwable;

final class PdoTicketRepository implements TicketRepositoryInterface
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findByPnrAndIdentity(string $pnr, string $identityNumber): ?array
    {
        $sql = 'SELECT t.*, p.identity_number, p.full_name, p.gender,
                tr.departure_at, tr.arrival_at, r.name AS route_name,
                c_from.name AS from_city, c_to.name AS to_city
            FROM tickets t
            JOIN passengers p ON p.id = t.passenger_id
            JOIN trips tr ON tr.id = t.trip_id
            JOIN routes r ON r.id = tr.route_id
            LEFT JOIN route_stops rs_from ON rs_from.route_id = tr.route_id AND rs_from.stop_order = t.from_stop
            LEFT JOIN cities c_from ON c_from.id = rs_from.city_id
            LEFT JOIN route_stops rs_to ON rs_to.route_id = tr.route_id AND rs_to.stop_order = t.to_stop
            LEFT JOIN cities c_to ON c_to.id = rs_to.city_id
            WHERE t.pnr = ? AND p.identity_number = ?
            LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$pnr, $identityNumber]);

        return $stmt->fetch() ?: null;
    }

    public function findByTrip(int $tripId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT t.*, p.gender, p.identity_number, p.full_name
             FROM tickets t
             JOIN passengers p ON p.id = t.passenger_id
             WHERE t.trip_id = ? AND t.status = 'active'"
        );
        $stmt->execute([$tripId]);

        return $stmt->fetchAll();
    }

    public function findByUser(int $userId): array
    {
        $sql = 'SELECT t.id, t.pnr, t.seat_number, t.from_stop, t.to_stop, t.status, t.fare_kurus, t.refund_kurus,
                p.identity_number, p.full_name, p.gender, tr.departure_at, tr.arrival_at, r.name AS route_name,
                c_from.name AS from_city, c_to.name AS to_city
            FROM tickets t
            JOIN orders o ON o.id = t.order_id
            JOIN passengers p ON p.id = t.passenger_id
            JOIN trips tr ON tr.id = t.trip_id
            JOIN routes r ON r.id = tr.route_id
            LEFT JOIN route_stops rs_from ON rs_from.route_id = tr.route_id AND rs_from.stop_order = t.from_stop
            LEFT JOIN cities c_from ON c_from.id = rs_from.city_id
            LEFT JOIN route_stops rs_to ON rs_to.route_id = tr.route_id AND rs_to.stop_order = t.to_stop
            LEFT JOIN cities c_to ON c_to.id = rs_to.city_id
            WHERE o.user_id = ?
            ORDER BY tr.departure_at DESC, t.id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetchAll();
    }

    public function findByIdForUser(int $ticketId, int $userId): ?array
    {
        $sql = 'SELECT t.id, t.pnr, t.trip_id, t.order_id, t.from_stop, t.to_stop, t.fare_kurus, t.status, t.seat_number,
                p.identity_number, p.full_name, p.gender
            FROM tickets t
            JOIN orders o ON o.id = t.order_id
            JOIN passengers p ON p.id = t.passenger_id
            WHERE t.id = ? AND o.user_id = ?
            LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$ticketId, $userId]);

        return $stmt->fetch() ?: null;
    }

    public function createOrder(array $order, array $passengersAndSeats): array
    {
        $this->pdo->beginTransaction();
        try {
            $trip = $this->pdo->prepare('SELECT id, status, departure_at FROM trips WHERE id = ? FOR UPDATE');
            $trip->execute([$order['trip_id']]);
            $tripRow = $trip->fetch();
            if (!$tripRow || $tripRow['status'] !== 'active') {
                throw new DomainException('Sefer bulunamadı veya satışa kapalı.');
            }
            if (strtotime((string)$tripRow['departure_at']) <= time()) {
                throw new DomainException('Kalkış saati geçmiş sefer için bilet alınamaz.');
            }

            $orderInsert = $this->pdo->prepare('INSERT INTO orders (user_id, total_kurus, card_last4) VALUES (?, ?, ?)');
            $orderInsert->execute([$order['user_id'], $order['total_kurus'], $order['card_last4']]);
            $orderId = (int)$this->pdo->lastInsertId();

            $check = $this->pdo->prepare(
                "SELECT COUNT(*) FROM tickets
                 WHERE trip_id = ? AND seat_number = ? AND status = 'active' AND from_stop < ? AND to_stop > ?"
            );
            $lock = $this->pdo->prepare(
                'SELECT COUNT(*) FROM seat_locks
                 WHERE trip_id = ? AND seat_number = ? AND session_id = ? AND expires_at > NOW() AND from_stop < ? AND to_stop > ?'
            );
            $passengerStmt = $this->pdo->prepare('INSERT INTO passengers (identity_number, full_name, gender) VALUES (?, ?, ?)');
            $ticketStmt = $this->pdo->prepare(
                "INSERT INTO tickets (pnr, order_id, trip_id, passenger_id, seat_number, from_stop, to_stop, fare_kurus, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')"
            );
            $releaseStmt = $this->pdo->prepare('DELETE FROM seat_locks WHERE trip_id = ? AND seat_number = ? AND session_id = ?');

            $created = [];
            foreach ($passengersAndSeats as $row) {
                if ((int)$row['from_stop'] < 0 || (int)$row['to_stop'] <= (int)$row['from_stop']) {
                    throw new DomainException('Yolculuk etap aralığı geçersiz.');
                }
                $check->execute([$order['trip_id'], $row['seat_number'], $row['to_stop'], $row['from_stop']]);
                if ((int)$check->fetchColumn() > 0) {
                    throw new DomainException('Seçilen koltuk bu etapta artık müsait değil.');
                }
                $lock->execute([$order['trip_id'], $row['seat_number'], $order['session_id'], $row['to_stop'], $row['from_stop']]);
                if ((int)$lock->fetchColumn() === 0) {
                    throw new DomainException('Koltuk kilidiniz sona ermiş. Lütfen koltukları yeniden seçin.');
                }

                $passengerStmt->execute([$row['identity_number'], $row['full_name'], $row['gender']]);
                $passengerId = (int)$this->pdo->lastInsertId();

                $pnr = $row['pnr'];
                $ticketStmt->execute([
                    $pnr,
                    $orderId,
                    $order['trip_id'],
                    $passengerId,
                    $row['seat_number'],
                    $row['from_stop'],
                    $row['to_stop'],
                    $row['fare_kurus'],
                ]);
                $created[] = [
                    'id' => (int)$this->pdo->lastInsertId(),
                    'order_id' => $orderId,
                    'pnr' => $pnr,
                    'seat_number' => $row['seat_number'],
                    'full_name' => $row['full_name'],
                    'fare_kurus' => $row['fare_kurus'],
                    'from_stop' => $row['from_stop'],
                    'to_stop' => $row['to_stop'],
                ];
                $releaseStmt->execute([$order['trip_id'], $row['seat_number'], $order['session_id']]);
            }
            $this->pdo->commit();

            return $created;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function cancel(int $ticketId, int $refundKurus): void
    {
        $this->pdo->beginTransaction();
        try {
            $find = $this->pdo->prepare('SELECT id, order_id, status FROM tickets WHERE id = ? FOR UPDATE');
            $find->execute([$ticketId]);
            $ticket = $find->fetch();
            if (!$ticket || $ticket['status'] !== 'active') {
                throw new DomainException('Bilet zaten iptal edilmiş veya bulunamadı.');
            }

            $s = $this->pdo->prepare("UPDATE tickets SET status = 'cancelled', refund_kurus = ? WHERE id = ? AND status = 'active'");
            $s->execute([$refundKurus, $ticketId]);
            if ($s->rowCount() !== 1) {
                throw new DomainException('Bilet zaten iptal edilmiş veya bulunamadı.');
            }

            $remaining = $this->pdo->prepare("SELECT COUNT(*) FROM tickets WHERE order_id = ? AND status = 'active'");
            $remaining->execute([$ticket['order_id']]);
            if ((int)$remaining->fetchColumn() === 0) {
                $orderUpdate = $this->pdo->prepare("UPDATE orders SET payment_status = 'refunded' WHERE id = ?");
                $orderUpdate->execute([$ticket['order_id']]);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
