<?php

declare(strict_types=1);

namespace App\Model;

final class Bus
{
    public function __construct(public int $id, public string $plate, public string $layout, public int $seatCount)
    {
    }
}
