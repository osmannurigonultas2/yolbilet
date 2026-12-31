<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\AdminRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;

final class AdminService
{
    public function __construct(
        private AdminRepositoryInterface $admin,
        private CatalogService $catalog,
        private TripService $trips,
        private TripBatchService $batch
    ) {
    }

    public function dashboard(?string $startDate = null, ?string $endDate = null): array
    {
        $validStart = ($startDate !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) ? $startDate : null;
        $validEnd = ($endDate !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) ? $endDate : null;
        if ($validStart !== null && $validEnd !== null && $validStart > $validEnd) {
            [$validStart, $validEnd] = [$validEnd, $validStart];
        }

        $cities = $this->catalog->cities();
        $routes = $this->catalog->routes();
        foreach ($routes as &$route) {
            $route['stops'] = $this->catalog->stops((int)$route['id']);
        }
        unset($route);

        return [
            'report' => $this->admin->report($validStart, $validEnd),
            'trips' => $this->trips->upcoming(),
            'cities' => $cities,
            'routes' => $routes,
            'buses' => $this->catalog->buses(),
            'all_buses' => $this->catalog->allBuses(),
            'bus_types' => $this->catalog->busTypes(),
        ];
    }

    public function createCity(string $name): int
    {
        $name = trim($name);
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            throw new DomainException('Şehir adı 2 ile 80 karakter arasında olmalıdır.');
        }

        return $this->admin->createCity($name);
    }

    public function updateCity(int $cityId, string $name): void
    {
        $name = trim($name);
        if ($cityId < 1 || mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            throw new DomainException('Geçerli bir şehir ve ad girin.');
        }
        $this->admin->updateCity($cityId, $name);
    }

    public function deleteCity(int $cityId): void
    {
        if ($cityId < 1) {
            throw new DomainException('Geçersiz şehir seçimi.');
        }
        $this->admin->deleteCity($cityId);
    }

    /**
     * @param array<int, mixed> $cityIds
     * @param array<int, mixed> $segmentFaresTl
     * @param array<int, mixed> $offsetsMinutes
     */
    public function createRoute(string $name, array $cityIds, array $segmentFaresTl = [], array $offsetsMinutes = []): int
    {
        $stops = $this->buildValidatedStops($name, $cityIds, $segmentFaresTl, $offsetsMinutes);

        return $this->admin->createRoute(trim($name), $stops);
    }

    /**
     * @param array<int, mixed> $cityIds
     * @param array<int, mixed> $segmentFaresTl
     * @param array<int, mixed> $offsetsMinutes
     */
    public function updateRoute(int $routeId, string $name, array $cityIds, array $segmentFaresTl = [], array $offsetsMinutes = []): void
    {
        if ($routeId < 1) {
            throw new DomainException('Güzergâh seçimi geçersiz.');
        }
        $stops = $this->buildValidatedStops($name, $cityIds, $segmentFaresTl, $offsetsMinutes);
        $this->admin->updateRoute($routeId, trim($name), $stops);
    }

    public function createBusType(string $name, string $layout, int $seatCount): int
    {
        $name = trim($name);
        if (mb_strlen($name) < 3 || !in_array($layout, ['2+1', '2+2'], true) || $seatCount < 12 || $seatCount > 60) {
            throw new DomainException('Koltuk planı adı (en az 3 karakter), düzen (2+1/2+2) ve 12–60 arası koltuk sayısı girin.');
        }

        return $this->admin->createBusType($name, $layout, $seatCount);
    }

    public function createBus(string $plate, string $layout, ?int $busTypeId = null): int
    {
        $plate = strtoupper(trim($plate));
        $seats = $layout === '2+1' ? 27 : ($layout === '2+2' ? 40 : 0);
        if ($busTypeId !== null && $busTypeId > 0) {
            $type = null;
            foreach ($this->catalog->busTypes() as $bt) {
                if ((int)$bt['id'] === $busTypeId) {
                    $type = $bt;
                    break;
                }
            }
            if (!$type) {
                throw new DomainException('Geçersiz koltuk planı seçimi.');
            }
            $layout = (string)$type['layout'];
            $seats = (int)$type['seat_count'];
        }
        if (mb_strlen($plate) < 5 || $seats < 1) {
            throw new DomainException('Geçerli plaka ve koltuk düzeni girin.');
        }

        return $this->admin->createBus($plate, $layout, $seats, $busTypeId);
    }

    public function updateBus(int $busId, string $plate, int $busTypeId, bool $isActive): void
    {
        $plate = strtoupper(trim($plate));
        if ($busId < 1 || mb_strlen($plate) < 5 || $busTypeId < 1) {
            throw new DomainException('Geçerli otobüs, plaka ve koltuk planı bilgisi girin.');
        }
        $this->admin->updateBus($busId, $plate, $busTypeId, $isActive);
    }

    public function toggleBusActive(int $busId, bool $isActive): void
    {
        if ($busId < 1) {
            throw new DomainException('Geçersiz otobüs seçimi.');
        }
        $this->admin->toggleBusActive($busId, $isActive);
    }

    public function cancelTrip(int $tripId): void
    {
        if ($tripId < 1) {
            throw new DomainException('Sefer seçimi geçersiz.');
        }
        $this->admin->cancelTrip($tripId);
    }

    public function saveTrip(int $tripId, int $routeId, int $busId, string $rawDeparture, int $fareKurus = 0): void
    {
        $tz = new DateTimeZone('Europe/Istanbul');
        $departure = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $rawDeparture, $tz);
        if (!$departure || $departure <= new DateTimeImmutable('now', $tz) || $routeId < 1 || $busId < 1) {
            throw new DomainException('Gelecek bir kalkış zamanı, güzergâh ve otobüs seçin.');
        }

        $routeFare = $this->resolveRouteTotalFare($routeId, $fareKurus);
        $busIds = array_map('intval', array_column($this->catalog->buses(), 'id'));
        if (!in_array($busId, $busIds, true)) {
            throw new DomainException('Seçilen otobüs aktif değil veya bulunamadı.');
        }

        if ($tripId > 0) {
            $this->admin->updateTrip($tripId, $routeId, $busId, $departure->format('Y-m-d H:i:s'), $routeFare);
        } else {
            $this->admin->createTrip($routeId, $busId, $departure->format('Y-m-d H:i:s'), $routeFare);
        }
    }

    public function createSevenTrips(int $routeId, int $busId, string $start, int $fareKurus = 0): void
    {
        $tz = new DateTimeZone('Europe/Istanbul');
        $first = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $start, $tz);
        if (!$first || $first <= new DateTimeImmutable('now', $tz) || $routeId < 1 || $busId < 1) {
            throw new DomainException('Gelecek bir kalkış zamanı, güzergâh ve otobüs seçin.');
        }
        $routeFare = $this->resolveRouteTotalFare($routeId, $fareKurus);
        $busIds = array_map('intval', array_column($this->catalog->buses(), 'id'));
        if (!in_array($busId, $busIds, true)) {
            throw new DomainException('Seçilen otobüs aktif değil veya bulunamadı.');
        }
        $dates = $this->batch->nextSevenDates($first);
        $this->admin->createSevenTrips($routeId, $busId, $dates[0]->format('Y-m-d H:i:s'), $routeFare);
    }

    private function resolveRouteTotalFare(int $routeId, int $fallbackKurus): int
    {
        foreach ($this->catalog->routes() as $route) {
            if ((int)$route['id'] === $routeId) {
                $total = (int)($route['total_fare_kurus'] ?? 0);
                if ($total > 0) {
                    return $total;
                }
                if ($fallbackKurus > 0) {
                    return $fallbackKurus;
                }
                throw new DomainException('Bu güzergâh için etap ücreti tanımlanmamış.');
            }
        }
        throw new DomainException('Güzergâh seçimi geçersiz.');
    }

    /**
     * @param array<int, mixed> $cityIds
     * @param array<int, mixed> $segmentFaresTl
     * @param array<int, mixed> $offsetsMinutes
     * @return list<array<string, mixed>>
     */
    private function buildValidatedStops(string $name, array $cityIds, array $segmentFaresTl, array $offsetsMinutes): array
    {
        $name = trim($name);
        $cleanIds = array_values(array_map('intval', $cityIds));
        if (mb_strlen($name) < 3 || count($cleanIds) < 2 || count(array_unique($cleanIds)) !== count($cleanIds)) {
            throw new DomainException('Güzergâh için ad (en az 3 karakter) ve en az 2 benzersiz durak girin.');
        }

        $cityMap = [];
        foreach ($this->catalog->cities() as $city) {
            $cityMap[(int)$city['id']] = (string)$city['name'];
        }

        $stops = [];
        $lastIdx = count($cleanIds) - 1;
        $prevOffset = -1;

        foreach ($cleanIds as $idx => $cid) {
            if (!isset($cityMap[$cid])) {
                throw new DomainException('Durak listesinde geçersiz şehir var.');
            }
            $isLast = ($idx === $lastIdx);
            $fareKurus = $isLast ? 0 : (int)round((float)($segmentFaresTl[$idx] ?? 0) * 100);
            if (!$isLast && $fareKurus < 100) {
                throw new DomainException('Son durak dışındaki her etap için en az 1 ₺ ücret girin.');
            }

            if ($idx === 0) {
                $offset = 0;
            } else {
                $rawOffset = isset($offsetsMinutes[$idx]) && $offsetsMinutes[$idx] !== '' ? (int)$offsetsMinutes[$idx] : ($prevOffset + 240);
                if ($rawOffset <= $prevOffset) {
                    throw new DomainException('Durak varış dakikaları artan sırada olmalıdır.');
                }
                $offset = $rawOffset;
            }
            $prevOffset = $offset;

            $stops[] = [
                'city_id' => $cid,
                'city' => $cityMap[$cid],
                'order' => $idx,
                'offset_minutes' => $offset,
                'fare_kurus' => $fareKurus,
            ];
        }

        return $stops;
    }
}
