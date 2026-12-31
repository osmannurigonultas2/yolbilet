<?php

declare(strict_types=1);

namespace App\Repository\Json;

use App\Repository\CatalogRepositoryInterface;

final class JsonCatalogRepository implements CatalogRepositoryInterface
{
    public function __construct(private JsonStore $store)
    {
    }

    public function cities(): array
    {
        $cities = $this->store->read()['cities'] ?? [];
        usort($cities, static fn (array $a, array $b): int => strcmp((string)$a['name'], (string)$b['name']));

        return $cities;
    }

    public function routeStops(int $routeId): array
    {
        foreach ($this->store->read()['routes'] ?? [] as $route) {
            if ((int)$route['id'] === $routeId) {
                return $route['stops'] ?? [];
            }
        }

        return [];
    }

    public function routes(): array
    {
        $routes = $this->store->read()['routes'] ?? [];
        $result = [];
        foreach ($routes as $r) {
            $stops = $r['stops'] ?? [];
            $totalFare = array_sum(array_map(static fn (array $s): int => (int)($s['fare_kurus'] ?? 0), $stops));
            $maxOffset = $stops !== [] ? max(array_map(static fn (array $s): int => (int)($s['offset_minutes'] ?? 0), $stops)) : 0;
            $result[] = [
                'id' => (int)$r['id'],
                'name' => (string)$r['name'],
                'total_fare_kurus' => $totalFare,
                'duration_minutes' => $maxOffset,
                'stop_count' => count($stops),
            ];
        }

        return $result;
    }

    public function buses(): array
    {
        return array_values(array_filter(
            $this->allBuses(),
            static fn (array $b): bool => (int)($b['is_active'] ?? 1) === 1
        ));
    }

    public function allBuses(): array
    {
        $buses = $this->store->read()['buses'] ?? [];
        foreach ($buses as &$bus) {
            $bus['is_active'] = (int)($bus['is_active'] ?? 1);
            $bus['bus_type_id'] = (int)($bus['bus_type_id'] ?? (($bus['layout'] ?? '2+1') === '2+1' ? 1 : 2));
            $bus['type_name'] = $bus['type_name'] ?? ('Standart ' . ($bus['layout'] ?? '2+1'));
        }
        unset($bus);

        return $buses;
    }

    public function busTypes(): array
    {
        return $this->store->read()['bus_types'] ?? [
            ['id' => 1, 'name' => 'Standart 2+1', 'layout' => '2+1', 'seat_count' => 27],
            ['id' => 2, 'name' => 'Standart 2+2', 'layout' => '2+2', 'seat_count' => 40],
        ];
    }
}
