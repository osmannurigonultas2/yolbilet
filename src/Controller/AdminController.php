<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Router;
use App\Core\Session;
use App\Core\View;
use App\Service\AdminService;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;

final class AdminController
{
    public function __construct(private View $view, private AdminService $admin)
    {
    }

    public function register(Router $router): void
    {
        $router->add('GET', '/admin', fn () => $this->dashboard(), 'admin');
        $router->add('POST', '/admin/cities', fn () => $this->createCity(), 'admin');
        $router->add('POST', '/admin/cities/update', fn () => $this->updateCity(), 'admin');
        $router->add('POST', '/admin/cities/delete', fn () => $this->deleteCity(), 'admin');
        $router->add('POST', '/admin/routes', fn () => $this->createRoute(), 'admin');
        $router->add('POST', '/admin/routes/update', fn () => $this->updateRoute(), 'admin');
        $router->add('POST', '/admin/bus-types', fn () => $this->createBusType(), 'admin');
        $router->add('POST', '/admin/buses', fn () => $this->createBus(), 'admin');
        $router->add('POST', '/admin/buses/update', fn () => $this->updateBus(), 'admin');
        $router->add('POST', '/admin/buses/toggle', fn () => $this->toggleBus(), 'admin');
        $router->add('POST', '/admin/trips/weekly', fn () => $this->createWeeklyTrips(), 'admin');
        $router->add('POST', '/admin/trips/cancel', fn () => $this->cancelTrip(), 'admin');
        $router->add('POST', '/admin/trips/save', fn () => $this->saveTrip(), 'admin');
    }

    private function dashboard(): void
    {
        $startDate = isset($_GET['start_date']) ? trim((string)$_GET['start_date']) : null;
        $endDate = isset($_GET['end_date']) ? trim((string)$_GET['end_date']) : null;
        $data = $this->admin->dashboard($startDate, $endDate);
        $this->view->render('admin/dashboard', ['title' => 'Yönetim paneli'] + $data);
    }

    private function createCity(): void
    {
        $this->runAdminAction(function (): string {
            $this->admin->createCity((string)($_POST['name'] ?? ''));

            return 'Şehir eklendi.';
        });
    }

    private function updateCity(): void
    {
        $this->runAdminAction(function (): string {
            $this->admin->updateCity((int)($_POST['city_id'] ?? 0), (string)($_POST['name'] ?? ''));

            return 'Şehir güncellendi.';
        });
    }

    private function deleteCity(): void
    {
        $this->runAdminAction(function (): string {
            $this->admin->deleteCity((int)($_POST['city_id'] ?? 0));

            return 'Şehir silindi.';
        });
    }

    private function createRoute(): void
    {
        $this->runAdminAction(function (): string {
            $this->admin->createRoute(
                (string)($_POST['name'] ?? ''),
                is_array($_POST['city_id'] ?? null) ? $_POST['city_id'] : [],
                is_array($_POST['segment_fare'] ?? null) ? $_POST['segment_fare'] : [],
                is_array($_POST['offset_minutes'] ?? null) ? $_POST['offset_minutes'] : []
            );

            return 'Güzergâh ve etap ücretleri kaydedildi.';
        });
    }

    private function updateRoute(): void
    {
        $this->runAdminAction(function (): string {
            $this->admin->updateRoute(
                (int)($_POST['route_id'] ?? 0),
                (string)($_POST['name'] ?? ''),
                is_array($_POST['city_id'] ?? null) ? $_POST['city_id'] : [],
                is_array($_POST['segment_fare'] ?? null) ? $_POST['segment_fare'] : [],
                is_array($_POST['offset_minutes'] ?? null) ? $_POST['offset_minutes'] : []
            );

            return 'Güzergâh güncellendi.';
        });
    }

    private function createBusType(): void
    {
        $this->runAdminAction(function (): string {
            $this->admin->createBusType(
                (string)($_POST['name'] ?? ''),
                (string)($_POST['layout'] ?? ''),
                (int)($_POST['seat_count'] ?? 0)
            );

            return 'Koltuk planı kaydedildi.';
        });
    }

    private function createBus(): void
    {
        $this->runAdminAction(function (): string {
            $busTypeId = isset($_POST['bus_type_id']) && $_POST['bus_type_id'] !== '' ? (int)$_POST['bus_type_id'] : null;
            $this->admin->createBus((string)($_POST['plate'] ?? ''), (string)($_POST['layout'] ?? ''), $busTypeId);

            return 'Otobüs kaydedildi.';
        });
    }

    private function updateBus(): void
    {
        $this->runAdminAction(function (): string {
            $this->admin->updateBus(
                (int)($_POST['bus_id'] ?? 0),
                (string)($_POST['plate'] ?? ''),
                (int)($_POST['bus_type_id'] ?? 0),
                isset($_POST['is_active']) && (string)$_POST['is_active'] === '1'
            );

            return 'Otobüs bilgileri güncellendi.';
        });
    }

    private function toggleBus(): void
    {
        $this->runAdminAction(function (): string {
            $targetActive = (string)($_POST['is_active'] ?? '0') === '1';
            $this->admin->toggleBusActive((int)($_POST['bus_id'] ?? 0), $targetActive);

            return $targetActive ? 'Otobüs aktifleştirildi.' : 'Otobüs pasife alındı.';
        });
    }

    private function saveTrip(): void
    {
        $this->runAdminAction(function (): string {
            $tripId = (int)($_POST['trip_id'] ?? 0);
            $fare = (int)round((float)($_POST['fare'] ?? 0) * 100);
            $this->admin->saveTrip(
                $tripId,
                (int)($_POST['route_id'] ?? 0),
                (int)($_POST['bus_id'] ?? 0),
                (string)($_POST['departure_at'] ?? ''),
                $fare
            );

            return $tripId > 0 ? 'Sefer bilgileri güncellendi.' : 'Sefer oluşturuldu.';
        });
    }

    private function cancelTrip(): void
    {
        $this->runAdminAction(function (): string {
            $this->admin->cancelTrip((int)($_POST['trip_id'] ?? 0));

            return 'Sefer satıştan kaldırıldı.';
        });
    }

    private function createWeeklyTrips(): void
    {
        $this->runAdminAction(function (): string {
            $date = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', (string)($_POST['first_departure'] ?? ''), new DateTimeZone('Europe/Istanbul'));
            if (!$date) {
                throw new DomainException('Kalkış tarihi geçerli değil.');
            }
            $fare = (int)round((float)($_POST['fare'] ?? 0) * 100);
            $this->admin->createSevenTrips(
                (int)($_POST['route_id'] ?? 0),
                (int)($_POST['bus_id'] ?? 0),
                $date->format('Y-m-d H:i:s'),
                $fare
            );

            return 'Yedi günlük seferler oluşturuldu.';
        });
    }

    private function runAdminAction(callable $action): void
    {
        try {
            $message = $action();
            Session::flash('notice', $message);
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        header('Location: ' . app_url('/admin'), true, 303);
    }
}
