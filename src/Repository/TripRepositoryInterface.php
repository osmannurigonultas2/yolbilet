<?php

declare(strict_types=1);

namespace App\Repository;

interface TripRepositoryInterface
{
    public function search(int $fromCity, int $toCity, string $date): array;
    public function find(int $id): ?array;
    public function listUpcoming(): array;
}
