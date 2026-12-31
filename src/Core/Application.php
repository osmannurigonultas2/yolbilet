<?php

declare(strict_types=1);

namespace App\Core;

use App\Controller\AdminController;
use App\Controller\AuthController;
use App\Controller\HomeController;
use App\Controller\TicketController;
use App\Controller\TripController;
use App\Repository\Json\JsonAdminRepository;
use App\Repository\Json\JsonCatalogRepository;
use App\Repository\Json\JsonSeatLockRepository;
use App\Repository\Json\JsonStore;
use App\Repository\Json\JsonTicketRepository;
use App\Repository\Json\JsonTripRepository;
use App\Repository\Json\JsonUserRepository;
use App\Repository\Pdo\PdoAdminRepository;
use App\Repository\Pdo\PdoCatalogRepository;
use App\Repository\Pdo\PdoSeatLockRepository;
use App\Repository\Pdo\PdoTicketRepository;
use App\Repository\Pdo\PdoTripRepository;
use App\Repository\Pdo\PdoUserRepository;
use App\Service\AdminService;
use App\Service\AuthService;
use App\Service\CatalogService;
use App\Service\GenderRuleService;
use App\Service\IdentityMasker;
use App\Service\PnrGenerator;
use App\Service\RefundPolicy;
use App\Service\SeatAvailabilityService;
use App\Service\SeatInventoryService;
use App\Service\SeatLimitService;
use App\Service\SeatLockService;
use App\Service\TcknValidator;
use App\Service\TicketPurchaseService;
use App\Service\TicketService;
use App\Service\TripBatchService;
use App\Service\TripService;
use DomainException;
use Throwable;

final class Application
{
    public function __construct(private Router $router, private View $view)
    {
    }

    public static function fromEnvironment(string $root): self
    {
        date_default_timezone_set('Europe/Istanbul');
        Session::start();
        $env = self::environment($root);
        $storage = $env['APP_STORAGE'] ?? 'mysql';

        if ($storage === 'mysql') {
            $pdo = Database::connect([
                'host' => $env['DB_HOST'] ?? '127.0.0.1',
                'port' => $env['DB_PORT'] ?? '3306',
                'name' => $env['DB_NAME'] ?? 'otobus_bilet',
                'user' => $env['DB_USER'] ?? 'root',
                'password' => $env['DB_PASSWORD'] ?? '',
            ]);
            $trips = new PdoTripRepository($pdo);
            $tickets = new PdoTicketRepository($pdo);
            $locks = new PdoSeatLockRepository($pdo);
            $users = new PdoUserRepository($pdo);
            $catalog = new PdoCatalogRepository($pdo);
            $admin = new PdoAdminRepository($pdo);
        } else {
            $seed = $root . '/database/json_seed.json';
            $jsonStore = new JsonStore($root . '/storage/app.json', $seed);
            $trips = new JsonTripRepository($jsonStore);
            $tickets = new JsonTicketRepository($jsonStore);
            $locks = new JsonSeatLockRepository($jsonStore);
            $users = new JsonUserRepository($jsonStore);
            $catalog = new JsonCatalogRepository($jsonStore);
            $admin = new JsonAdminRepository($jsonStore);
        }

        $view = new View($root . '/views');
        $router = new Router();
        $clock = new SystemClock();
        $catalogService = new CatalogService($catalog);
        $tripService = new TripService($trips, $catalogService);
        $availability = new SeatAvailabilityService();
        $lockService = new SeatLockService($locks, $clock);
        $inventory = new SeatInventoryService($tickets, $locks, $availability, $lockService, $clock);
        $purchase = new TicketPurchaseService(
            $tickets,
            $catalogService,
            $inventory,
            new TcknValidator(),
            new SeatLimitService(),
            new GenderRuleService(),
            new PnrGenerator()
        );
        $ticketService = new TicketService($tickets, $trips, new TcknValidator(), new IdentityMasker(), new RefundPolicy(), $clock);
        $adminService = new AdminService($admin, $catalogService, $tripService, new TripBatchService());

        (new HomeController($view, $catalogService))->register($router);
        (new TripController($view, $tripService, $catalogService, $inventory, $purchase))->register($router);
        (new TicketController($view, $ticketService))->register($router);
        (new AuthController($view, new AuthService($users)))->register($router);
        (new AdminController($view, $adminService))->register($router);

        return new self($router, $view);
    }

    public function run(): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $wantsJson = str_contains($uri, '/api/') || str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

        try {
            $this->router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $uri);
        } catch (HttpException $e) {
            http_response_code($e->status);
            if ($wantsJson) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);

                return;
            }
            $this->view->render('errors/error', ['title' => 'İşlem tamamlanamadı', 'message' => $e->getMessage()]);
        } catch (DomainException $e) {
            http_response_code(422);
            if ($wantsJson) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);

                return;
            }
            $this->view->render('errors/error', ['title' => 'Bilgileri kontrol edin', 'message' => $e->getMessage()]);
        } catch (Throwable $e) {
            http_response_code(500);
            error_log($e->__toString());
            if ($wantsJson) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'message' => 'Beklenmeyen bir hata oluştu.'], JSON_UNESCAPED_UNICODE);

                return;
            }
            $this->view->render('errors/error', ['title' => 'Beklenmeyen bir hata oluştu', 'message' => 'Lütfen biraz sonra yeniden deneyin.']);
        }
    }

    private static function environment(string $root): array
    {
        $values = [];
        $file = $root . '/.env';
        if (is_file($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
                    continue;
                }
                [$k, $v] = explode('=', $line, 2);
                $values[trim($k)] = trim($v);
            }
        }

        return array_merge($values, $_ENV);
    }
}
