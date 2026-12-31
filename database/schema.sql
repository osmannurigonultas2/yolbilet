-- YolBilet Veritabanı Şeması (MySQL 8.0+ / MariaDB uyumlu, InnoDB, utf8mb4)
-- Kurulum notu: Önce hedef veritabanını oluşturup seçin:
--   CREATE DATABASE IF NOT EXISTS otobus_bilet CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
--   USE otobus_bilet;

SET NAMES utf8mb4;
SET time_zone = '+03:00';

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('passenger','admin') NOT NULL DEFAULT 'passenger',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS cities (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  UNIQUE KEY uq_cities_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS routes (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(160) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  KEY idx_routes_active (is_active, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS route_stops (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  route_id SMALLINT UNSIGNED NOT NULL,
  city_id SMALLINT UNSIGNED NOT NULL,
  stop_order SMALLINT UNSIGNED NOT NULL,
  departure_offset_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  segment_fare_kurus INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_route_order (route_id, stop_order),
  UNIQUE KEY uq_route_city (route_id, city_id),
  KEY idx_route_stops_city (city_id, route_id),
  CONSTRAINT fk_stop_route FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_stop_city FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS bus_types (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(40) NOT NULL,
  layout ENUM('2+1','2+2') NOT NULL,
  seat_count SMALLINT UNSIGNED NOT NULL,
  seat_map_json JSON NOT NULL,
  UNIQUE KEY uq_bus_types_name (name),
  KEY idx_bus_types_layout (layout),
  CONSTRAINT chk_bus_types_seat_count CHECK (seat_count > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS buses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bus_type_id SMALLINT UNSIGNED NOT NULL,
  plate VARCHAR(15) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_buses_plate (plate),
  KEY idx_buses_active_type (is_active, bus_type_id),
  CONSTRAINT fk_bus_type FOREIGN KEY (bus_type_id) REFERENCES bus_types(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS trips (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  route_id SMALLINT UNSIGNED NOT NULL,
  bus_id BIGINT UNSIGNED NOT NULL,
  departure_at DATETIME NOT NULL,
  arrival_at DATETIME NOT NULL,
  fare_kurus INT UNSIGNED NOT NULL,
  status ENUM('active','cancelled','completed') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_trip_search (departure_at, status),
  KEY idx_trip_route_dep (route_id, departure_at, status),
  KEY idx_trip_bus_window (bus_id, status, departure_at, arrival_at),
  CONSTRAINT chk_trip_times CHECK (arrival_at > departure_at),
  CONSTRAINT chk_trip_fare CHECK (fare_kurus > 0),
  CONSTRAINT fk_trip_route FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_trip_bus FOREIGN KEY (bus_id) REFERENCES buses(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  payment_status ENUM('simulated','refunded') NOT NULL DEFAULT 'simulated',
  total_kurus INT UNSIGNED NOT NULL,
  card_last4 CHAR(4) NOT NULL,
  KEY idx_orders_user (user_id, created_at),
  CONSTRAINT fk_order_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS passengers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  identity_number CHAR(11) NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  gender ENUM('female','male','other') NOT NULL,
  KEY idx_passenger_identity (identity_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS tickets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pnr CHAR(8) NOT NULL,
  order_id BIGINT UNSIGNED NOT NULL,
  trip_id BIGINT UNSIGNED NOT NULL,
  passenger_id BIGINT UNSIGNED NOT NULL,
  seat_number SMALLINT UNSIGNED NOT NULL,
  from_stop SMALLINT UNSIGNED NOT NULL,
  to_stop SMALLINT UNSIGNED NOT NULL,
  fare_kurus INT UNSIGNED NOT NULL,
  status ENUM('active','cancelled') NOT NULL DEFAULT 'active',
  refund_kurus INT UNSIGNED NOT NULL DEFAULT 0,
  sold_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tickets_pnr (pnr),
  KEY idx_ticket_trip_segment (trip_id, seat_number, from_stop, to_stop, status),
  KEY idx_ticket_order_status (order_id, status),
  KEY idx_ticket_sold_at (sold_at, status),
  CONSTRAINT chk_ticket_stop_range CHECK (from_stop < to_stop),
  CONSTRAINT chk_ticket_seat_positive CHECK (seat_number > 0),
  CONSTRAINT fk_ticket_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_ticket_trip FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_ticket_passenger FOREIGN KEY (passenger_id) REFERENCES passengers(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS seat_locks (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  trip_id BIGINT UNSIGNED NOT NULL,
  seat_number SMALLINT UNSIGNED NOT NULL,
  session_id VARCHAR(128) NOT NULL,
  from_stop SMALLINT UNSIGNED NOT NULL,
  to_stop SMALLINT UNSIGNED NOT NULL,
  expires_at DATETIME NOT NULL,
  KEY idx_lock_trip_seat (trip_id, seat_number, expires_at),
  KEY idx_lock_session (session_id, trip_id, seat_number),
  CONSTRAINT chk_lock_stop_range CHECK (from_stop < to_stop),
  CONSTRAINT chk_lock_seat_positive CHECK (seat_number > 0),
  CONSTRAINT fk_lock_trip FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Notlar:
-- 1) from_stop ve to_stop alanları ilgili seferin güzergâhındaki route_stops.stop_order sıra numaralarını (0 tabanlı) temsil eder.
-- 2) Etap çakışma kuralı yarı açık aralıktır: a.from_stop < b.to_stop AND b.from_stop < a.to_stop.
-- 3) Bilet ve sipariş tutarları satış anındaki kuruş snapshot'larıdır; sonradan yapılan tarife değişiklikleri geçmiş biletleri değiştirmez.
-- 4) Aynı yolcu farklı seferlerde tekrar bilet alabileceğinden passengers.identity_number üzerinde UNIQUE kısıt yoktur; sorgu performansı için indeks tanımlıdır.
