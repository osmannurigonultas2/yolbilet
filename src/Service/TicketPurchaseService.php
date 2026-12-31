<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\TicketRepositoryInterface;
use DomainException;

final class TicketPurchaseService
{
    public function __construct(
        private TicketRepositoryInterface $tickets,
        private CatalogService $catalog,
        private SeatInventoryService $inventory,
        private TcknValidator $tckn,
        private SeatLimitService $limit,
        private GenderRuleService $genderRules,
        private PnrGenerator $pnr
    ) {
    }

    public function purchase(array $trip, array $input, string $sessionId, ?int $userId): array
    {
        $tripId = (int)$trip['id'];
        $seats = array_values(array_unique(array_map('intval', $input['seat_number'] ?? [])));
        $this->limit->assertCount(count($seats));

        $from = (int)($input['from_stop'] ?? 0);
        $to = (int)($input['to_stop'] ?? 1);
        if ($from < 0 || $to <= $from) {
            throw new DomainException('Yolculuk etapları geçersiz.');
        }

        $fare = $this->segmentFare((int)$trip['route_id'], $from, $to);
        if ($fare < 1) {
            throw new DomainException('Bu güzergâh etabı için geçerli ücret tanımlanmamış.');
        }

        $rows = [];
        foreach ($seats as $i => $seat) {
            $identity = (string)preg_replace('/\D/', '', (string)($input['identity_number'][$i] ?? ''));
            if (!$this->tckn->isValid($identity)) {
                throw new DomainException('T.C. Kimlik numarası geçerli değil.');
            }
            $name = trim((string)($input['full_name'][$i] ?? ''));
            if (mb_strlen($name) < 3) {
                throw new DomainException('Yolcu ad soyad bilgisi en az 3 karakter olmalıdır.');
            }
            $gender = (string)($input['gender'][$i] ?? 'other');
            if (!in_array($gender, ['female', 'male', 'other'], true)) {
                throw new DomainException('Cinsiyet seçimi geçersiz.');
            }
            if (!$this->inventory->isOwnedLock($tripId, $seat, $from, $to, $sessionId)) {
                throw new DomainException('Koltuk kilidiniz sona ermiş veya koltuk artık müsait değil.');
            }
            $rows[] = [
                'seat_number' => $seat,
                'from_stop' => $from,
                'to_stop' => $to,
                'identity_number' => $identity,
                'full_name' => $name,
                'gender' => $gender,
                'fare_kurus' => $fare,
                'pnr' => $this->pnr->generate(),
            ];
        }

        $adjacency = $this->seatAdjacency((string)$trip['layout'], (int)$trip['seat_count']);
        $existing = [];
        foreach ($this->inventory->tickets($tripId) as $ticket) {
            $existing[(int)$ticket['seat_number']][] = $ticket;
        }
        $this->genderRules->assertAllowed($rows, $existing, $adjacency);

        $cardLast4 = $this->validateSimulatedCard($input);

        return $this->tickets->createOrder([
            'trip_id' => $tripId,
            'user_id' => $userId,
            'total_kurus' => $fare * count($rows),
            'card_last4' => $cardLast4,
            'session_id' => $sessionId,
        ], $rows);
    }

    private function validateSimulatedCard(array $input): string
    {
        $holder = trim((string)($input['card_holder'] ?? ''));
        if ($holder !== '' && mb_strlen($holder) < 3) {
            throw new DomainException('Kart üzerindeki ad soyad en az 3 karakter olmalıdır.');
        }

        $card = (string)preg_replace('/\D/', '', (string)($input['card_number'] ?? ''));
        if (strlen($card) !== 16) {
            throw new DomainException('Simüle ödeme için 16 haneli geçerli bir test kart numarası girin.');
        }

        $expiry = trim((string)($input['card_expiry'] ?? ''));
        if ($expiry !== '') {
            if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $expiry, $m)) {
                throw new DomainException('Son kullanma tarihini AA/YY biçiminde girin (ör. 12/28).');
            }
            $expYear = 2000 + (int)$m[2];
            $expMonth = (int)$m[1];
            $curYear = (int)date('Y');
            $curMonth = (int)date('n');
            if ($expYear < $curYear || ($expYear === $curYear && $expMonth < $curMonth)) {
                throw new DomainException('Kartın son kullanma tarihi geçmiş görünüyor.');
            }
        }

        $cvv = (string)preg_replace('/\D/', '', (string)($input['card_cvv'] ?? ''));
        if ($cvv !== '' && (strlen($cvv) < 3 || strlen($cvv) > 4)) {
            throw new DomainException('Güvenlik kodu (CVV) 3 veya 4 haneli olmalıdır.');
        }

        return substr($card, -4);
    }

    private function segmentFare(int $routeId, int $from, int $to): int
    {
        $stops = $this->catalog->stops($routeId);
        if ($from < 0 || $to >= count($stops) || $to <= $from) {
            throw new DomainException('Güzergâh etap bilgisi geçersiz.');
        }
        $sum = 0;
        for ($i = $from; $i < $to; $i++) {
            $sum += (int)($stops[$i]['fare_kurus'] ?? 0);
        }

        return $sum;
    }

    /**
     * @return array<int, list<int>>
     */
    private function seatAdjacency(string $layout, int $seatCount): array
    {
        $rowSize = $layout === '2+1' ? 3 : 4;
        $pairs = $layout === '2+1' ? [[1, 2]] : [[1, 2], [3, 4]];
        $map = [];
        for ($base = 0; $base < $seatCount; $base += $rowSize) {
            foreach ($pairs as [$a, $b]) {
                if ($base + $a <= $seatCount && $base + $b <= $seatCount) {
                    $map[$base + $a] = [$base + $b];
                    $map[$base + $b] = [$base + $a];
                }
            }
        }

        return $map;
    }
}
