<?php

declare(strict_types=1);

namespace App\Repository;

interface AdminRepositoryInterface
{
    public function createCity(string $name): int;

    public function updateCity(int $cityId, string $name): void;

    public function deleteCity(int $cityId): void;

    public function createRoute(string $name, array $stops): int;

    public function updateRoute(int $routeId, string $name, array $stops): void;

    public function createBusType(string $name, string $layout, int $seatCount): int;

    public function createBus(string $plate, string $layout, int $seatCount, ?int $busTypeId = null): int;

    public function updateBus(int $busId, string $plate, int $busTypeId, bool $isActive): void;

    public function toggleBusActive(int $busId, bool $isActive): void;

    public function createSevenTrips(int $routeId, int $busId, string $firstDeparture, int $fareKurus): array;

    public function createTrip(int $routeId, int $busId, string $departureAt, int $fareKurus): int;

    public function updateTrip(int $tripId, int $routeId, int $busId, string $departureAt, int $fareKurus): void;

    public function cancelTrip(int $tripId): void;

    public function report(?string $startDate = null, ?string $endDate = null): array;
}
