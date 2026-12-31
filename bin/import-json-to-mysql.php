<?php

declare(strict_types=1);

require dirname(__DIR__).'/vendor/autoload.php';

$root = dirname(__DIR__);
date_default_timezone_set('Europe/Istanbul');
$env = [];
foreach (file($root.'/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
        continue;
    }
    [$key, $value] = explode('=', $line, 2);
    $env[trim($key)] = trim($value);
}

$pdo = App\Core\Database::connect([
    'host' => $env['DB_HOST'] ?? '127.0.0.1',
    'port' => $env['DB_PORT'] ?? '3306',
    'name' => $env['DB_NAME'] ?? 'otobus_bilet',
    'user' => $env['DB_USER'] ?? 'root',
    'password' => $env['DB_PASSWORD'] ?? '',
]);
$path = $root.'/storage/app.json';
$data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
$pdo->beginTransaction();
$counts = ['users' => 0, 'cities' => 0, 'routes' => 0, 'stops' => 0, 'bus_types' => 0, 'buses' => 0, 'trips' => 0, 'orders' => 0, 'tickets' => 0, 'seat_locks' => 0];
try {
    $cityIds = [];
    $cityInsert = $pdo->prepare('INSERT IGNORE INTO cities (id,name) VALUES (?,?)');
    $cityFind = $pdo->prepare('SELECT id FROM cities WHERE name=?');
    foreach ($data['cities'] ?? [] as $city) {
        $cityInsert->execute([(int) $city['id'], (string) $city['name']]);
        $counts['cities'] += $cityInsert->rowCount();
        $cityFind->execute([(string) $city['name']]);
        $cityIds[(int) $city['id']] = (int) $cityFind->fetchColumn();
    }

    $routeIds = [];
    $routeInsert = $pdo->prepare('INSERT IGNORE INTO routes (id,name) VALUES (?,?)');
    $routeFind = $pdo->prepare('SELECT id FROM routes WHERE name=?');
    foreach ($data['routes'] ?? [] as $route) {
        $routeInsert->execute([(int) $route['id'], (string) $route['name']]);
        $counts['routes'] += $routeInsert->rowCount();
        $routeFind->execute([(string) $route['name']]);
        $routeIds[(int) $route['id']] = (int) $routeFind->fetchColumn();
    }
    $stopInsert = $pdo->prepare('INSERT IGNORE INTO route_stops (route_id,city_id,stop_order,departure_offset_minutes,segment_fare_kurus) VALUES (?,?,?,?,?)');
    foreach ($data['routes'] ?? [] as $route) {
        foreach ($route['stops'] ?? [] as $index => $stop) {
            $cityId = $cityIds[(int) ($stop['city_id'] ?? 0)] ?? 0;
            if ($cityId === 0) {
                continue;
            }
            $stopInsert->execute([
                $routeIds[(int) $route['id']],
                $cityId,
                (int) ($stop['order'] ?? $index),
                (int) ($stop['offset_minutes'] ?? 0),
                (int) ($stop['fare_kurus'] ?? 0),
            ]);
            $counts['stops'] += $stopInsert->rowCount();
        }
    }

    $typeIds = [];
    $typeInsert = $pdo->prepare('INSERT IGNORE INTO bus_types (name,layout,seat_count,seat_map_json) VALUES (?,?,?,?)');
    $typeFind = $pdo->prepare('SELECT id FROM bus_types WHERE layout=? ORDER BY id LIMIT 1');
    foreach ($data['buses'] ?? [] as $bus) {
        $layout = (string) $bus['layout'];
        $seats = (int) $bus['seat_count'];
        $typeFind->execute([$layout]);
        $typeId = (int) $typeFind->fetchColumn();
        if ($typeId === 0) {
            $typeInsert->execute([$layout, $layout, $seats, json_encode(['seat_count' => $seats], JSON_THROW_ON_ERROR)]);
            $counts['bus_types'] += $typeInsert->rowCount();
            $typeFind->execute([$layout]);
            $typeId = (int) $typeFind->fetchColumn();
        }
        $typeIds[$layout] = $typeId;
    }
    $busIds = [];
    $busInsert = $pdo->prepare('INSERT IGNORE INTO buses (bus_type_id,plate) VALUES (?,?)');
    $busFind = $pdo->prepare('SELECT id FROM buses WHERE plate=?');
    foreach ($data['buses'] ?? [] as $bus) {
        $busInsert->execute([$typeIds[(string) $bus['layout']], (string) $bus['plate']]);
        $counts['buses'] += $busInsert->rowCount();
        $busFind->execute([(string) $bus['plate']]);
        $busIds[(string) $bus['plate']] = (int) $busFind->fetchColumn();
    }

    $userIds = [];
    $userInsert = $pdo->prepare('INSERT IGNORE INTO users (id,full_name,email,password_hash,role) VALUES (?,?,?,?,?)');
    $userFind = $pdo->prepare('SELECT id FROM users WHERE email=?');
    foreach ($data['users'] ?? [] as $user) {
        $role = in_array(($user['role'] ?? 'passenger'), ['passenger', 'admin'], true) ? $user['role'] : 'passenger';
        $userInsert->execute([(int) $user['id'], (string) $user['name'], (string) $user['email'], (string) $user['password_hash'], $role]);
        $counts['users'] += $userInsert->rowCount();
        $userFind->execute([(string) $user['email']]);
        $userIds[(int) $user['id']] = (int) $userFind->fetchColumn();
    }

    $tripInsert = $pdo->prepare('INSERT IGNORE INTO trips (id,route_id,bus_id,departure_at,arrival_at,fare_kurus,status) VALUES (?,?,?,?,?,?,?)');
    foreach ($data['trips'] ?? [] as $trip) {
        $busId = $busIds[(string) ($trip['bus_plate'] ?? '')] ?? null;
        if ($busId === null) {
            $findBus = $pdo->prepare('SELECT id FROM buses WHERE plate=?');
            $findBus->execute([(string) $trip['bus_plate']]);
            $busId = (int) $findBus->fetchColumn() ?: null;
        }
        if ($busId === null || !isset($routeIds[(int) $trip['route_id']])) {
            continue;
        }
        $status = $trip['status'] ?? (strtotime((string) $trip['departure_at']) < time() ? 'completed' : 'active');
        if (!in_array($status, ['active', 'cancelled', 'completed'], true)) {
            $status = 'active';
        }
        $tripInsert->execute([
            (int) $trip['id'], $routeIds[(int) $trip['route_id']], $busId,
            (string) $trip['departure_at'], (string) $trip['arrival_at'],
            (int) $trip['fare_kurus'], $status,
        ]);
        $counts['trips'] += $tripInsert->rowCount();
    }

    $orderInsert = $pdo->prepare('INSERT IGNORE INTO orders (id,user_id,total_kurus,card_last4) VALUES (?,?,?,?)');
    foreach ($data['orders'] ?? [] as $order) {
        $userId = isset($order['user_id']) ? ($userIds[(int) $order['user_id']] ?? null) : null;
        $orderInsert->execute([(int) $order['id'], $userId, (int) $order['total_kurus'], (string) $order['card_last4']]);
        $counts['orders'] += $orderInsert->rowCount();
    }

    $ticketFind = $pdo->prepare('SELECT id FROM tickets WHERE id=? OR pnr=? LIMIT 1');
    $passengerInsert = $pdo->prepare('INSERT INTO passengers (identity_number,full_name,gender) VALUES (?,?,?)');
    $ticketInsert = $pdo->prepare('INSERT IGNORE INTO tickets (id,pnr,order_id,trip_id,passenger_id,seat_number,from_stop,to_stop,fare_kurus,status,refund_kurus) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    foreach ($data['tickets'] ?? [] as $ticket) {
        $ticketFind->execute([(int) $ticket['id'], (string) $ticket['pnr']]);
        if ($ticketFind->fetchColumn()) {
            continue;
        }
        $gender = in_array(($ticket['gender'] ?? 'other'), ['female', 'male', 'other'], true) ? $ticket['gender'] : 'other';
        $passengerInsert->execute([(string) $ticket['identity_number'], (string) $ticket['full_name'], $gender]);
        $passengerId = (int) $pdo->lastInsertId();
        $status = in_array(($ticket['status'] ?? 'active'), ['active', 'cancelled'], true) ? $ticket['status'] : 'active';
        $ticketInsert->execute([
            (int) $ticket['id'], (string) $ticket['pnr'], (int) $ticket['order_id'],
            (int) $ticket['trip_id'], $passengerId, (int) $ticket['seat_number'],
            (int) $ticket['from_stop'], (int) $ticket['to_stop'], (int) $ticket['fare_kurus'],
            $status, (int) ($ticket['refund_kurus'] ?? 0),
        ]);
        $counts['tickets'] += $ticketInsert->rowCount();
    }

    $lockFind = $pdo->prepare('SELECT id FROM seat_locks WHERE trip_id=? AND seat_number=? AND session_id=? AND from_stop=? AND to_stop=? LIMIT 1');
    $lockInsert = $pdo->prepare('INSERT INTO seat_locks (trip_id,seat_number,session_id,from_stop,to_stop,expires_at) VALUES (?,?,?,?,?,?)');
    foreach ($data['seat_locks'] ?? [] as $lock) {
        if (strtotime((string) $lock['expires_at']) <= time()) {
            continue;
        }
        $lockFind->execute([(int) $lock['trip_id'], (int) $lock['seat_number'], (string) $lock['session_id'], (int) $lock['from_stop'], (int) $lock['to_stop']]);
        if ($lockFind->fetchColumn()) {
            continue;
        }
        $lockInsert->execute([(int) $lock['trip_id'], (int) $lock['seat_number'], (string) $lock['session_id'], (int) $lock['from_stop'], (int) $lock['to_stop'], (string) $lock['expires_at']]);
        $counts['seat_locks'] += $lockInsert->rowCount();
    }
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
}

foreach ($counts as $table => $count) {
    printf("%s: %d aktarilan\n", $table, $count);
}