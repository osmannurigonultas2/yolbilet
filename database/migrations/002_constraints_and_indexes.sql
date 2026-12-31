-- Migration 002: Eski şemadan yükseltme ve idempotent kısıt/indeks doğrulaması
-- Temiz kurulumdan (001_initial_schema.sql veya schema.sql) sonra tekrar çalıştırıldığında hata vermez.

SET NAMES utf8mb4;
SET time_zone = '+03:00';

-- 1) Eski anlamsız passengers(identity_number, id) unique anahtarını kaldır (varsa)
SET @sql := (
  SELECT IF(
    EXISTS (
      SELECT 1 FROM information_schema.STATISTICS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'passengers' AND INDEX_NAME = 'uq_passenger_identity_order'
    ),
    'ALTER TABLE passengers DROP INDEX uq_passenger_identity_order',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2) passengers.identity_number indeksi (yoksa ekle)
SET @sql := (
  SELECT IF(
    NOT EXISTS (
      SELECT 1 FROM information_schema.STATISTICS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'passengers' AND INDEX_NAME = 'idx_passenger_identity'
    ),
    'ALTER TABLE passengers ADD KEY idx_passenger_identity (identity_number)',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 3) seat_locks oturum indeksi (yoksa ekle)
SET @sql := (
  SELECT IF(
    NOT EXISTS (
      SELECT 1 FROM information_schema.STATISTICS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'seat_locks' AND INDEX_NAME = 'idx_lock_session'
    ),
    'ALTER TABLE seat_locks ADD KEY idx_lock_session (session_id, trip_id, seat_number)',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 4) tickets sipariş/durum ve satış tarihi indeksleri (yoksa ekle)
SET @sql := (
  SELECT IF(
    NOT EXISTS (
      SELECT 1 FROM information_schema.STATISTICS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tickets' AND INDEX_NAME = 'idx_ticket_order_status'
    ),
    'ALTER TABLE tickets ADD KEY idx_ticket_order_status (order_id, status)',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    NOT EXISTS (
      SELECT 1 FROM information_schema.STATISTICS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tickets' AND INDEX_NAME = 'idx_ticket_sold_at'
    ),
    'ALTER TABLE tickets ADD KEY idx_ticket_sold_at (sold_at, status)',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 5) trips güzergâh ve otobüs zaman aralığı indeksleri (yoksa ekle)
SET @sql := (
  SELECT IF(
    NOT EXISTS (
      SELECT 1 FROM information_schema.STATISTICS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'trips' AND INDEX_NAME = 'idx_trip_route_dep'
    ),
    'ALTER TABLE trips ADD KEY idx_trip_route_dep (route_id, departure_at, status)',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    NOT EXISTS (
      SELECT 1 FROM information_schema.STATISTICS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'trips' AND INDEX_NAME = 'idx_trip_bus_window'
    ),
    'ALTER TABLE trips ADD KEY idx_trip_bus_window (bus_id, status, departure_at, arrival_at)',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 6) Geçersiz durak aralığı CHECK kısıtları (yoksa ekle)
SET @sql := (
  SELECT IF(
    NOT EXISTS (
      SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
      WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'tickets' AND CONSTRAINT_NAME = 'chk_ticket_stop_range'
    ),
    'ALTER TABLE tickets ADD CONSTRAINT chk_ticket_stop_range CHECK (from_stop < to_stop)',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    NOT EXISTS (
      SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
      WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'seat_locks' AND CONSTRAINT_NAME = 'chk_lock_stop_range'
    ),
    'ALTER TABLE seat_locks ADD CONSTRAINT chk_lock_stop_range CHECK (from_stop < to_stop)',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
