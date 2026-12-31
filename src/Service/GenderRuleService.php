<?php

declare(strict_types=1);

namespace App\Service;

use DomainException;

final class GenderRuleService
{
    /**
     * @param array<int, array<string, mixed>> $newPassengers
     * @param array<int, array<string, mixed>|list<array<string, mixed>>> $existingPassengers
     * @param array<int, list<int>> $seatAdjacency
     */
    public function assertAllowed(array $newPassengers, array $existingPassengers, array $seatAdjacency): void
    {
        foreach ($newPassengers as $p) {
            $seat = (int)$p['seat_number'];
            $pFrom = isset($p['from_stop']) ? (int)$p['from_stop'] : null;
            $pTo = isset($p['to_stop']) ? (int)$p['to_stop'] : null;
            $pOrder = $p['order_id'] ?? null;
            $pGender = (string)($p['gender'] ?? 'other');

            foreach ($seatAdjacency[$seat] ?? [] as $neighbor) {
                if (!isset($existingPassengers[$neighbor])) {
                    continue;
                }
                $neighborEntries = $existingPassengers[$neighbor];
                // Hem tek bilet dizisi hem de çoklu etap bilet listesi formatını destekle
                $tickets = isset($neighborEntries['gender']) ? [$neighborEntries] : $neighborEntries;

                foreach ($tickets as $existing) {
                    if (!is_array($existing) || !isset($existing['gender'])) {
                        continue;
                    }
                    $eFrom = isset($existing['from_stop']) ? (int)$existing['from_stop'] : null;
                    $eTo = isset($existing['to_stop']) ? (int)$existing['to_stop'] : null;

                    // Etap bilgisi mevcutsa yalnızca gerçekten çakışan etaplar için cinsiyet kontrolü uygula
                    if ($pFrom !== null && $pTo !== null && $eFrom !== null && $eTo !== null) {
                        if (!RouteSegment::overlaps($pFrom, $pTo, $eFrom, $eTo)) {
                            continue;
                        }
                    }

                    $eOrder = $existing['order_id'] ?? null;
                    $sameOrder = $pOrder !== null && $eOrder !== null && $pOrder === $eOrder;
                    if (!$sameOrder && (string)$existing['gender'] !== $pGender) {
                        throw new DomainException('Yan yana koltuklarda farklı cinsiyetten yolcular ayrı siparişlerde oturamaz.');
                    }
                }
            }
        }
    }
}
