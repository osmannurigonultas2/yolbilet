<?php

declare(strict_types=1);

namespace App\Service;

final class PnrGenerator
{
    public function generate(): string
    {
        return strtoupper(bin2hex(random_bytes(4)));
    }
}
