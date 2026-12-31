<?php

declare(strict_types=1);

namespace App\Repository\Json;

use App\Repository\TripRepositoryInterface;

final class JsonTripRepository implements TripRepositoryInterface
{
    public function __construct(private JsonStore $store)
    {
    }

    private function data(): array
    {
        return $this->store->read();
    }

    public function search(int $fromCity, int $toCity, string $date): array
    {
        $data = $this->data();
        $results = [];
        $now = time();
        foreach ($data['trips'] ?? [] as $trip) {
            if (($trip['status'] ?? 'active') !== 'active') {
                continue;
            }
            if (!str_starts_with((string)$trip['departure_at'], $date)) {
                continue;
            }
            if (strtotime((string)$trip['departure_at']) <= $now) {
                continue;
            }
            $route = null;
            foreach ($data['routes'] ?? [] as $r) {
                if ((int)$r['id'] === (int)$trip['route_id']) {
                    $route = $r;
                    break;
                }
            }
            if (!$route) {
                continue;
            }
            $from = null;
            $to = null;
            foreach ($route['stops'] as $i => $stop) {
                if ((int)$stop['city_id'] === $fromCity) {
                    $from = $i;
                }
                if ((int)$stop['city_id'] === $toCity) {
                    $to = $i;
                }
            }
            if ($from === null || $to === null || $from >= $to) {
                continue;
            }
            $fare = 0;
            for ($i = $from; $i < $to; $i++) {
                $fare += (int)($route['stops'][$i]['fare_kurus'] ?? 0);
            }
            $trip['from_city'] = $route['stops'][$from]['city'];
            $trip['to_city'] = $route['stops'][$to]['city'];
            $trip['from_order'] = $from;
            $trip['to_order'] = $to;
            $trip['fare_kurus'] = $fare;
            $results[] = $trip;
        }

        return $results;
    }

    public function find(int $id): ?array
    {
        foreach ($this->data()['trips'] ?? [] as $trip) {
            if ((int)$trip['id'] === $id) {
                return $trip;
            }
        }

        return null;
    }

    public function listUpcoming(): array
    {
        $data = $this->data();
        $tickets = $data['tickets'] ?? [];
        $now = time();
        $trips = array_values(array_filter(
            $data['trips'] ?? [],
            static fn (array $trip): bool => ($trip['status'] ?? 'active') === 'active' && strtotime((string)$trip['departure_at']) > $now
        ));
        foreach ($trips as &$trip) {
            $sold = array_values(array_filter(
                $tickets,
                static fn (array $ticket): bool => (int)$ticket['trip_id'] === (int)$trip['id'] && ($ticket['status'] ?? '') === 'active'
            ));
            $trip['ticket_count'] = count($sold);
            $trip['revenue_kurus'] = array_sum(array_column($sold, 'fare_kurus'));
            $trip['occupancy_percent'] = !empty($trip['seat_count']) ? (int)round(count($sold) * 100 / $trip['seat_count']) : 0;
        }
        unset($trip);

        return $trips;
    }
}
