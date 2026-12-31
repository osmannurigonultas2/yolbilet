<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Repository\CatalogRepositoryInterface;
use PDO;

final class PdoCatalogRepository implements CatalogRepositoryInterface
{
    public function __construct(private PDO $pdo)
    {
    }

    public function cities(): array
    {
        return $this->pdo->query('SELECT id, name FROM cities ORDER BY name')->fetchAll();
    }

    public function routeStops(int $routeId): array
    {
        $s = $this->pdo->prepare(
            'SELECT rs.city_id, c.name AS city, rs.stop_order AS `order`,
                    rs.departure_offset_minutes AS offset_minutes, rs.segment_fare_kurus AS fare_kurus
             FROM route_stops rs
             JOIN cities c ON c.id = rs.city_id
             WHERE rs.route_id = ?
             ORDER BY rs.stop_order'
        );
        $s->execute([$routeId]);

        return $s->fetchAll();
    }

    public function routes(): array
    {
        $sql = 'SELECT r.id, r.name,
                COALESCE(SUM(rs.segment_fare_kurus), 0) AS total_fare_kurus,
                COALESCE(MAX(rs.departure_offset_minutes), 0) AS duration_minutes,
                COUNT(rs.id) AS stop_count
            FROM routes r
            LEFT JOIN route_stops rs ON rs.route_id = r.id
            WHERE r.is_active = 1
            GROUP BY r.id, r.name
            ORDER BY r.name';

        return $this->pdo->query($sql)->fetchAll();
    }

    public function buses(): array
    {
        $sql = 'SELECT b.id, b.bus_type_id, b.plate, b.is_active, bt.name AS type_name, bt.layout, bt.seat_count
            FROM buses b
            JOIN bus_types bt ON bt.id = b.bus_type_id
            WHERE b.is_active = 1
            ORDER BY b.plate';

        return $this->pdo->query($sql)->fetchAll();
    }

    public function allBuses(): array
    {
        $sql = 'SELECT b.id, b.bus_type_id, b.plate, b.is_active, bt.name AS type_name, bt.layout, bt.seat_count
            FROM buses b
            JOIN bus_types bt ON bt.id = b.bus_type_id
            ORDER BY b.is_active DESC, b.plate';

        return $this->pdo->query($sql)->fetchAll();
    }

    public function busTypes(): array
    {
        return $this->pdo->query('SELECT id, name, layout, seat_count FROM bus_types ORDER BY layout, seat_count, name')->fetchAll();
    }
}
