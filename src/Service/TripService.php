<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\TripRepositoryInterface;

final class TripService
{
    public function __construct(private TripRepositoryInterface $trips, private CatalogService $catalog)
    {
    }
    public function search(int $fromCity, int $toCity, string $date): array
    {
        return $this->trips->search($fromCity, $toCity, $date);
    }
    public function find(int $id): ?array
    {
        return $this->trips->find($id);
    }
    public function upcoming(): array
    {
        return $this->trips->listUpcoming();
    }
    public function segmentFare(int $routeId, int $from, int $to): int
    {
        $stops = $this->catalog->stops($routeId);
        if ($from < 0 || $to <= $from || $to >= count($stops)) {
            throw new \DomainException('Güzergâh etap bilgisi geçersiz.');
        }$sum = 0;
        for ($i = $from;$i < $to;$i++) {
            $sum += (int)($stops[$i]['fare_kurus'] ?? 0);
        }return $sum;
    }
}
