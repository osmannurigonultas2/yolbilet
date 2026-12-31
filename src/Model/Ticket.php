<?php

declare(strict_types=1);

namespace App\Model;

final class Ticket
{
    public function __construct(public int $id, public string $pnr, public int $tripId, public int $seatNumber, public int $fromStop, public int $toStop, public int $fareKurus, public string $status = 'active')
    {
    }
}
