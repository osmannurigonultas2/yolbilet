<?php

declare(strict_types=1);

namespace App\Model;

final class Passenger
{
    public function __construct(public string $identityNumber, public string $fullName, public string $gender)
    {
    }
}
