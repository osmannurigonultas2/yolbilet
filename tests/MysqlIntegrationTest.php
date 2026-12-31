<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Database;
use App\Core\SystemClock;
use App\Repository\Pdo\PdoAdminRepository;
use App\Repository\Pdo\PdoCatalogRepository;
use App\Repository\Pdo\PdoSeatLockRepository;
use App\Repository\Pdo\PdoTicketRepository;
use App\Repository\Pdo\PdoTripRepository;
use App\Repository\Pdo\PdoUserRepository;
use App\Service\CatalogService;
use App\Service\GenderRuleService;
use App\Service\PnrGenerator;
use App\Service\SeatAvailabilityService;
use App\Service\SeatInventoryService;
use App\Service\SeatLimitService;
use App\Service\SeatLockService;
use App\Service\TcknValidator;
use App\Service\TicketPurchaseService;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use PDO;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Gerçek MySQL PDO entegrasyon testleri.
 * Yalnızca izole `otobus_bilet_test` veritabanı üzerinde çalışır; demo `otobus_bilet` veritabanına dokunmaz.
 */
final class MysqlIntegrationTest extends TestCase
{
    private ?PDO $pdo = null;
    private array $cleanupSessions = [];
    private array $cleanupOrderIds = [];
    private array $cleanupTripIds = [];
    private array $cleanupUserEmails = [];
    private array $cleanupBusPlates = [];
    private array $cleanupCityNames = [];
    private array $cleanupRouteIds = [];
    private array $cleanupBusTypeNames = [];

    protected function setUp(): void
    {
        try {
            $this->pdo = Database::connect([
                'host' => $_ENV['TEST_DB_HOST'] ?? '127.0.0.1',
                'port' => $_ENV['TEST_DB_PORT'] ?? '3306',
                'name' => $_ENV['TEST_DB_NAME'] ?? 'otobus_bilet_test',
                'user' => $_ENV['TEST_DB_USER'] ?? 'root',
                'password' => $_ENV['TEST_DB_PASSWORD'] ?? '',
            ]);
        } catch (Throwable $e) {
            self::markTestSkipped('MySQL test veritabanına (otobus_bilet_test) bağlanılamadı: ' . $e->getMessage());
        }
    }

    protected function tearDown(): void
    {
        if (!$this->pdo instanceof PDO) {
            return;
        }
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
        foreach ($this->cleanupSessions as $sid) {
            $this->pdo->prepare('DELETE FROM seat_locks WHERE session_id = ?')->execute([$sid]);
        }
        foreach ($this->cleanupOrderIds as $oid) {
            $pIds = $this->pdo->prepare('SELECT passenger_id FROM tickets WHERE order_id = ?');
            $pIds->execute([$oid]);
            $passengerIds = $pIds->fetchAll(PDO::FETCH_COLUMN);
            $this->pdo->prepare('DELETE FROM tickets WHERE order_id = ?')->execute([$oid]);
            $this->pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$oid]);
            foreach ($passengerIds as $pid) {
                $this->pdo->prepare('DELETE FROM passengers WHERE id = ?')->execute([$pid]);
            }
        }
        foreach ($this->cleanupTripIds as $tid) {
            $this->pdo->prepare('DELETE FROM seat_locks WHERE trip_id = ?')->execute([$tid]);
            $this->pdo->prepare('DELETE FROM trips WHERE id = ?')->execute([$tid]);
        }
        foreach ($this->cleanupRouteIds as $rid) {
            $this->pdo->prepare('DELETE FROM route_stops WHERE route_id = ?')->execute([$rid]);
            $this->pdo->prepare('DELETE FROM routes WHERE id = ?')->execute([$rid]);
        }
        foreach ($this->cleanupBusPlates as $plate) {
            $this->pdo->prepare('DELETE FROM buses WHERE plate = ?')->execute([$plate]);
        }
        foreach ($this->cleanupBusTypeNames as $name) {
            $this->pdo->prepare('DELETE FROM bus_types WHERE name = ?')->execute([$name]);
        }
        foreach ($this->cleanupCityNames as $name) {
            $this->pdo->prepare('DELETE FROM cities WHERE name = ?')->execute([$name]);
        }
        foreach ($this->cleanupUserEmails as $email) {
            $this->pdo->prepare('DELETE FROM users WHERE email = ?')->execute([$email]);
        }
    }

    public function testFiftyTripsExistAcrossAllEightRoutesAndAreSearchable(): void
    {
        $summary = $this->pdo->query(
            "SELECT COUNT(*) AS total_trips, COUNT(DISTINCT route_id) AS route_count,
                    SUM(CASE WHEN departure_at > NOW() AND status = 'active' THEN 1 ELSE 0 END) AS future_active_trips
             FROM trips"
        )->fetch();

        self::assertSame(50, (int)$summary['total_trips']);
        self::assertSame(8, (int)$summary['route_count']);
        self::assertSame(50, (int)$summary['future_active_trips']);

        $tripRepo = new PdoTripRepository($this->pdo);
        $catalog = new PdoCatalogRepository($this->pdo);
        $routes = $catalog->routes();
        self::assertCount(8, $routes);

        // Her güzergâhta ilk seferinin tarih ve kalkış/varış şehirleriyle aranabildiğini doğrula
        foreach ($routes as $route) {
            $stops = $catalog->routeStops((int)$route['id']);
            $firstCity = (int)$stops[0]['city_id'];
            $lastCity = (int)$stops[array_key_last($stops)]['city_id'];

            $stmt = $this->pdo->prepare("SELECT DATE(departure_at) FROM trips WHERE route_id = ? AND status = 'active' ORDER BY departure_at LIMIT 1");
            $stmt->execute([$route['id']]);
            $date = (string)$stmt->fetchColumn();

            $found = $tripRepo->search($firstCity, $lastCity, $date);
            self::assertNotEmpty($found, 'Güzergâh aranamadı: ' . $route['name']);
            self::assertNotEmpty($found[0]['bus_plate']);
            self::assertSame((int)$route['total_fare_kurus'], (int)$found[0]['fare_kurus']);
        }
    }

    public function testPdoTripFindReturnsBusTypeLayoutSeatCountAndPlate(): void
    {
        $repo = new PdoTripRepository($this->pdo);
        $trip = $repo->find(1);
        self::assertNotNull($trip);
        self::assertSame('2+1', $trip['layout']);
        self::assertSame(27, (int)$trip['seat_count']);
        self::assertSame('34 ABC 123', $trip['bus_plate']);
        self::assertSame('İstanbul – Ankara – Sivas', $trip['route_name']);
    }

    public function testPdoTripSearchExcludesPastTrips(): void
    {
        $pastDep = (new DateTimeImmutable('-2 hours', new DateTimeZone('Europe/Istanbul')))->format('Y-m-d H:i:s');
        $pastArr = (new DateTimeImmutable('+2 hours', new DateTimeZone('Europe/Istanbul')))->format('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare("INSERT INTO trips (route_id, bus_id, departure_at, arrival_at, fare_kurus, status) VALUES (2, 5, ?, ?, 30000, 'active')");
        $stmt->execute([$pastDep, $pastArr]);
        $pastId = (int)$this->pdo->lastInsertId();
        $this->cleanupTripIds[] = $pastId;

        $repo = new PdoTripRepository($this->pdo);
        $results = $repo->search(1, 5, substr($pastDep, 0, 10));
        $ids = array_map(static fn (array $t): int => (int)$t['id'], $results);
        self::assertNotContains($pastId, $ids);
    }

    public function testCatalogAndUserRepositories(): void
    {
        $catalog = new PdoCatalogRepository($this->pdo);
        self::assertCount(50, $catalog->cities());
        self::assertCount(2, $catalog->busTypes());
        self::assertCount(8, $catalog->buses());

        $users = new PdoUserRepository($this->pdo);
        $admin = $users->findByEmail('admin@otobus.test');
        $passenger = $users->findByEmail('yolcu@otobus.test');
        self::assertNotNull($admin);
        self::assertNotNull($passenger);
        self::assertSame('admin', $admin['role']);
        self::assertSame('passenger', $passenger['role']);
        self::assertTrue(password_verify('Admin123!', (string)$admin['password_hash']));
        self::assertTrue(password_verify('Yolcu123!', (string)$passenger['password_hash']));

        $email = 'inttest.' . bin2hex(random_bytes(3)) . '@example.test';
        $this->cleanupUserEmails[] = $email;
        $newId = $users->create('Entegrasyon Test', $email, password_hash('Test1234', PASSWORD_DEFAULT));
        self::assertGreaterThan(0, $newId);
        self::assertNotNull($users->findByEmail($email));
    }

    public function testSeatLockLifecycleOverlapAndConcurrentConnections(): void
    {
        $lockRepo1 = new PdoSeatLockRepository($this->pdo);
        // İkinci bağımsız MySQL bağlantısı (gerçek eşzamanlı oturum simülasyonu)
        $pdo2 = Database::connect([
            'host' => $_ENV['TEST_DB_HOST'] ?? '127.0.0.1',
            'port' => $_ENV['TEST_DB_PORT'] ?? '3306',
            'name' => $_ENV['TEST_DB_NAME'] ?? 'otobus_bilet_test',
            'user' => $_ENV['TEST_DB_USER'] ?? 'root',
            'password' => $_ENV['TEST_DB_PASSWORD'] ?? '',
        ]);
        $lockRepo2 = new PdoSeatLockRepository($pdo2);

        $s1 = 'int-sess-1-' . bin2hex(random_bytes(4));
        $s2 = 'int-sess-2-' . bin2hex(random_bytes(4));
        $this->cleanupSessions[] = $s1;
        $this->cleanupSessions[] = $s2;

        $tz = new DateTimeZone('Europe/Istanbul');
        $now = new DateTimeImmutable('now', $tz);
        $exp = $now->modify('+600 seconds')->format('Y-m-d H:i:s');

        // 1. Oturum koltuk 21 (0->1) kilitler
        $lockRepo1->create(['trip_id' => 1, 'seat_number' => 21, 'session_id' => $s1, 'from_stop' => 0, 'to_stop' => 1, 'expires_at' => $exp]);

        // 2. Oturum aynı koltuğa çakışan etapta (0->2) kilit koyamaz
        try {
            $lockRepo2->create(['trip_id' => 1, 'seat_number' => 21, 'session_id' => $s2, 'from_stop' => 0, 'to_stop' => 2, 'expires_at' => $exp]);
            self::fail('Çakışan etapta ikinci kilit engellenmeli.');
        } catch (DomainException $e) {
            self::assertStringContainsString('kilitlendi', $e->getMessage());
        }

        // 2. Oturum çakışmayan bitişik etapta (1->2) kilit koyabilir
        $lockRepo2->create(['trip_id' => 1, 'seat_number' => 21, 'session_id' => $s2, 'from_stop' => 1, 'to_stop' => 2, 'expires_at' => $exp]);
        self::assertNotNull($lockRepo2->findActive(1, 21, 1, 2, $now->format('Y-m-d H:i:s')));

        // Süresi dolmuş kilit aktif sayılmaz
        $past = $now->modify('-15 seconds')->format('Y-m-d H:i:s');
        $lockRepo1->create(['trip_id' => 1, 'seat_number' => 22, 'session_id' => $s1, 'from_stop' => 0, 'to_stop' => 2, 'expires_at' => $past]);
        self::assertNull($lockRepo1->findActive(1, 22, 0, 2, $now->format('Y-m-d H:i:s')));
    }

    public function testPurchaseTransactionPnrLookupPartialAndFullCancelOrderStatus(): void
    {
        $tripRepo = new PdoTripRepository($this->pdo);
        $ticketRepo = new PdoTicketRepository($this->pdo);
        $lockRepo = new PdoSeatLockRepository($this->pdo);
        $catalog = new CatalogService(new PdoCatalogRepository($this->pdo));
        $clock = new SystemClock();
        $inventory = new SeatInventoryService($ticketRepo, $lockRepo, new SeatAvailabilityService(), new SeatLockService($lockRepo, $clock), $clock);
        $purchase = new TicketPurchaseService($ticketRepo, $catalog, $inventory, new TcknValidator(), new SeatLimitService(), new GenderRuleService(), new PnrGenerator());

        $session = 'buy-sess-' . bin2hex(random_bytes(4));
        $this->cleanupSessions[] = $session;
        $trip = $tripRepo->find(3); // Route 1, 2+1
        self::assertNotNull($trip);

        // İki koltuk (10 ve 11, yan yana) kilitle ve aynı siparişte farklı cinsiyetlerle satın al
        $inventory->lock(3, 10, 27, 0, 1, $session);
        $inventory->lock(3, 11, 27, 0, 1, $session);

        $created = $purchase->purchase($trip, [
            'from_stop' => 0,
            'to_stop' => 1,
            'seat_number' => [10, 11],
            'full_name' => ['Test Yolcu Bir', 'Test Yolcu İki'],
            'identity_number' => ['10000000146', '19191919190'],
            'gender' => ['female', 'male'],
            'card_holder' => 'Test Yolcu',
            'card_number' => '4242 4242 4242 4242',
            'card_expiry' => '12/29',
            'card_cvv' => '123',
        ], $session, 2);

        self::assertCount(2, $created);
        $orderId = (int)$created[0]['order_id'];
        $this->cleanupOrderIds[] = $orderId;

        // PNR sorgulamada biniş/iniş durakları doğru gelmeli
        $looked = $ticketRepo->findByPnrAndIdentity((string)$created[0]['pnr'], '10000000146');
        self::assertNotNull($looked);
        self::assertSame('İstanbul', $looked['from_city']);
        self::assertSame('Ankara', $looked['to_city']);
        self::assertSame(90000, (int)$looked['fare_kurus']);

        // 1. bileti iptal et -> diğer bilet aktif kaldığından orders.payment_status 'simulated' kalmalı
        $ticketRepo->cancel((int)$created[0]['id'], 90000);
        $statusAfterFirst = (string)$this->pdo->query("SELECT payment_status FROM orders WHERE id = $orderId")->fetchColumn();
        self::assertSame('simulated', $statusAfterFirst);

        // Aynı bilet iki kez iptal edilememeli
        try {
            $ticketRepo->cancel((int)$created[0]['id'], 90000);
            self::fail('İkinci iptal reddedilmeli.');
        } catch (DomainException) {
            // Beklenen durum
        }

        // 2. bileti de iptal et -> tüm biletler iptal olduğundan orders.payment_status 'refunded' olmalı
        $ticketRepo->cancel((int)$created[1]['id'], 90000);
        $statusAfterSecond = (string)$this->pdo->query("SELECT payment_status FROM orders WHERE id = $orderId")->fetchColumn();
        self::assertSame('refunded', $statusAfterSecond);

        // İptal sonrası koltuk 10 yeniden müsait olmalı
        $map = $inventory->map(3, 27, 0, 1, 'other-sess');
        $seat10 = array_values(array_filter($map['seats'], static fn (array $s): bool => (int)$s['number'] === 10))[0];
        self::assertSame('available', $seat10['status']);
    }

    public function testSegmentBasedOppositeGenderRuleOnMysql(): void
    {
        $tripRepo = new PdoTripRepository($this->pdo);
        $ticketRepo = new PdoTicketRepository($this->pdo);
        $lockRepo = new PdoSeatLockRepository($this->pdo);
        $catalog = new CatalogService(new PdoCatalogRepository($this->pdo));
        $clock = new SystemClock();
        $inventory = new SeatInventoryService($ticketRepo, $lockRepo, new SeatAvailabilityService(), new SeatLockService($lockRepo, $clock), $clock);
        $purchase = new TicketPurchaseService($ticketRepo, $catalog, $inventory, new TcknValidator(), new SeatLimitService(), new GenderRuleService(), new PnrGenerator());

        $trip = $tripRepo->find(4); // Route 1, 2+2 (1 ve 2 yan yana)
        self::assertNotNull($trip);

        $s1 = 'gen-s1-' . bin2hex(random_bytes(3));
        $s2 = 'gen-s2-' . bin2hex(random_bytes(3));
        $this->cleanupSessions[] = $s1;
        $this->cleanupSessions[] = $s2;

        // Koltuk 2, İstanbul->Ankara (0->1) erkek yolcu satın alır
        $inventory->lock(4, 2, 40, 0, 1, $s1);
        $order1 = $purchase->purchase($trip, [
            'from_stop' => 0, 'to_stop' => 1, 'seat_number' => [2],
            'full_name' => ['Ahmet Test'], 'identity_number' => ['10000000146'], 'gender' => ['male'],
            'card_holder' => 'Ahmet Test', 'card_number' => '4242424242424242', 'card_expiry' => '12/29', 'card_cvv' => '123',
        ], $s1, null);
        $this->cleanupOrderIds[] = (int)$order1[0]['order_id'];

        // Koltuk 1, Ankara->Sivas (1->2) çakışmayan etapta kadın yolcu satın ALABİLMELİ
        $inventory->lock(4, 1, 40, 1, 2, $s2);
        $order2 = $purchase->purchase($trip, [
            'from_stop' => 1, 'to_stop' => 2, 'seat_number' => [1],
            'full_name' => ['Ayşe Test'], 'identity_number' => ['19191919190'], 'gender' => ['female'],
            'card_holder' => 'Ayşe Test', 'card_number' => '4242424242424242', 'card_expiry' => '12/29', 'card_cvv' => '123',
        ], $s2, null);
        $this->cleanupOrderIds[] = (int)$order2[0]['order_id'];
        self::assertCount(1, $order2);

        // Koltuk 1, İstanbul->Ankara (0->1) çakışan etapta kadın yolcu ENGELLENMELİ
        $inventory->lock(4, 1, 40, 0, 1, $s2);
        $this->expectException(DomainException::class);
        $purchase->purchase($trip, [
            'from_stop' => 0, 'to_stop' => 1, 'seat_number' => [1],
            'full_name' => ['Zeynep Test'], 'identity_number' => ['19191919190'], 'gender' => ['female'],
            'card_holder' => 'Zeynep Test', 'card_number' => '4242424242424242', 'card_expiry' => '12/29', 'card_cvv' => '123',
        ], $s2, null);
    }

    public function testAdminRepositoryDurationOffsetBusOverlapAndReports(): void
    {
        $admin = new PdoAdminRepository($this->pdo);

        // Şehir, koltuk planı, otobüs ve güzergâh CRUD
        $cityName = 'TestSehir_' . bin2hex(random_bytes(3));
        $this->cleanupCityNames[] = $cityName;
        $cityId = $admin->createCity($cityName);
        self::assertGreaterThan(0, $cityId);

        $btName = 'TestSuit_' . bin2hex(random_bytes(2));
        $this->cleanupBusTypeNames[] = $btName;
        $btId = $admin->createBusType($btName, '2+1', 30);
        self::assertGreaterThan(0, $btId);

        $plate = '99 TST ' . random_int(100, 999);
        $this->cleanupBusPlates[] = $plate;
        $busId = $admin->createBus($plate, '2+1', 30, $btId);
        self::assertGreaterThan(0, $busId);

        // Route 2 (İstanbul–Bursa): süre 240 dk, ücret 30000 kr olmalı (sabit 10 saat DEĞİL!)
        $dep = (new DateTimeImmutable('+45 days 10:00:00', new DateTimeZone('Europe/Istanbul')))->format('Y-m-d H:i:s');
        $tripId = $admin->createTrip(2, $busId, $dep, 99999);
        $this->cleanupTripIds[] = $tripId;

        $row = $this->pdo->query("SELECT departure_at, arrival_at, fare_kurus FROM trips WHERE id = $tripId")->fetch();
        $diffMinutes = (int)((strtotime((string)$row['arrival_at']) - strtotime((string)$row['departure_at'])) / 60);
        self::assertSame(240, $diffMinutes);
        self::assertSame(30000, (int)$row['fare_kurus']);

        // Aynı otobüsle çakışan saatte 2. sefer reddedilmeli
        try {
            $overlapDep = (new DateTimeImmutable('+45 days 12:00:00', new DateTimeZone('Europe/Istanbul')))->format('Y-m-d H:i:s');
            $admin->createTrip(2, $busId, $overlapDep, 30000);
            self::fail('Aynı otobüste çakışan sefer engellenmeli.');
        } catch (DomainException $e) {
            self::assertStringContainsString('atanmış', $e->getMessage());
        }

        // Rapor metrikleri ve gelir doğruluğu (çift sayım yok)
        $report = $admin->report();
        self::assertSame(2, (int)$report['user_count']);
        self::assertSame(51, (int)$report['future_trip_count']); // 50 seed + 1 yeni test seferi
        self::assertSame(2, (int)$report['active_ticket_count']);
        self::assertSame(230000, (int)$report['revenue_kurus']); // 90000 + 140000
        self::assertCount(8, $report['route_sales']);
        $routeSalesSum = array_sum(array_map(static fn (array $r): int => (int)$r['revenue_kurus'], $report['route_sales']));
        self::assertSame((int)$report['revenue_kurus'], $routeSalesSum);

        // Tarih filtreli rapor
        $start = (new DateTimeImmutable('+1 day', new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
        $end = (new DateTimeImmutable('+1 day', new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
        $filtered = $admin->report($start, $end);
        self::assertSame(90000, (int)$filtered['revenue_kurus']);
    }
}
