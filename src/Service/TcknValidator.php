<?php

declare(strict_types=1);

namespace App\Service;

final class TcknValidator
{
    public function isValid(string $value): bool
    {
        if (!preg_match('/^[1-9][0-9]{10}$/D', $value)) {
            return false;
        }
        $d = array_map('intval', str_split($value));
        $oddSum = $d[0] + $d[2] + $d[4] + $d[6] + $d[8];
        $evenSum = $d[1] + $d[3] + $d[5] + $d[7];
        $tenth = ((($oddSum * 7) - $evenSum) % 10 + 10) % 10;
        $eleventh = array_sum(array_slice($d, 0, 10)) % 10;

        return $d[9] === $tenth && $d[10] === $eleventh;
    }
}
