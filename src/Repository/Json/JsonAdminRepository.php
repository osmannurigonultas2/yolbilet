<?php

declare(strict_types=1);

namespace App\Repository\Json;

use App\Repository\AdminRepositoryInterface;
use DateTimeImmutable;
use DomainException;

final class JsonAdminRepository implements AdminRepositoryInterface
{
    public function __construct(private JsonStore $store)
    {
    }

    public function createCity(string $name): int
    {
        return $this->store->update(static function (array &$d) use ($name): int {
            foreach ($d['cities'] ?? [] as $city) {
                if (mb_strtolower((string)$city['name']) === mb_strtolower($name)) {
                    throw new DomainException('Bu şehir zaten kayıtlı.');
                }
            }
            $id = max(array_column($d['cities'] ?? [['id' => 0]], 'id')) + 1;
            $d['cities'][] = ['id' => $id, 'name' => $name];

            return $id;
        });
    }

    public function updateCity(int $cityId, string $name): void
    {
        $this->store->update(static function (array &$d) use ($cityId, $name): void {
            foreach ($d['cities'] ?? [] as &$city) {
                if ((int)$city['id'] === $cityId) {
                    $city['name'] = $name;

                    return;
                }
            }
            throw new DomainException('Şehir bulunamadı.');
        });
    }

    public function deleteCity(int $cityId): void
    {
        $this->store->update(static function (array &$d) use ($cityId): void {
            foreach ($d['routes'] ?? [] as $route) {
                foreach ($route['stops'] ?? [] as $stop) {
                    if ((int)$stop['city_id'] === $cityId) {
                        throw new DomainException('Bir güzergâhta kullanılan şehir silinemez.');
                    }
                }
            }
            $before = count($d['cities'] ?? []);
            $d['cities'] = array_values(array_filter(
                $d['cities'] ?? [],
                static fn (array $c): bool => (int)$c['id'] !== $cityId
            ));
            if (count($d['cities']) === $before) {
                throw new DomainException('Şehir bulunamadı.');
            }
        });
    }

    public function createRoute(string $name, array $stops): int
    {
        return $this->store->update(static function (array &$d) use ($name, $stops): int {
            $id = max(array_column($d['routes'] ?? [['id' => 0]], 'id')) + 1;
            $d['routes'][] = ['id' => $id, 'name' => $name, 'stops' => $stops];

            return $id;
        });
    }

    public function updateRoute(int $routeId, string $name, array $stops): void
    {
        $this->store->update(static function (array &$d) use ($routeId, $name, $stops): void {
            foreach ($d['routes'] ?? [] as &$route) {
                if ((int)$route['id'] === $routeId) {
                    $route['name'] = $name;
                    if ($stops !== []) {
                        $route['stops'] = $stops;
                    }

                    return;
                }
            }
            throw new DomainException('Güzergâh bulunamadı.');
        });
    }

    public function createBusType(string $name, string $layout, int $seatCount): int
    {
        return $this->store->update(static function (array &$d) use ($name, $layout, $seatCount): int {
            $types = $d['bus_types'] ?? [
                ['id' => 1, 'name' => 'Standart 2+1', 'layout' => '2+1', 'seat_count' => 27],
                ['id' => 2, 'name' => 'Standart 2+2', 'layout' => '2+2', 'seat_count' => 40],
            ];
            $id = max(array_column($types, 'id')) + 1;
            $types[] = ['id' => $id, 'name' => $name, 'layout' => $layout, 'seat_count' => $seatCount];
            $d['bus_types'] = $types;

            return $id;
        });
    }

    public function createBus(string $plate, string $layout, int $seatCount, ?int $busTypeId = null): int
    {
        return $this->store->update(static function (array &$d) use ($plate, $layout, $seatCount, $busTypeId): int {
            $id = max(array_column($d['buses'] ?? [['id' => 0]], 'id')) + 1;
            $d['buses'][] = [
                'id' => $id,
                'bus_type_id' => $busTypeId ?? ($layout === '2+1' ? 1 : 2),
                'plate' => $plate,
                'layout' => $layout,
                'seat_count' => $seatCount,
                'is_active' => 1,
            ];

            return $id;
        });
    }

    public function updateBus(int $busId, string $plate, int $busTypeId, bool $isActive): void
    {
        $this->store->update(static function (array &$d) use ($busId, $plate, $busTypeId, $isActive): void {
            foreach ($d['buses'] ?? [] as &$bus) {
                if ((int)$bus['id'] === $busId) {
                    $bus['plate'] = $plate;
                    $bus['bus_type_id'] = $busTypeId;
                    $bus['is_active'] = $isActive ? 1 : 0;

                    return;
                }
            }
            throw new DomainException('Otobüs bulunamadı.');
        });
    }

    public function toggleBusActive(int $busId, bool $isActive): void
    {
        $this->store->update(static function (array &$d) use ($busId, $isActive): void {
            foreach ($d['buses'] ?? [] as &$bus) {
                if ((int)$bus['id'] === $busId) {
                    $bus['is_active'] = $isActive ? 1 : 0;

                    return;
                }
            }
            throw new DomainException('Otobüs bulunamadı.');
        });
    }

    public function createSevenTrips(int $routeId, int $busId, string $firstDeparture, int $fareKurus): array
    {
        return $this->store->update(static function (array &$d) use ($routeId, $busId, $firstDeparture, $fareKurus): array {
            $route = null;
            $bus = null;
            foreach ($d['routes'] ?? [] as $r) {
                if ((int)$r['id'] === $routeId) {
                    $route = $r;
                }
            }
            foreach ($d['buses'] ?? [] as $b) {
                if ((int)$b['id'] === $busId) {
                    $bus = $b;
                }
            }
            if (!$route || !$bus) {
                throw new DomainException('Güzergâh veya otobüs bulunamadı.');
            }
            $duration = max(60, max(array_map(static fn (array $s): int => (int)($s['offset_minutes'] ?? 0), $route['stops'])));
            $routeFare = array_sum(array_map(static fn (array $s): int => (int)($s['fare_kurus'] ?? 0), $route['stops']));
            $effectiveFare = $routeFare > 0 ? $routeFare : $fareKurus;
            $created = [];
            $start = new DateTimeImmutable($firstDeparture);
            $last = $route['stops'][array_key_last($route['stops'])]['city'];
            $first = $route['stops'][0]['city'];
            for ($i = 0; $i < 7; $i++) {
                $dep = $start->modify('+' . $i . ' days');
                $id = max(array_column($d['trips'] ?? [['id' => 0]], 'id')) + 1;
                $trip = [
                    'id' => $id,
                    'route_id' => $routeId,
                    'bus_id' => $busId,
                    'route_name' => $route['name'],
                    'from_city_id' => $route['stops'][0]['city_id'],
                    'to_city_id' => $route['stops'][array_key_last($route['stops'])]['city_id'],
                    'from_city' => $first,
                    'to_city' => $last,
                    'from_order' => 0,
                    'to_order' => count($route['stops']) - 1,
                    'departure_at' => $dep->format('Y-m-d H:i:s'),
                    'arrival_at' => $dep->modify('+' . $duration . ' minutes')->format('Y-m-d H:i:s'),
                    'fare_kurus' => $effectiveFare,
                    'layout' => $bus['layout'],
                    'seat_count' => $bus['seat_count'],
                    'bus_plate' => $bus['plate'],
                    'status' => 'active',
                ];
                $d['trips'][] = $trip;
                $created[] = $trip;
            }

            return $created;
        });
    }

    public function createTrip(int $routeId, int $busId, string $departureAt, int $fareKurus): int
    {
        return $this->store->update(static function (array &$d) use ($routeId, $busId, $departureAt, $fareKurus): int {
            $route = null;
            $bus = null;
            foreach ($d['routes'] ?? [] as $item) {
                if ((int)$item['id'] === $routeId) {
                    $route = $item;
                }
            }
            foreach ($d['buses'] ?? [] as $item) {
                if ((int)$item['id'] === $busId) {
                    $bus = $item;
                }
            }
            if (!$route || !$bus) {
                throw new DomainException('Güzergâh veya otobüs bulunamadı.');
            }
            $duration = max(60, max(array_map(static fn (array $s): int => (int)($s['offset_minutes'] ?? 0), $route['stops'])));
            $routeFare = array_sum(array_map(static fn (array $s): int => (int)($s['fare_kurus'] ?? 0), $route['stops']));
            $effectiveFare = $routeFare > 0 ? $routeFare : $fareKurus;
            $id = max(array_column($d['trips'] ?? [['id' => 0]], 'id')) + 1;
            $last = array_key_last($route['stops']);
            $dep = new DateTimeImmutable($departureAt);
            $d['trips'][] = [
                'id' => $id,
                'route_id' => $routeId,
                'bus_id' => $busId,
                'route_name' => $route['name'],
                'from_city_id' => $route['stops'][0]['city_id'],
                'to_city_id' => $route['stops'][$last]['city_id'],
                'from_city' => $route['stops'][0]['city'],
                'to_city' => $route['stops'][$last]['city'],
                'from_order' => 0,
                'to_order' => $last,
                'departure_at' => $dep->format('Y-m-d H:i:s'),
                'arrival_at' => $dep->modify('+' . $duration . ' minutes')->format('Y-m-d H:i:s'),
                'fare_kurus' => $effectiveFare,
                'layout' => $bus['layout'],
                'seat_count' => $bus['seat_count'],
                'bus_plate' => $bus['plate'],
                'status' => 'active',
            ];

            return $id;
        });
    }

    public function updateTrip(int $tripId, int $routeId, int $busId, string $departureAt, int $fareKurus): void
    {
        $this->store->update(static function (array &$d) use ($tripId, $routeId, $busId, $departureAt, $fareKurus): void {
            foreach ($d['tickets'] ?? [] as $ticket) {
                if ((int)$ticket['trip_id'] === $tripId && ($ticket['status'] ?? '') === 'active') {
                    throw new DomainException('Aktif bileti bulunan sefer düzenlenemez.');
                }
            }
            $route = null;
            foreach ($d['routes'] ?? [] as $item) {
                if ((int)$item['id'] === $routeId) {
                    $route = $item;
                    break;
                }
            }
            $bus = null;
            foreach ($d['buses'] ?? [] as $item) {
                if ((int)$item['id'] === $busId) {
                    $bus = $item;
                    break;
                }
            }
            if (!$route || !$bus) {
                throw new DomainException('Güzergâh veya otobüs bulunamadı.');
            }
            $duration = max(60, max(array_map(static fn (array $s): int => (int)($s['offset_minutes'] ?? 0), $route['stops'])));
            $routeFare = array_sum(array_map(static fn (array $s): int => (int)($s['fare_kurus'] ?? 0), $route['stops']));
            $effectiveFare = $routeFare > 0 ? $routeFare : $fareKurus;
            foreach ($d['trips'] ?? [] as &$trip) {
                if ((int)$trip['id'] === $tripId) {
                    $last = array_key_last($route['stops']);
                    $dep = new DateTimeImmutable($departureAt);
                    $trip['route_id'] = $routeId;
                    $trip['bus_id'] = $busId;
                    $trip['route_name'] = $route['name'];
                    $trip['from_city_id'] = $route['stops'][0]['city_id'];
                    $trip['to_city_id'] = $route['stops'][$last]['city_id'];
                    $trip['from_city'] = $route['stops'][0]['city'];
                    $trip['to_city'] = $route['stops'][$last]['city'];
                    $trip['from_order'] = 0;
                    $trip['to_order'] = $last;
                    $trip['layout'] = $bus['layout'];
                    $trip['seat_count'] = $bus['seat_count'];
                    $trip['bus_plate'] = $bus['plate'];
                    $trip['departure_at'] = $dep->format('Y-m-d H:i:s');
                    $trip['arrival_at'] = $dep->modify('+' . $duration . ' minutes')->format('Y-m-d H:i:s');
                    $trip['fare_kurus'] = $effectiveFare;
                    $trip['status'] = 'active';

                    return;
                }
            }
            throw new DomainException('Sefer bulunamadı.');
        });
    }

    public function cancelTrip(int $tripId): void
    {
        $this->store->update(static function (array &$d) use ($tripId): void {
            foreach ($d['tickets'] ?? [] as $ticket) {
                if ((int)$ticket['trip_id'] === $tripId && ($ticket['status'] ?? '') === 'active') {
                    throw new DomainException('Aktif bileti bulunan sefer kaldırılamaz. Önce yolcuların bilet işlemlerini tamamlayın.');
                }
            }
            foreach ($d['trips'] ?? [] as &$trip) {
                if ((int)$trip['id'] === $tripId) {
                    $trip['status'] = 'cancelled';

                    return;
                }
            }
            throw new DomainException('Sefer bulunamadı veya zaten kaldırılmış.');
        });
    }

    public function report(?string $startDate = null, ?string $endDate = null): array
    {
        $d = $this->store->read();
        $now = time();
        $activeTickets = array_filter($d['tickets'] ?? [], static fn (array $t): bool => ($t['status'] ?? '') === 'active');
        $cancelledTickets = array_filter($d['tickets'] ?? [], static fn (array $t): bool => ($t['status'] ?? '') === 'cancelled');
        $futureTrips = array_filter(
            $d['trips'] ?? [],
            static fn (array $trip): bool => ($trip['status'] ?? 'active') === 'active' && strtotime((string)$trip['departure_at']) > $now
        );

        return [
            'user_count' => count($d['users'] ?? []),
            'route_count' => count($d['routes'] ?? []),
            'trip_count' => count($futureTrips),
            'future_trip_count' => count($futureTrips),
            'total_ticket_count' => count($d['tickets'] ?? []),
            'ticket_count' => count($activeTickets),
            'active_ticket_count' => count($activeTickets),
            'cancelled_ticket_count' => count($cancelledTickets),
            'revenue_kurus' => array_sum(array_column($activeTickets, 'fare_kurus')),
            'refunded_kurus' => array_sum(array_column($cancelledTickets, 'refund_kurus')),
            'route_sales' => [],
            'trip_stats' => [],
            'start_date' => $startDate ?? '',
            'end_date' => $endDate ?? '',
        ];
    }
}
