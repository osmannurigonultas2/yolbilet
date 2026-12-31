<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\CatalogRepositoryInterface;

final class CatalogService
{
    public function __construct(private CatalogRepositoryInterface $catalog)
    {
    }

    public function cities(): array
    {
        return $this->catalog->cities();
    }

    public function routes(): array
    {
        return $this->catalog->routes();
    }

    public function buses(): array
    {
        return $this->catalog->buses();
    }

    public function allBuses(): array
    {
        return $this->catalog->allBuses();
    }

    public function busTypes(): array
    {
        return $this->catalog->busTypes();
    }

    public function stops(int $routeId): array
    {
        return $this->catalog->routeStops($routeId);
    }
}
