<?php

declare(strict_types=1);

namespace App\Repository;

interface CatalogRepositoryInterface
{
    public function cities(): array;

    public function routeStops(int $routeId): array;

    public function routes(): array;

    public function buses(): array;

    public function allBuses(): array;

    public function busTypes(): array;
}
