<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;

interface ClockInterface
{
    public function now(): DateTimeImmutable;
}
