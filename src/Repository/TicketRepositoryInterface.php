<?php

declare(strict_types=1);

namespace App\Repository;

interface TicketRepositoryInterface
{
    public function findByPnrAndIdentity(string $pnr, string $identityNumber): ?array;
    public function findByTrip(int $tripId): array;
    public function findByUser(int $userId): array;
    public function findByIdForUser(int $ticketId, int $userId): ?array;
    public function createOrder(array $order, array $passengersAndSeats): array;
    public function cancel(int $ticketId, int $refundKurus): void;
}
