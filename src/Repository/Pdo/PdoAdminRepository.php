<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Repository\AdminRepositoryInterface;
use DateTimeImmutable;
use DomainException;
use PDO;
use PDOException;
use Throwable;

final class PdoAdminRepository implements AdminRepositoryInterface
{
    public function __construct(private PDO $pdo)
    {
    }

    public function createCity(string $name): int
    {
        try {
            $stmt = $this->pdo->prepare('INSERT INTO cities (name) VALUES (?)');
            $stmt->execute([$name]);

            return (int)$this->pdo->lastInsertId();
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException('Bu şehir zaten kayıtlı.');
            }
            throw $e;
        }
    }

    public function updateCity(int $cityId, string $name): void
    {
        try {
            $stmt = $this->pdo->prepare('UPDATE cities SET name = ? WHERE id = ?');
            $stmt->execute([$name, $cityId]);
            if ($stmt->rowCount() === 0) {
                $check = $this->pdo->prepare('SELECT 1 FROM cities WHERE id = ?');
                $check->execute([$cityId]);
                if (!$check->fetchColumn()) {
                    throw new DomainException('Şehir bulunamadı.');
                }
            }
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException('Bu şehir adı zaten kullanılıyor.');
            }
            throw $e;
        }
    }

    public function deleteCity(int $cityId): void
    {
        $used = $this->pdo->prepare('SELECT COUNT(*) FROM route_stops WHERE city_id = ?');
        $used->execute([$cityId]);
        if ((int)$used->fetchColumn() > 0) {
            throw new DomainException('Bir güzergâhta kullanılan şehir silinemez.');
        }
        $stmt = $this->pdo->prepare('DELETE FROM cities WHERE id = ?');
        $stmt->execute([$cityId]);
        if ($stmt->rowCount() === 0) {
            throw new DomainException('Şehir bulunamadı.');
        }
    }

    public function createRoute(string $name, array $stops): int
    {
        $this->pdo->beginTransaction();
        try {
            $s = $this->pdo->prepare('INSERT INTO routes (name) VALUES (?)');
            $s->execute([$name]);
            $id = (int)$this->pdo->lastInsertId();

            $i = $this->pdo->prepare(
                'INSERT INTO route_stops (route_id, city_id, stop_order, departure_offset_minutes, segment_fare_kurus)
                 VALUES (?, ?, ?, ?, ?)'
            );
            foreach ($stops as $n => $stop) {
                $i->execute([
                    $id,
                    (int)$stop['city_id'],
                    $n,
                    (int)($stop['offset_minutes'] ?? 0),
                    (int)($stop['fare_kurus'] ?? 0),
                ]);
            }
            $this->pdo->commit();

            return $id;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function updateRoute(int $routeId, string $name, array $stops): void
    {
        $this->pdo->beginTransaction();
        try {
            $activeTickets = $this->pdo->prepare(
                "SELECT COUNT(*) FROM tickets tk
                 JOIN trips tr ON tr.id = tk.trip_id
                 WHERE tr.route_id = ? AND tk.status = 'active' AND tr.departure_at > NOW()"
            );
            $activeTickets->execute([$routeId]);
            $hasActiveTickets = (int)$activeTickets->fetchColumn() > 0;

            $upd = $this->pdo->prepare('UPDATE routes SET name = ? WHERE id = ?');
            $upd->execute([$name, $routeId]);

            if ($stops !== []) {
                if ($hasActiveTickets) {
                    $existingStops = $this->pdo->prepare('SELECT city_id, stop_order FROM route_stops WHERE route_id = ? ORDER BY stop_order');
                    $existingStops->execute([$routeId]);
                    $oldCities = array_map(static fn (array $r): int => (int)$r['city_id'], $existingStops->fetchAll());
                    $newCities = array_map(static fn (array $r): int => (int)$r['city_id'], $stops);
                    if ($oldCities !== $newCities) {
                        throw new DomainException('Aktif bileti bulunan güzergâhın durak sırası değiştirilemez; yalnızca ad ve etap ücretleri güncellenebilir.');
                    }
                    $updStop = $this->pdo->prepare(
                        'UPDATE route_stops SET departure_offset_minutes = ?, segment_fare_kurus = ?
                         WHERE route_id = ? AND stop_order = ?'
                    );
                    foreach ($stops as $n => $stop) {
                        $updStop->execute([(int)($stop['offset_minutes'] ?? 0), (int)($stop['fare_kurus'] ?? 0), $routeId, $n]);
                    }
                } else {
                    $del = $this->pdo->prepare('DELETE FROM route_stops WHERE route_id = ?');
                    $del->execute([$routeId]);
                    $ins = $this->pdo->prepare(
                        'INSERT INTO route_stops (route_id, city_id, stop_order, departure_offset_minutes, segment_fare_kurus)
                         VALUES (?, ?, ?, ?, ?)'
                    );
                    foreach ($stops as $n => $stop) {
                        $ins->execute([
                            $routeId,
                            (int)$stop['city_id'],
                            $n,
                            (int)($stop['offset_minutes'] ?? 0),
                            (int)($stop['fare_kurus'] ?? 0),
                        ]);
                    }
                }

                $totalFare = array_sum(array_map(static fn (array $s): int => (int)($s['fare_kurus'] ?? 0), $stops));
                if ($totalFare > 0) {
                    $syncTrips = $this->pdo->prepare(
                        "UPDATE trips SET fare_kurus = ? WHERE route_id = ? AND status = 'active' AND departure_at > NOW()"
                    );
                    $syncTrips->execute([$totalFare, $routeId]);
                }
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function createBusType(string $name, string $layout, int $seatCount): int
    {
        $perRow = $layout === '2+1' ? 3 : 4;
        $rows = (int)ceil($seatCount / $perRow);
        $seatMap = json_encode(['rows' => $rows, 'seats_per_row' => $perRow, 'aisle_after' => 2], JSON_THROW_ON_ERROR);
        try {
            $stmt = $this->pdo->prepare('INSERT INTO bus_types (name, layout, seat_count, seat_map_json) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $layout, $seatCount, $seatMap]);

            return (int)$this->pdo->lastInsertId();
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException('Bu isimde bir koltuk planı zaten mevcut.');
            }
            throw $e;
        }
    }

    public function createBus(string $plate, string $layout, int $seatCount, ?int $busTypeId = null): int
    {
        if ($busTypeId !== null && $busTypeId > 0) {
            $type = $this->pdo->prepare('SELECT id FROM bus_types WHERE id = ? LIMIT 1');
            $type->execute([$busTypeId]);
            $typeId = $type->fetchColumn();
        } else {
            $type = $this->pdo->prepare('SELECT id FROM bus_types WHERE layout = ? ORDER BY id LIMIT 1');
            $type->execute([$layout]);
            $typeId = $type->fetchColumn();
        }
        if (!$typeId) {
            throw new DomainException('Önce bu otobüs tipi için koltuk planı tanımlayın.');
        }
        try {
            $s = $this->pdo->prepare('INSERT INTO buses (bus_type_id, plate, is_active) VALUES (?, ?, 1)');
            $s->execute([$typeId, $plate]);

            return (int)$this->pdo->lastInsertId();
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException('Bu plaka zaten kayıtlı.');
            }
            throw $e;
        }
    }

    public function updateBus(int $busId, string $plate, int $busTypeId, bool $isActive): void
    {
        if (!$isActive) {
            $this->assertCanDeactivateBus($busId);
        }
        try {
            $stmt = $this->pdo->prepare('UPDATE buses SET plate = ?, bus_type_id = ?, is_active = ? WHERE id = ?');
            $stmt->execute([$plate, $busTypeId, $isActive ? 1 : 0, $busId]);
            if ($stmt->rowCount() === 0) {
                $check = $this->pdo->prepare('SELECT 1 FROM buses WHERE id = ?');
                $check->execute([$busId]);
                if (!$check->fetchColumn()) {
                    throw new DomainException('Otobüs bulunamadı.');
                }
            }
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException('Bu plaka başka bir otobüste kullanılıyor.');
            }
            throw $e;
        }
    }

    public function toggleBusActive(int $busId, bool $isActive): void
    {
        if (!$isActive) {
            $this->assertCanDeactivateBus($busId);
        }
        $stmt = $this->pdo->prepare('UPDATE buses SET is_active = ? WHERE id = ?');
        $stmt->execute([$isActive ? 1 : 0, $busId]);
        if ($stmt->rowCount() === 0) {
            $check = $this->pdo->prepare('SELECT 1 FROM buses WHERE id = ?');
            $check->execute([$busId]);
            if (!$check->fetchColumn()) {
                throw new DomainException('Otobüs bulunamadı.');
            }
        }
    }

    public function createSevenTrips(int $routeId, int $busId, string $firstDeparture, int $fareKurus): array
    {
        [$durationMinutes, $routeFare] = $this->routeMeta($routeId);
        $effectiveFare = $routeFare > 0 ? $routeFare : $fareKurus;
        $created = [];
        $start = new DateTimeImmutable($firstDeparture);
        $s = $this->pdo->prepare(
            "INSERT INTO trips (route_id, bus_id, departure_at, arrival_at, fare_kurus, status)
             VALUES (?, ?, ?, ?, ?, 'active')"
        );
        $this->pdo->beginTransaction();
        try {
            for ($n = 0; $n < 7; $n++) {
                $dep = $start->modify('+' . $n . ' days');
                $arr = $dep->modify('+' . $durationMinutes . ' minutes');
                $depStr = $dep->format('Y-m-d H:i:s');
                $arrStr = $arr->format('Y-m-d H:i:s');
                $this->assertNoBusOverlap($busId, $depStr, $arrStr);
                $s->execute([$routeId, $busId, $depStr, $arrStr, $effectiveFare]);
                $created[] = (int)$this->pdo->lastInsertId();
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

    public function createTrip(int $routeId, int $busId, string $departureAt, int $fareKurus): int
    {
        [$durationMinutes, $routeFare] = $this->routeMeta($routeId);
        $effectiveFare = $routeFare > 0 ? $routeFare : $fareKurus;
        $dep = new DateTimeImmutable($departureAt);
        $arr = $dep->modify('+' . $durationMinutes . ' minutes');
        $depStr = $dep->format('Y-m-d H:i:s');
        $arrStr = $arr->format('Y-m-d H:i:s');
        $this->assertNoBusOverlap($busId, $depStr, $arrStr);

        $stmt = $this->pdo->prepare(
            "INSERT INTO trips (route_id, bus_id, departure_at, arrival_at, fare_kurus, status)
             VALUES (?, ?, ?, ?, ?, 'active')"
        );
        $stmt->execute([$routeId, $busId, $depStr, $arrStr, $effectiveFare]);

        return (int)$this->pdo->lastInsertId();
    }

    public function updateTrip(int $tripId, int $routeId, int $busId, string $departureAt, int $fareKurus): void
    {
        $check = $this->pdo->prepare("SELECT COUNT(*) FROM tickets WHERE trip_id = ? AND status = 'active'");
        $check->execute([$tripId]);
        if ((int)$check->fetchColumn() > 0) {
            throw new DomainException('Aktif bileti bulunan sefer düzenlenemez.');
        }

        [$durationMinutes, $routeFare] = $this->routeMeta($routeId);
        $effectiveFare = $routeFare > 0 ? $routeFare : $fareKurus;
        $dep = new DateTimeImmutable($departureAt);
        $arr = $dep->modify('+' . $durationMinutes . ' minutes');
        $depStr = $dep->format('Y-m-d H:i:s');
        $arrStr = $arr->format('Y-m-d H:i:s');
        $this->assertNoBusOverlap($busId, $depStr, $arrStr, $tripId);

        $stmt = $this->pdo->prepare(
            "UPDATE trips SET route_id = ?, bus_id = ?, departure_at = ?, arrival_at = ?, fare_kurus = ?
             WHERE id = ? AND status = 'active'"
        );
        $stmt->execute([$routeId, $busId, $depStr, $arrStr, $effectiveFare, $tripId]);
        if ($stmt->rowCount() === 0) {
            $exists = $this->pdo->prepare("SELECT 1 FROM trips WHERE id = ? AND status = 'active'");
            $exists->execute([$tripId]);
            if (!$exists->fetchColumn()) {
                throw new DomainException('Sefer bulunamadı veya satışa kapalı.');
            }
        }
    }

    public function cancelTrip(int $tripId): void
    {
        $check = $this->pdo->prepare("SELECT COUNT(*) FROM tickets WHERE trip_id = ? AND status = 'active'");
        $check->execute([$tripId]);
        if ((int)$check->fetchColumn() > 0) {
            throw new DomainException('Aktif bileti bulunan sefer kaldırılamaz. Önce yolcuların bilet işlemlerini tamamlayın.');
        }
        $stmt = $this->pdo->prepare("UPDATE trips SET status = 'cancelled' WHERE id = ? AND status = 'active'");
        $stmt->execute([$tripId]);
        if ($stmt->rowCount() === 0) {
            throw new DomainException('Sefer bulunamadı veya zaten kaldırılmış.');
        }
    }

    public function report(?string $startDate = null, ?string $endDate = null): array
    {
        $hasRange = $startDate !== null && $endDate !== null && $startDate !== '' && $endDate !== '';
        $startTs = $hasRange ? $startDate . ' 00:00:00' : null;
        $endTs = $hasRange ? $endDate . ' 23:59:59' : null;

        $userCount = (int)$this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $routeCount = (int)$this->pdo->query('SELECT COUNT(*) FROM routes WHERE is_active = 1')->fetchColumn();

        if ($hasRange) {
            $tripCountStmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM trips WHERE status = 'active' AND departure_at > NOW() AND departure_at BETWEEN ? AND ?"
            );
            $tripCountStmt->execute([$startTs, $endTs]);
            $futureTripCount = (int)$tripCountStmt->fetchColumn();

            $ticketStatsStmt = $this->pdo->prepare(
                "SELECT
                    COUNT(tk.id) AS total_ticket_count,
                    COALESCE(SUM(CASE WHEN tk.status = 'active' THEN 1 ELSE 0 END), 0) AS active_ticket_count,
                    COALESCE(SUM(CASE WHEN tk.status = 'cancelled' THEN 1 ELSE 0 END), 0) AS cancelled_ticket_count,
                    COALESCE(SUM(CASE WHEN tk.status = 'active' THEN tk.fare_kurus ELSE 0 END), 0) AS revenue_kurus,
                    COALESCE(SUM(CASE WHEN tk.status = 'cancelled' THEN tk.refund_kurus ELSE 0 END), 0) AS refunded_kurus
                 FROM tickets tk
                 JOIN trips tr ON tr.id = tk.trip_id
                 WHERE tr.departure_at BETWEEN ? AND ?"
            );
            $ticketStatsStmt->execute([$startTs, $endTs]);
            $ticketStats = $ticketStatsStmt->fetch();

            $routeSalesStmt = $this->pdo->prepare(
                "SELECT r.id, r.name AS route_name,
                    COUNT(DISTINCT tr.id) AS trip_count,
                    COALESCE(SUM(tk_agg.active_tickets), 0) AS active_ticket_count,
                    COALESCE(SUM(tk_agg.cancelled_tickets), 0) AS cancelled_ticket_count,
                    COALESCE(SUM(tk_agg.revenue_kurus), 0) AS revenue_kurus
                 FROM routes r
                 LEFT JOIN trips tr ON tr.route_id = r.id AND tr.departure_at BETWEEN ? AND ?
                 LEFT JOIN (
                     SELECT trip_id,
                         SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_tickets,
                         SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_tickets,
                         SUM(CASE WHEN status = 'active' THEN fare_kurus ELSE 0 END) AS revenue_kurus
                     FROM tickets
                     GROUP BY trip_id
                 ) tk_agg ON tk_agg.trip_id = tr.id
                 GROUP BY r.id, r.name
                 ORDER BY revenue_kurus DESC, r.name ASC"
            );
            $routeSalesStmt->execute([$startTs, $endTs]);
            $routeSales = $routeSalesStmt->fetchAll();

            $tripStatsStmt = $this->pdo->prepare(
                "SELECT t.id, r.name AS route_name, b.plate AS bus_plate, bt.layout, bt.seat_count,
                    t.departure_at, t.arrival_at, t.status,
                    COALESCE(rs_tot.total_fare_kurus, t.fare_kurus) AS fare_kurus,
                    COALESCE(tk_agg.active_tickets, 0) AS ticket_count,
                    COALESCE(tk_agg.revenue_kurus, 0) AS revenue_kurus,
                    ROUND(COALESCE(tk_agg.active_tickets, 0) * 100 / bt.seat_count, 1) AS occupancy_percent
                 FROM trips t
                 JOIN routes r ON r.id = t.route_id
                 JOIN buses b ON b.id = t.bus_id
                 JOIN bus_types bt ON bt.id = b.bus_type_id
                 LEFT JOIN (
                     SELECT route_id, SUM(segment_fare_kurus) AS total_fare_kurus
                     FROM route_stops
                     GROUP BY route_id
                 ) rs_tot ON rs_tot.route_id = t.route_id
                 LEFT JOIN (
                     SELECT trip_id,
                         SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_tickets,
                         SUM(CASE WHEN status = 'active' THEN fare_kurus ELSE 0 END) AS revenue_kurus
                     FROM tickets
                     GROUP BY trip_id
                 ) tk_agg ON tk_agg.trip_id = t.id
                 WHERE t.departure_at BETWEEN ? AND ?
                 ORDER BY t.departure_at ASC
                 LIMIT 100"
            );
            $tripStatsStmt->execute([$startTs, $endTs]);
            $tripStats = $tripStatsStmt->fetchAll();
        } else {
            $futureTripCount = (int)$this->pdo->query(
                "SELECT COUNT(*) FROM trips WHERE status = 'active' AND departure_at > NOW()"
            )->fetchColumn();

            $ticketStats = $this->pdo->query(
                "SELECT
                    COUNT(tk.id) AS total_ticket_count,
                    COALESCE(SUM(CASE WHEN tk.status = 'active' THEN 1 ELSE 0 END), 0) AS active_ticket_count,
                    COALESCE(SUM(CASE WHEN tk.status = 'cancelled' THEN 1 ELSE 0 END), 0) AS cancelled_ticket_count,
                    COALESCE(SUM(CASE WHEN tk.status = 'active' THEN tk.fare_kurus ELSE 0 END), 0) AS revenue_kurus,
                    COALESCE(SUM(CASE WHEN tk.status = 'cancelled' THEN tk.refund_kurus ELSE 0 END), 0) AS refunded_kurus
                 FROM tickets tk"
            )->fetch();

            $routeSales = $this->pdo->query(
                "SELECT r.id, r.name AS route_name,
                    COUNT(DISTINCT CASE WHEN tr.status = 'active' AND tr.departure_at > NOW() THEN tr.id END) AS trip_count,
                    COALESCE(SUM(tk_agg.active_tickets), 0) AS active_ticket_count,
                    COALESCE(SUM(tk_agg.cancelled_tickets), 0) AS cancelled_ticket_count,
                    COALESCE(SUM(tk_agg.revenue_kurus), 0) AS revenue_kurus
                 FROM routes r
                 LEFT JOIN trips tr ON tr.route_id = r.id
                 LEFT JOIN (
                     SELECT trip_id,
                         SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_tickets,
                         SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_tickets,
                         SUM(CASE WHEN status = 'active' THEN fare_kurus ELSE 0 END) AS revenue_kurus
                     FROM tickets
                     GROUP BY trip_id
                 ) tk_agg ON tk_agg.trip_id = tr.id
                 GROUP BY r.id, r.name
                 ORDER BY revenue_kurus DESC, r.name ASC"
            )->fetchAll();

            $tripStats = $this->pdo->query(
                "SELECT t.id, r.name AS route_name, b.plate AS bus_plate, bt.layout, bt.seat_count,
                    t.departure_at, t.arrival_at, t.status,
                    COALESCE(rs_tot.total_fare_kurus, t.fare_kurus) AS fare_kurus,
                    COALESCE(tk_agg.active_tickets, 0) AS ticket_count,
                    COALESCE(tk_agg.revenue_kurus, 0) AS revenue_kurus,
                    ROUND(COALESCE(tk_agg.active_tickets, 0) * 100 / bt.seat_count, 1) AS occupancy_percent
                 FROM trips t
                 JOIN routes r ON r.id = t.route_id
                 JOIN buses b ON b.id = t.bus_id
                 JOIN bus_types bt ON bt.id = b.bus_type_id
                 LEFT JOIN (
                     SELECT route_id, SUM(segment_fare_kurus) AS total_fare_kurus
                     FROM route_stops
                     GROUP BY route_id
                 ) rs_tot ON rs_tot.route_id = t.route_id
                 LEFT JOIN (
                     SELECT trip_id,
                         SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_tickets,
                         SUM(CASE WHEN status = 'active' THEN fare_kurus ELSE 0 END) AS revenue_kurus
                     FROM tickets
                     GROUP BY trip_id
                 ) tk_agg ON tk_agg.trip_id = t.id
                 WHERE t.departure_at > NOW() AND t.status = 'active'
                 ORDER BY t.departure_at ASC
                 LIMIT 100"
            )->fetchAll();
        }

        return [
            'user_count' => $userCount,
            'route_count' => $routeCount,
            'trip_count' => $futureTripCount,
            'future_trip_count' => $futureTripCount,
            'total_ticket_count' => (int)($ticketStats['total_ticket_count'] ?? 0),
            'ticket_count' => (int)($ticketStats['active_ticket_count'] ?? 0),
            'active_ticket_count' => (int)($ticketStats['active_ticket_count'] ?? 0),
            'cancelled_ticket_count' => (int)($ticketStats['cancelled_ticket_count'] ?? 0),
            'revenue_kurus' => (int)($ticketStats['revenue_kurus'] ?? 0),
            'refunded_kurus' => (int)($ticketStats['refunded_kurus'] ?? 0),
            'route_sales' => $routeSales,
            'trip_stats' => $tripStats,
            'start_date' => $startDate ?? '',
            'end_date' => $endDate ?? '',
        ];
    }

    /**
     * @return array{0: int, 1: int} [durationMinutes, totalFareKurus]
     */
    private function routeMeta(int $routeId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(MAX(departure_offset_minutes), 0) AS max_offset,
                    COALESCE(SUM(segment_fare_kurus), 0) AS total_fare,
                    COUNT(*) AS stop_count
             FROM route_stops
             WHERE route_id = ?'
        );
        $stmt->execute([$routeId]);
        $row = $stmt->fetch();
        if (!$row || (int)$row['stop_count'] < 2) {
            throw new DomainException('Güzergâh en az iki durak içermelidir.');
        }
        $duration = max(60, (int)$row['max_offset']);
        $totalFare = (int)$row['total_fare'];

        return [$duration, $totalFare];
    }

    private function assertNoBusOverlap(int $busId, string $departureAt, string $arrivalAt, int $excludeTripId = 0): void
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, departure_at, arrival_at FROM trips
             WHERE bus_id = ? AND status = 'active' AND id <> ?
               AND departure_at < ? AND arrival_at > ?
             LIMIT 1"
        );
        $stmt->execute([$busId, $excludeTripId, $arrivalAt, $departureAt]);
        $conflict = $stmt->fetch();
        if ($conflict) {
            throw new DomainException(
                sprintf(
                    'Seçilen otobüs %s – %s aralığında başka bir aktif sefere atanmış.',
                    $conflict['departure_at'],
                    $conflict['arrival_at']
                )
            );
        }
    }

    private function assertCanDeactivateBus(int $busId): void
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM trips
             WHERE bus_id = ? AND status = 'active' AND departure_at > NOW()"
        );
        $stmt->execute([$busId]);
        if ((int)$stmt->fetchColumn() > 0) {
            throw new DomainException('Gelecek aktif seferi bulunan otobüs pasife alınamaz.');
        }
    }
}
