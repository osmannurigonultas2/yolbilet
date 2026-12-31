<?php

declare(strict_types=1);

namespace App\Repository\Json;

use App\Repository\TicketRepositoryInterface;
use DomainException;

final class JsonTicketRepository implements TicketRepositoryInterface
{
    public function __construct(private JsonStore $store)
    {
    }

    public function findByPnrAndIdentity(string $pnr, string $identityNumber): ?array
    {
        $data = $this->store->read();
        foreach ($data['tickets'] ?? [] as $ticket) {
            if (hash_equals((string)$ticket['pnr'], $pnr) && hash_equals((string)$ticket['identity_number'], $identityNumber)) {
                return $this->enrichStopNames($ticket, $data);
            }
        }

        return null;
    }

    public function findByTrip(int $tripId): array
    {
        return array_values(array_filter(
            $this->store->read()['tickets'] ?? [],
            static fn (array $t): bool => (int)$t['trip_id'] === $tripId && ($t['status'] ?? '') === 'active'
        ));
    }

    public function findByUser(int $userId): array
    {
        $data = $this->store->read();
        $orders = [];
        foreach ($data['orders'] ?? [] as $order) {
            if ((int)($order['user_id'] ?? 0) === $userId) {
                $orders[(int)$order['id']] = $order;
            }
        }
        $trips = [];
        foreach ($data['trips'] ?? [] as $trip) {
            $trips[(int)$trip['id']] = $trip;
        }
        $routes = [];
        foreach ($data['routes'] ?? [] as $route) {
            $routes[(int)$route['id']] = $route;
        }
        $result = [];
        foreach ($data['tickets'] ?? [] as $ticket) {
            if (isset($orders[(int)($ticket['order_id'] ?? 0)])) {
                $trip = $trips[(int)$ticket['trip_id']] ?? [];
                $route = $routes[(int)($trip['route_id'] ?? 0)] ?? [];
                $ticket['departure_at'] = $trip['departure_at'] ?? '';
                $ticket['route_name'] = $route['name'] ?? ($trip['route_name'] ?? '');
                $result[] = $this->enrichStopNames($ticket, $data);
            }
        }

        return $result;
    }

    public function findByIdForUser(int $ticketId, int $userId): ?array
    {
        foreach ($this->findByUser($userId) as $ticket) {
            if ((int)$ticket['id'] === $ticketId) {
                return $ticket;
            }
        }

        return null;
    }

    public function createOrder(array $order, array $passengersAndSeats): array
    {
        return $this->store->update(static function (array &$data) use ($order, $passengersAndSeats): array {
            foreach ($passengersAndSeats as $row) {
                foreach ($data['tickets'] ?? [] as $existing) {
                    if (
                        ($existing['status'] ?? '') === 'active'
                        && (int)$existing['trip_id'] === (int)$order['trip_id']
                        && (int)$existing['seat_number'] === (int)$row['seat_number']
                        && (int)$row['from_stop'] < (int)$existing['to_stop']
                        && (int)$existing['from_stop'] < (int)$row['to_stop']
                    ) {
                        throw new DomainException('Seçilen koltuk bu etapta artık müsait değil.');
                    }
                }
            }
            $orderId = count($data['orders'] ?? []) + 1;
            $data['orders'][] = [
                'id' => $orderId,
                'user_id' => $order['user_id'] ?? null,
                'payment_status' => 'simulated',
                'total_kurus' => $order['total_kurus'],
                'card_last4' => $order['card_last4'],
            ];
            $created = [];
            foreach ($passengersAndSeats as $row) {
                $ticket = $row + $order + ['order_id' => $orderId, 'id' => count($data['tickets'] ?? []) + 1, 'status' => 'active'];
                $data['tickets'][] = $ticket;
                $created[] = $ticket;
            }
            $data['seat_locks'] = array_values(array_filter(
                $data['seat_locks'] ?? [],
                static fn (array $l): bool => !(
                    $l['session_id'] === ($order['session_id'] ?? '')
                    && (int)$l['trip_id'] === (int)$order['trip_id']
                    && in_array((int)$l['seat_number'], array_column($passengersAndSeats, 'seat_number'), true)
                )
            ));

            return $created;
        });
    }

    public function cancel(int $ticketId, int $refundKurus): void
    {
        $this->store->update(static function (array &$data) use ($ticketId, $refundKurus): void {
            $orderId = null;
            $found = false;
            foreach ($data['tickets'] as &$ticket) {
                if ((int)$ticket['id'] === $ticketId) {
                    if (($ticket['status'] ?? '') !== 'active') {
                        throw new DomainException('Bilet zaten iptal edilmiş veya bulunamadı.');
                    }
                    $ticket['status'] = 'cancelled';
                    $ticket['refund_kurus'] = $refundKurus;
                    $orderId = (int)($ticket['order_id'] ?? 0);
                    $found = true;
                }
            }
            unset($ticket);
            if (!$found) {
                throw new DomainException('Bilet zaten iptal edilmiş veya bulunamadı.');
            }
            if ($orderId > 0) {
                $remaining = count(array_filter(
                    $data['tickets'] ?? [],
                    static fn (array $t): bool => (int)($t['order_id'] ?? 0) === $orderId && ($t['status'] ?? '') === 'active'
                ));
                if ($remaining === 0) {
                    foreach ($data['orders'] ?? [] as &$order) {
                        if ((int)$order['id'] === $orderId) {
                            $order['payment_status'] = 'refunded';
                        }
                    }
                    unset($order);
                }
            }
        });
    }

    private function enrichStopNames(array $ticket, array $data): array
    {
        $trip = null;
        foreach ($data['trips'] ?? [] as $t) {
            if ((int)$t['id'] === (int)$ticket['trip_id']) {
                $trip = $t;
                break;
            }
        }
        if ($trip) {
            $ticket['departure_at'] = $ticket['departure_at'] ?? ($trip['departure_at'] ?? '');
            foreach ($data['routes'] ?? [] as $route) {
                if ((int)$route['id'] === (int)($trip['route_id'] ?? 0)) {
                    $ticket['route_name'] = $ticket['route_name'] ?? $route['name'];
                    $stops = $route['stops'] ?? [];
                    $ticket['from_city'] = $stops[(int)$ticket['from_stop']]['city'] ?? null;
                    $ticket['to_city'] = $stops[(int)$ticket['to_stop']]['city'] ?? null;
                    break;
                }
            }
        }

        return $ticket;
    }
}
