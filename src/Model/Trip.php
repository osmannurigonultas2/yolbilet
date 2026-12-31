<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

final class Trip
{
    public function __construct(public int $id, public int $routeId, public int $busId, public DateTimeImmutable $departureAt, public int $fareKurus)
    {
    }
}
