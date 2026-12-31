<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\MockClock;
use App\Repository\Json\JsonSeatLockRepository;
use App\Repository\Json\JsonStore;
use App\Repository\Json\JsonTicketRepository;
use App\Repository\Json\JsonUserRepository;
use App\Service\AccessControlService;
use App\Service\AuthService;
use App\Service\GenderRuleService;
use App\Service\IdentityMasker;
use App\Service\PnrGenerator;
use App\Service\RefundPolicy;
use App\Service\RouteSegment;
use App\Service\SeatAvailabilityService;
use App\Service\SeatLimitService;
use App\Service\SeatLockService;
use App\Service\TcknValidator;
use App\Service\TripBatchService;
use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\TestCase;

final class CoreBusinessRulesTest extends TestCase
{
    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    private function store(): JsonStore
    {
        $path = sys_get_temp_dir() . '/otobus-test-' . bin2hex(random_bytes(6)) . '.json';
        $this->temporaryFiles[] = $path;

        return new JsonStore($path);
    }

    public function testSegmentOverlapAllowsAdjacentLegAndRejectsOverlappingLeg(): void
    {
        self::assertFalse(RouteSegment::overlaps(1, 2, 0, 1));
        self::assertTrue(RouteSegment::overlaps(0, 2, 0, 1));
        $service = new SeatAvailabilityService();
        $ticket = [['seat_number' => 8, 'from_stop' => 0, 'to_stop' => 1, 'status' => 'active']];
        $now = new DateTimeImmutable('2026-11-25 12:00:00 Europe/Istanbul');
        self::assertSame('available', $service->status(8, $ticket, [], 1, 2, $now, 'new-session'));
        self::assertSame('occupied', $service->status(8, $ticket, [], 0, 2, $now, 'new-session'));
    }

    public function testTenMinuteLockExpiresAfterMockClockPasses(): void
    {
        $store = $this->store();
        $repo = new JsonSeatLockRepository($store);
        $clock = new MockClock(new DateTimeImmutable('2026-11-25 12:00:00 Europe/Istanbul'));
        $service = new SeatLockService($repo, $clock);
        $service->lock(2, 9, 'owner', 0, 1, [], 27);
        $clock->advanceSeconds(599);
        try {
            $service->lock(2, 9, 'visitor', 0, 1, [], 27);
            self::fail('Koltuk 599. saniyede kilitli olmalı.');
        } catch (DomainException) {
            // Kilit 599. saniyede hâlâ aktif olmalıdır.
        }
        $clock->advanceSeconds(2);
        self::assertSame(600, $service->lock(2, 9, 'visitor', 0, 1, [], 27)['remaining_seconds']);
    }

    public function testAtomicTicketRepositoryRejectsSecondOverlappingSale(): void
    {
        $tickets = new JsonTicketRepository($this->store());
        $order = ['trip_id' => 1, 'session_id' => 'buyer-a', 'total_kurus' => 50000, 'card_last4' => '4242', 'user_id' => null];
        $row = [
            'seat_number' => 4,
            'from_stop' => 0,
            'to_stop' => 2,
            'identity_number' => '10000000146',
            'full_name' => 'Ayşe Demir',
            'gender' => 'female',
            'fare_kurus' => 50000,
            'pnr' => 'AAAA0001',
        ];
        self::assertCount(1, $tickets->createOrder($order, [$row]));
        $row['pnr'] = 'BBBB0002';
        $this->expectException(DomainException::class);
        $tickets->createOrder($order, [$row]);
    }

    public function testAdjacentOppositeGenderIsBlockedOnOverlappingLegButAllowedOnNonOverlappingAndSameOrder(): void
    {
        $rules = new GenderRuleService();
        $adjacency = [1 => [2], 2 => [1]];
        $existing = [
            2 => [
                ['seat_number' => 2, 'from_stop' => 0, 'to_stop' => 1, 'gender' => 'male', 'order_id' => 10],
            ],
        ];

        // Çakışmayan etapta (1->2) yan koltukta farklı cinsiyete izin verilir
        $rules->assertAllowed(
            [['seat_number' => 1, 'from_stop' => 1, 'to_stop' => 2, 'gender' => 'female', 'order_id' => 11]],
            $existing,
            $adjacency
        );

        // Aynı siparişte (order_id=10) çakışan etapta da farklı cinsiyete izin verilir
        $rules->assertAllowed(
            [['seat_number' => 1, 'from_stop' => 0, 'to_stop' => 2, 'gender' => 'female', 'order_id' => 10]],
            $existing,
            $adjacency
        );

        // Ayrı siparişte ve çakışan etapta (0->2) yan koltuk farklı cinsiyet engellenir
        $this->expectException(DomainException::class);
        $rules->assertAllowed(
            [['seat_number' => 1, 'from_stop' => 0, 'to_stop' => 2, 'gender' => 'female', 'order_id' => 12]],
            $existing,
            $adjacency
        );
    }

    public function testTcknChecksumIncludingNegativeModuloEdgeCasesAndMasking(): void
    {
        $validator = new TcknValidator();
        $masker = new IdentityMasker();

        // Sentetik algoritma test örnekleri (gerçek kişi verisi değildir)
        self::assertTrue($validator->isValid('10000000146'));
        // Negatif modulo sınır vakası: (1+1+1+1+1)*7 - (9+9+9+9) = -1 -> (-1 mod 10) = 9
        self::assertTrue($validator->isValid('19191919190'));
        // İkinci negatif modulo sınır vakası: (1+0+0+0+0)*7 - (9+9+9+9) = -29 -> (-29 mod 10) = 1
        self::assertTrue($validator->isValid('19090909018'));

        self::assertFalse($validator->isValid('00000000146'));
        self::assertFalse($validator->isValid('10000000147'));
        self::assertFalse($validator->isValid('19191919191'));
        self::assertFalse($validator->isValid('1234567890'));
        self::assertSame('10*******46', $masker->mask('10000000146'));
    }

    public function testMaximumFiveSeatsPerPurchase(): void
    {
        $limit = new SeatLimitService();
        $limit->assertCount(5);
        $this->expectException(DomainException::class);
        $limit->assertCount(6);
    }

    public function testRefundStrategyAtAllThreeTimeBands(): void
    {
        $policy = new RefundPolicy();
        $departure = new DateTimeImmutable('2026-12-10 12:00:00 Europe/Istanbul');
        self::assertSame(10000, $policy->refundKurus(10000, $departure, new DateTimeImmutable('2026-12-09 11:59:59 Europe/Istanbul')));
        self::assertSame(5000, $policy->refundKurus(10000, $departure, new DateTimeImmutable('2026-12-09 12:00:00 Europe/Istanbul')));
        self::assertSame(0, $policy->refundKurus(10000, $departure, new DateTimeImmutable('2026-12-10 06:00:01 Europe/Istanbul')));
    }

    public function testCancelledTicketNoLongerOccupiesItsSeat(): void
    {
        $repo = new JsonTicketRepository($this->store());
        $order = ['trip_id' => 1, 'session_id' => 's', 'total_kurus' => 50000, 'card_last4' => '4242', 'user_id' => null];
        $created = $repo->createOrder($order, [[
            'seat_number' => 7,
            'from_stop' => 0,
            'to_stop' => 1,
            'identity_number' => '10000000146',
            'full_name' => 'Ayşe Demir',
            'gender' => 'female',
            'fare_kurus' => 50000,
            'pnr' => 'CANC0001',
        ]]);
        $repo->cancel($created[0]['id'], 25000);
        self::assertCount(0, $repo->findByTrip(1));
        $status = (new SeatAvailabilityService())->status(7, $repo->findByTrip(1), [], 0, 1, new DateTimeImmutable('2026-11-25 12:00:00 Europe/Istanbul'), 'new');
        self::assertSame('available', $status);
    }

    public function testPnrLookupRequiresMatchingIdentityAndGeneratedPnrIsUnique(): void
    {
        $repo = new JsonTicketRepository($this->store());
        $pnr = (new PnrGenerator())->generate();
        $repo->createOrder(['trip_id' => 1, 'session_id' => 's', 'total_kurus' => 30000, 'card_last4' => '4242', 'user_id' => null], [[
            'seat_number' => 6,
            'from_stop' => 0,
            'to_stop' => 1,
            'identity_number' => '10000000146',
            'full_name' => 'Ayşe Demir',
            'gender' => 'female',
            'fare_kurus' => 30000,
            'pnr' => $pnr,
        ]]);
        self::assertNotNull($repo->findByPnrAndIdentity($pnr, '10000000146'));
        self::assertNull($repo->findByPnrAndIdentity($pnr, '10000000147'));
        $codes = array_map(static fn () => (new PnrGenerator())->generate(), range(1, 100));
        self::assertCount(100, array_unique($codes));
    }

    public function testAdminRoleCsrfAndSevenDayBatch(): void
    {
        $access = new AccessControlService();
        try {
            $access->requireRole(['role' => 'passenger'], 'admin');
            self::fail('Yolcu yönetici alanına girememeli.');
        } catch (HttpException $e) {
            self::assertSame(403, $e->status);
        }
        $_SESSION = ['_csrf' => 'known-token'];
        self::assertFalse(Csrf::verify('wrong-token'));
        self::assertTrue(Csrf::verify('known-token'));
        $dates = (new TripBatchService())->nextSevenDates(new DateTimeImmutable('2026-12-01 09:00:00 Europe/Istanbul'));
        self::assertCount(7, $dates);
        self::assertSame('2026-12-07', $dates[6]->format('Y-m-d'));
    }

    public function testAuthServiceAcceptsEightCharPasswordAndRejectsSeven(): void
    {
        $auth = new AuthService(new JsonUserRepository($this->store()));
        $userId = $auth->register('Test Yolcu', 'test8@example.test', 'Test1234');
        self::assertGreaterThan(0, $userId);
        $loggedIn = $auth->authenticate('test8@example.test', 'Test1234');
        self::assertSame('passenger', $loggedIn['role']);

        $this->expectException(DomainException::class);
        $auth->register('Kısa Parola', 'kisa@example.test', '1234567');
    }
}
