<?php

declare(strict_types=1);

namespace App\Service;

final class RouteSegment
{
    public static function overlaps(int $aFrom, int $aTo, int $bFrom, int $bTo): bool
    {
        return $aFrom < $bTo && $bFrom < $aTo;
    }
}
