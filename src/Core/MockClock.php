<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;

final class MockClock implements ClockInterface
{
    public function __construct(private DateTimeImmutable $time)
    {
    }

    public function now(): DateTimeImmutable
    {
        return $this->time;
    }

    public function advanceSeconds(int $seconds): void
    {
        $this->time = $this->time->modify(($seconds >= 0 ? '+' : '') . $seconds . ' seconds');
    }
}
