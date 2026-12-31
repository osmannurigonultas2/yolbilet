<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\ClockInterface;
use App\Repository\TicketRepositoryInterface;
use App\Repository\TripRepositoryInterface;
use DomainException;

final class TicketService
{
    public function __construct(private TicketRepositoryInterface $tickets, private TripRepositoryInterface $trips, private TcknValidator $tckn, private IdentityMasker $masker, private RefundPolicyInterface $refund, private ClockInterface $clock)
    {
    }
    public function lookup(string $pnr, string $identity): array
    {
        if (!$this->tckn->isValid($identity)) {
            throw new DomainException('T.C. Kimlik numarası geçerli değil.');
        }$ticket = $this->tickets->findByPnrAndIdentity(strtoupper(trim($pnr)), $identity);
        if (!$ticket) {
            throw new DomainException('PNR ve T.C. Kimlik bilgileri eşleşmedi.');
        }$ticket['masked_identity'] = $this->masker->mask($identity);
        return $ticket;
    }
    public function myTickets(int $userId): array
    {
        if ($userId < 1) {
            throw new DomainException('Biletlerinizi görmek için giriş yapın.');
        }
        $tickets = $this->tickets->findByUser($userId);
        foreach ($tickets as &$ticket) {
            $ticket['masked_identity'] = $this->masker->mask((string)$ticket['identity_number']);
            unset($ticket['identity_number']);
        }
        return $tickets;
    }    public function cancelMyTicket(int $ticketId, int $userId): array
    {
        $ticket = $this->tickets->findByIdForUser($ticketId, $userId);
        if (!$ticket) {
            throw new DomainException('Bu bilet hesabınızda bulunamadı.');
        }
        if (($ticket['status'] ?? '') !== 'active') {
            throw new DomainException('Bu bilet zaten iptal edilmiş.');
        }
        $trip = $this->trips->find((int)$ticket['trip_id']);
        if (!$trip) {
            throw new DomainException('Sefer bulunamadı.');
        }
        $refund = $this->refund->refundKurus((int)$ticket['fare_kurus'], new \DateTimeImmutable($trip['departure_at']), $this->clock->now());
        $this->tickets->cancel((int)$ticket['id'], $refund);
        $ticket['route_name'] = $trip['route_name'] ?? '';
        $ticket['masked_identity'] = $this->masker->mask((string)$ticket['identity_number']);
        unset($ticket['identity_number']);
        return ['ticket' => $ticket,'refund_kurus' => $refund];
    }    public function cancel(string $pnr, string $identity): array
    {
        $ticket = $this->lookup($pnr, $identity);
        $trip = $this->trips->find((int)$ticket['trip_id']);
        if (!$trip) {
            throw new DomainException('Sefer bulunamadı.');
        }$amount = $this->refund->refundKurus((int)$ticket['fare_kurus'], new \DateTimeImmutable($trip['departure_at']), $this->clock->now());
        $this->tickets->cancel((int)$ticket['id'], $amount);
        return ['ticket' => $ticket,'refund_kurus' => $amount];
    }
}
