<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Repository\TripRepositoryInterface;
use PDO;

final class PdoTripRepository implements TripRepositoryInterface
{
    public function __construct(private PDO $pdo)
    {
    }

    public function search(int $fromCity, int $toCity, string $date): array
    {
        $sql = "SELECT t.id, t.route_id, t.departure_at, t.arrival_at,
                (SELECT COALESCE(SUM(rsf.segment_fare_kurus), 0)
                 FROM route_stops rsf
                 WHERE rsf.route_id = r.id AND rsf.stop_order >= rs1.stop_order AND rsf.stop_order < rs2.stop_order) AS fare_kurus,
                bt.layout, bt.seat_count, b.plate AS bus_plate,
                r.name AS route_name, c1.name AS from_city, c2.name AS to_city,
                rs1.stop_order AS from_order, rs2.stop_order AS to_order
            FROM trips t
            JOIN routes r ON r.id = t.route_id
            JOIN buses b ON b.id = t.bus_id
            JOIN bus_types bt ON bt.id = b.bus_type_id
            JOIN route_stops rs1 ON rs1.route_id = r.id AND rs1.city_id = :from_city
            JOIN route_stops rs2 ON rs2.route_id = r.id AND rs2.city_id = :to_city AND rs1.stop_order < rs2.stop_order
            JOIN cities c1 ON c1.id = rs1.city_id
            JOIN cities c2 ON c2.id = rs2.city_id
            WHERE DATE(t.departure_at) = :trip_date
              AND t.departure_at > NOW()
              AND t.status = 'active'
            ORDER BY t.departure_at";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['from_city' => $fromCity, 'to_city' => $toCity, 'trip_date' => $date]);

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $sql = 'SELECT t.*, bt.layout, bt.seat_count, b.plate AS bus_plate, r.name AS route_name
            FROM trips t
            JOIN buses b ON b.id = t.bus_id
            JOIN bus_types bt ON bt.id = b.bus_type_id
            JOIN routes r ON r.id = t.route_id
            WHERE t.id = ?';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    public function listUpcoming(): array
    {
        $sql = "SELECT t.*, r.name AS route_name, b.plate, b.plate AS bus_plate, bt.layout, bt.seat_count,
                COALESCE(rs_tot.total_fare_kurus, t.fare_kurus) AS fare_kurus,
                COALESCE(tk.ticket_count, 0) AS ticket_count,
                COALESCE(tk.revenue_kurus, 0) AS revenue_kurus,
                ROUND(COALESCE(tk.ticket_count, 0) * 100 / bt.seat_count) AS occupancy_percent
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
                SELECT trip_id, COUNT(*) AS ticket_count, COALESCE(SUM(fare_kurus), 0) AS revenue_kurus
                FROM tickets
                WHERE status = 'active'
                GROUP BY trip_id
            ) tk ON tk.trip_id = t.id
            WHERE t.departure_at > NOW() AND t.status = 'active'
            ORDER BY t.departure_at
            LIMIT 100";

        return $this->pdo->query($sql)->fetchAll();
    }
}
