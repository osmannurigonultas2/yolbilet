<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;
use App\Service\CatalogService;
use App\Service\SeatInventoryService;
use App\Service\TicketPurchaseService;
use App\Service\TripService;
use DomainException;

final class TripController
{
    public function __construct(
        private View $view,
        private TripService $trips,
        private CatalogService $catalog,
        private SeatInventoryService $inventory,
        private TicketPurchaseService $purchase
    ) {
    }

    public function register(Router $router): void
    {
        $router->add('GET', '/trips', fn () => $this->search());
        $router->add('GET', '/trips/{id}/seats', fn (array $p) => $this->seatPage((int)$p['id']));
        $router->add('GET', '/api/trips/{id}/seats', fn (array $p) => $this->seatJson((int)$p['id']));
        $router->add('POST', '/api/trips/{id}/locks', fn (array $p) => $this->lock((int)$p['id']));
        $router->add('POST', '/api/trips/{id}/locks/release', fn (array $p) => $this->release((int)$p['id']));
        $router->add('GET', '/trips/{id}/checkout', fn (array $p) => $this->checkoutPage((int)$p['id']));
        $router->add('POST', '/trips/{id}/checkout', fn (array $p) => $this->checkout((int)$p['id']));
    }

    private function search(): void
    {
        $from = (int)($_GET['from'] ?? 0);
        $to = (int)($_GET['to'] ?? 0);
        $date = (string)($_GET['date'] ?? date('Y-m-d'));
        $searchError = null;

        if ($from > 0 && $to > 0 && $from === $to) {
            $searchError = 'Kalkış ve varış şehri aynı olamaz. Lütfen farklı iki şehir seçin.';
        } elseif (($from > 0 || $to > 0) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $searchError = 'Lütfen geçerli bir yolculuk tarihi seçin.';
        }

        $valid = $searchError === null && $from > 0 && $to > 0 && $from !== $to && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);
        $trips = $valid ? $this->trips->search($from, $to, $date) : [];
        $sid = session_id();
        foreach ($trips as &$trip) {
            $map = $this->inventory->map((int)$trip['id'], (int)$trip['seat_count'], (int)$trip['from_order'], (int)$trip['to_order'], $sid);
            $trip['available_seats'] = count(array_filter($map['seats'], static fn (array $seat): bool => $seat['status'] === 'available'));
            $trip['duration_minutes'] = max(0, (int)((strtotime((string)$trip['arrival_at']) - strtotime((string)$trip['departure_at'])) / 60));
        }
        unset($trip);

        $this->view->render('trips/index', [
            'title' => 'Sefer arama',
            'trips' => $trips,
            'cities' => $this->catalog->cities(),
            'searched' => (bool)$valid,
            'search_error' => $searchError,
        ]);
    }

    private function seatPage(int $id): void
    {
        $trip = $this->trip($id);
        $stops = $this->catalog->stops((int)$trip['route_id']);
        $maxOrder = max(1, count($stops) - 1);
        $from = isset($_GET['from_stop']) ? (int)$_GET['from_stop'] : 0;
        $to = isset($_GET['to_stop']) ? (int)$_GET['to_stop'] : $maxOrder;
        if ($from < 0 || $to <= $from || $to >= count($stops)) {
            $from = 0;
            $to = $maxOrder;
        }
        $fromCity = $stops[$from]['city'] ?? $trip['route_name'];
        $toCity = $stops[$to]['city'] ?? '';

        $this->view->render('trips/seats', [
            'title' => 'Koltuk seçimi',
            'trip' => $trip,
            'stops' => $stops,
            'from_stop' => $from,
            'to_stop' => $to,
            'from_city' => $fromCity,
            'to_city' => $toCity,
            'fare_kurus' => $this->trips->segmentFare((int)$trip['route_id'], $from, $to),
        ]);
    }

    private function seatJson(int $id): void
    {
        $sid = session_id();
        // Polling isteklerinde oturum kilidini derhâl serbest bırak
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $trip = $this->trip($id);
        $stops = $this->catalog->stops((int)$trip['route_id']);
        $from = (int)($_GET['from_stop'] ?? 0);
        $to = (int)($_GET['to_stop'] ?? max(1, count($stops) - 1));
        $fare = $this->trips->segmentFare((int)$trip['route_id'], $from, $to);
        $result = $this->inventory->map($id, (int)$trip['seat_count'], $from, $to, $sid, $stops);
        $result['fare_kurus'] = $fare;
        $result['fare_formatted'] = money($fare);
        $result['from_stop'] = $from;
        $result['to_stop'] = $to;
        $result['from_city'] = $stops[$from]['city'] ?? '';
        $result['to_city'] = $stops[$to]['city'] ?? '';

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }

    private function lock(int $id): void
    {
        $trip = $this->trip($id);
        $sid = session_id();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        try {
            $result = $this->inventory->lock(
                $id,
                (int)($_POST['seat_number'] ?? 0),
                (int)$trip['seat_count'],
                (int)($_POST['from_stop'] ?? 0),
                (int)($_POST['to_stop'] ?? 1),
                $sid
            );
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => true] + $result, JSON_UNESCAPED_UNICODE);
        } catch (DomainException $e) {
            http_response_code(409);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    private function release(int $id): void
    {
        $sid = session_id();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $this->inventory->release($id, (int)($_POST['seat_number'] ?? 0), $sid);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true]);
    }

    private function checkoutPage(int $id): void
    {
        $trip = $this->trip($id);
        $stops = $this->catalog->stops((int)$trip['route_id']);
        $seats = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($_GET['seats'] ?? ''))))));
        $from = (int)($_GET['from_stop'] ?? 0);
        $to = (int)($_GET['to_stop'] ?? max(1, count($stops) - 1));
        $fare = $this->trips->segmentFare((int)$trip['route_id'], $from, $to);
        if (count($seats) < 1 || count($seats) > 5) {
            throw new DomainException('Bir işlemde 1 ile 5 koltuk seçin.');
        }

        $expiresAt = $this->inventory->earliestOwnedLockExpiry($id, $seats, $from, $to, session_id());
        if ($expiresAt === null) {
            Session::flash('error', 'Koltuk kilidiniz sona erdi veya seçtiğiniz koltuklar artık size ait değil. Lütfen yeniden seçin.');
            header('Location: ' . app_url('/trips/' . $id . '/seats?from_stop=' . $from . '&to_stop=' . $to), true, 303);

            return;
        }

        $this->view->render('trips/checkout', [
            'title' => 'Yolcu bilgileri ve ödeme',
            'trip' => $trip,
            'seats' => $seats,
            'fare_kurus' => $fare,
            'from_stop' => $from,
            'to_stop' => $to,
            'from_city' => $stops[$from]['city'] ?? '',
            'to_city' => $stops[$to]['city'] ?? '',
            'expires_at' => $expiresAt,
            'server_time' => (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Istanbul')))->format(DATE_ATOM),
            'error' => null,
            'old' => [],
        ]);
    }

    private function checkout(int $id): void
    {
        $trip = $this->trip($id);
        $stops = $this->catalog->stops((int)$trip['route_id']);
        $from = (int)($_POST['from_stop'] ?? 0);
        $to = (int)($_POST['to_stop'] ?? 1);
        $seats = array_values(array_unique(array_map('intval', $_POST['seat_number'] ?? [])));

        try {
            $created = $this->purchase->purchase($trip, $_POST, session_id(), Session::user()['id'] ?? null);
            $this->view->render('tickets/success', [
                'title' => 'Biletiniz hazır',
                'tickets' => $created,
                'trip' => $trip,
                'from_city' => $stops[$from]['city'] ?? '',
                'to_city' => $stops[$to]['city'] ?? '',
            ]);
        } catch (DomainException $e) {
            $expiresAt = $seats !== [] ? $this->inventory->earliestOwnedLockExpiry($id, $seats, $from, $to, session_id()) : null;
            if ($expiresAt === null) {
                Session::flash('error', $e->getMessage());
                header('Location: ' . app_url('/trips/' . $id . '/seats?from_stop=' . $from . '&to_stop=' . $to), true, 303);

                return;
            }
            $fare = $this->trips->segmentFare((int)$trip['route_id'], $from, $to);
            http_response_code(422);
            $this->view->render('trips/checkout', [
                'title' => 'Yolcu bilgileri ve ödeme',
                'trip' => $trip,
                'seats' => $seats,
                'fare_kurus' => $fare,
                'from_stop' => $from,
                'to_stop' => $to,
                'from_city' => $stops[$from]['city'] ?? '',
                'to_city' => $stops[$to]['city'] ?? '',
                'expires_at' => $expiresAt,
                'server_time' => (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Istanbul')))->format(DATE_ATOM),
                'error' => $e->getMessage(),
                'old' => [
                    'full_name' => $_POST['full_name'] ?? [],
                    'identity_number' => $_POST['identity_number'] ?? [],
                    'gender' => $_POST['gender'] ?? [],
                    'card_holder' => (string)($_POST['card_holder'] ?? ''),
                ],
            ]);
        }
    }

    private function trip(int $id): array
    {
        $trip = $this->trips->find($id);
        if (!$trip || ($trip['status'] ?? 'active') !== 'active') {
            throw new HttpException(404, 'Sefer bulunamadı.');
        }
        if (strtotime((string)$trip['departure_at']) <= time()) {
            throw new HttpException(404, 'Bu seferin kalkış saati geçmiştir.');
        }

        return $trip;
    }
}
