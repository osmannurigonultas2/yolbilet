-- YolBilet Örnek Veri (Seed) Betiği
-- Seçili veritabanı üzerinde çalışır (ör. otobus_bilet veya otobus_bilet_test).
-- Tekrar çalıştırılabilir (idempotent): INSERT IGNORE kullanır; mevcut kullanıcı ve bilet verilerini ezmez.
-- İçerik: 2 demo kullanıcı (admin + yolcu), 50 şehir, 8 güzergâh (4'ü ara duraklı), 20 durak,
--         2 otobüs tipi (2+1 ve 2+2), 8 otobüs, 50 ileri tarihli çakışmasız aktif sefer,
--         2 demo sipariş ve yolcu hesabına bağlı 2 demo bilet (DEMO2026, DEMO2027).

SET NAMES utf8mb4;
SET time_zone = '+03:00';

-- Demo kullanıcılar (yerel geliştirme/demo amaçlı):
--   Yönetici: admin@otobus.test / Admin123!
--   Yolcu:    yolcu@otobus.test / Yolcu123!
INSERT IGNORE INTO users (id, full_name, email, password_hash, role) VALUES
(1, 'Sistem Yöneticisi', 'admin@otobus.test', '$2y$10$GLB0vI7E3bTmDJPtA3nhluHkikuXe5piFOm39qrNQgEfekwk23y0e', 'admin'),
(2, 'Demo Yolcu', 'yolcu@otobus.test', '$2y$10$c.wvnRjUpQPaprzfEfsDwOP93A.7s5b2sLNMpBCDgKZ2qzmB/BiGi', 'passenger');

-- 50 Türkiye şehri
INSERT IGNORE INTO cities (id, name) VALUES
(1,'İstanbul'),(2,'Ankara'),(3,'Sivas'),(4,'İzmir'),(5,'Bursa'),(6,'Antalya'),(7,'Eskişehir'),(8,'Konya'),
(9,'Adana'),(10,'Şanlıurfa'),(11,'Gaziantep'),(12,'Kocaeli'),(13,'Mersin'),(14,'Diyarbakır'),(15,'Hatay'),(16,'Manisa'),
(17,'Kayseri'),(18,'Samsun'),(19,'Balıkesir'),(20,'Tekirdağ'),(21,'Aydın'),(22,'Kahramanmaraş'),(23,'Sakarya'),(24,'Van'),
(25,'Muğla'),(26,'Denizli'),(27,'Mardin'),(28,'Trabzon'),(29,'Ordu'),(30,'Malatya'),(31,'Afyonkarahisar'),(32,'Erzurum'),
(33,'Batman'),(34,'Adıyaman'),(35,'Tokat'),(36,'Elazığ'),(37,'Zonguldak'),(38,'Çanakkale'),(39,'Şırnak'),(40,'Kütahya'),
(41,'Osmaniye'),(42,'Çorum'),(43,'Ağrı'),(44,'Giresun'),(45,'Isparta'),(46,'Aksaray'),(47,'Edirne'),(48,'Düzce'),
(49,'Yozgat'),(50,'Muş');

-- 8 güzergâh (4'ü ara duraklı)
INSERT IGNORE INTO routes (id, name, is_active) VALUES
(1, 'İstanbul – Ankara – Sivas', 1),
(2, 'İstanbul – Bursa', 1),
(3, 'Ankara – Konya – Antalya', 1),
(4, 'İzmir – Eskişehir – Ankara', 1),
(5, 'Bursa – Ankara', 1),
(6, 'Sivas – Ankara', 1),
(7, 'Antalya – İzmir', 1),
(8, 'İstanbul – Eskişehir – İzmir', 1);

-- 20 güzergâh durağı (etap ücretleri kuruş cinsinden, süreler dakika offset)
INSERT IGNORE INTO route_stops (route_id, city_id, stop_order, departure_offset_minutes, segment_fare_kurus) VALUES
(1, 1, 0, 0,   90000), (1, 2, 1, 360, 50000), (1, 3, 2, 660, 0),
(2, 1, 0, 0,   30000), (2, 5, 1, 240, 0),
(3, 2, 0, 0,   45000), (3, 8, 1, 240, 55000), (3, 6, 2, 600, 0),
(4, 4, 0, 0,   65000), (4, 7, 1, 300, 35000), (4, 2, 2, 660, 0),
(5, 5, 0, 0,   55000), (5, 2, 1, 360, 0),
(6, 3, 0, 0,   50000), (6, 2, 1, 360, 0),
(7, 6, 0, 0,   70000), (7, 4, 1, 660, 0),
(8, 1, 0, 0,   60000), (8, 7, 1, 300, 45000), (8, 4, 2, 660, 0);

-- 2 otobüs tipi (2+1 ve 2+2)
INSERT IGNORE INTO bus_types (id, name, layout, seat_count, seat_map_json) VALUES
(1, 'Standart 2+1', '2+1', 27, JSON_OBJECT('rows', 9, 'seats_per_row', 3, 'aisle_after', 2)),
(2, 'Standart 2+2', '2+2', 40, JSON_OBJECT('rows', 10, 'seats_per_row', 4, 'aisle_after', 2));

-- 8 otobüs (4 adet 2+1, 4 adet 2+2)
INSERT IGNORE INTO buses (id, bus_type_id, plate, is_active) VALUES
(1, 1, '34 ABC 123', 1),
(2, 2, '06 DEF 456', 1),
(3, 1, '06 GHI 789', 1),
(4, 2, '35 JKL 012', 1),
(5, 1, '16 MNO 345', 1),
(6, 2, '34 PQR 678', 1),
(7, 1, '16 STU 901', 1),
(8, 2, '07 VWX 234', 1);

-- 50 adet gerçek, ileri tarihli, 8 güzergâha dengeli (7+7+6+6+6+6+6+6=50) dağıtılmış,
-- otobüs çakışması olmayan, güzergâh offset süresine ve etap toplam ücretine tam uyumlu örnek sefer:
INSERT IGNORE INTO trips (id, route_id, bus_id, departure_at, arrival_at, fare_kurus, status) VALUES
-- Güzergâh 1: İstanbul – Ankara – Sivas (7 sefer, 660 dk, 140.000 kr = 1.400 ₺)
(1,  1, 1, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 1 DAY),  '21:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 1 DAY),  '21:00:00'), INTERVAL 660 MINUTE), 140000, 'active'),
(2,  1, 2, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 2 DAY),  '22:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 2 DAY),  '22:00:00'), INTERVAL 660 MINUTE), 140000, 'active'),
(3,  1, 1, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 5 DAY),  '09:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 5 DAY),  '09:00:00'), INTERVAL 660 MINUTE), 140000, 'active'),
(4,  1, 2, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 9 DAY),  '21:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 9 DAY),  '21:30:00'), INTERVAL 660 MINUTE), 140000, 'active'),
(5,  1, 1, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 14 DAY), '20:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 14 DAY), '20:00:00'), INTERVAL 660 MINUTE), 140000, 'active'),
(6,  1, 2, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 20 DAY), '21:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 20 DAY), '21:00:00'), INTERVAL 660 MINUTE), 140000, 'active'),
(7,  1, 1, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 26 DAY), '22:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 26 DAY), '22:00:00'), INTERVAL 660 MINUTE), 140000, 'active'),

-- Güzergâh 2: İstanbul – Bursa (7 sefer, 240 dk, 30.000 kr = 300 ₺)
(8,  2, 5, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 1 DAY),  '09:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 1 DAY),  '09:00:00'), INTERVAL 240 MINUTE), 30000, 'active'),
(9,  2, 6, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 3 DAY),  '14:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 3 DAY),  '14:00:00'), INTERVAL 240 MINUTE), 30000, 'active'),
(10, 2, 5, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 6 DAY),  '08:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 6 DAY),  '08:30:00'), INTERVAL 240 MINUTE), 30000, 'active'),
(11, 2, 6, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 11 DAY), '15:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 11 DAY), '15:00:00'), INTERVAL 240 MINUTE), 30000, 'active'),
(12, 2, 5, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 16 DAY), '10:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 16 DAY), '10:00:00'), INTERVAL 240 MINUTE), 30000, 'active'),
(13, 2, 6, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 21 DAY), '17:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 21 DAY), '17:30:00'), INTERVAL 240 MINUTE), 30000, 'active'),
(14, 2, 5, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 27 DAY), '09:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 27 DAY), '09:30:00'), INTERVAL 240 MINUTE), 30000, 'active'),

-- Güzergâh 3: Ankara – Konya – Antalya (6 sefer, 600 dk, 100.000 kr = 1.000 ₺)
(15, 3, 3, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 1 DAY),  '22:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 1 DAY),  '22:00:00'), INTERVAL 600 MINUTE), 100000, 'active'),
(16, 3, 4, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 4 DAY),  '21:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 4 DAY),  '21:00:00'), INTERVAL 600 MINUTE), 100000, 'active'),
(17, 3, 3, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 10 DAY), '20:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 10 DAY), '20:30:00'), INTERVAL 600 MINUTE), 100000, 'active'),
(18, 3, 4, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 15 DAY), '22:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 15 DAY), '22:00:00'), INTERVAL 600 MINUTE), 100000, 'active'),
(19, 3, 3, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 22 DAY), '21:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 22 DAY), '21:00:00'), INTERVAL 600 MINUTE), 100000, 'active'),
(20, 3, 4, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 28 DAY), '20:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 28 DAY), '20:00:00'), INTERVAL 600 MINUTE), 100000, 'active'),

-- Güzergâh 4: İzmir – Eskişehir – Ankara (6 sefer, 660 dk, 100.000 kr = 1.000 ₺)
(21, 4, 4, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 2 DAY),  '20:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 2 DAY),  '20:00:00'), INTERVAL 660 MINUTE), 100000, 'active'),
(22, 4, 3, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 7 DAY),  '19:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 7 DAY),  '19:30:00'), INTERVAL 660 MINUTE), 100000, 'active'),
(23, 4, 4, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 12 DAY), '20:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 12 DAY), '20:00:00'), INTERVAL 660 MINUTE), 100000, 'active'),
(24, 4, 3, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 17 DAY), '21:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 17 DAY), '21:00:00'), INTERVAL 660 MINUTE), 100000, 'active'),
(25, 4, 4, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 23 DAY), '19:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 23 DAY), '19:00:00'), INTERVAL 660 MINUTE), 100000, 'active'),
(26, 4, 3, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 29 DAY), '20:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 29 DAY), '20:30:00'), INTERVAL 660 MINUTE), 100000, 'active'),

-- Güzergâh 5: Bursa – Ankara (6 sefer, 360 dk, 55.000 kr = 550 ₺)
(27, 5, 7, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 2 DAY),  '08:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 2 DAY),  '08:00:00'), INTERVAL 360 MINUTE), 55000, 'active'),
(28, 5, 8, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 6 DAY),  '13:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 6 DAY),  '13:00:00'), INTERVAL 360 MINUTE), 55000, 'active'),
(29, 5, 7, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 11 DAY), '09:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 11 DAY), '09:00:00'), INTERVAL 360 MINUTE), 55000, 'active'),
(30, 5, 8, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 16 DAY), '14:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 16 DAY), '14:30:00'), INTERVAL 360 MINUTE), 55000, 'active'),
(31, 5, 7, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 22 DAY), '08:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 22 DAY), '08:30:00'), INTERVAL 360 MINUTE), 55000, 'active'),
(32, 5, 8, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 27 DAY), '15:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 27 DAY), '15:00:00'), INTERVAL 360 MINUTE), 55000, 'active'),

-- Güzergâh 6: Sivas – Ankara (6 sefer, 360 dk, 50.000 kr = 500 ₺)
(33, 6, 7, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 3 DAY),  '08:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 3 DAY),  '08:30:00'), INTERVAL 360 MINUTE), 50000, 'active'),
(34, 6, 8, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 8 DAY),  '12:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 8 DAY),  '12:00:00'), INTERVAL 360 MINUTE), 50000, 'active'),
(35, 6, 7, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 13 DAY), '09:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 13 DAY), '09:00:00'), INTERVAL 360 MINUTE), 50000, 'active'),
(36, 6, 8, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 18 DAY), '14:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 18 DAY), '14:00:00'), INTERVAL 360 MINUTE), 50000, 'active'),
(37, 6, 7, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 24 DAY), '10:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 24 DAY), '10:00:00'), INTERVAL 360 MINUTE), 50000, 'active'),
(38, 6, 8, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 29 DAY), '13:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 29 DAY), '13:30:00'), INTERVAL 360 MINUTE), 50000, 'active'),

-- Güzergâh 7: Antalya – İzmir (6 sefer, 660 dk, 70.000 kr = 700 ₺)
(39, 7, 8, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 1 DAY),  '21:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 1 DAY),  '21:00:00'), INTERVAL 660 MINUTE), 70000, 'active'),
(40, 7, 7, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 5 DAY),  '20:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 5 DAY),  '20:00:00'), INTERVAL 660 MINUTE), 70000, 'active'),
(41, 7, 8, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 10 DAY), '21:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 10 DAY), '21:30:00'), INTERVAL 660 MINUTE), 70000, 'active'),
(42, 7, 7, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 15 DAY), '20:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 15 DAY), '20:30:00'), INTERVAL 660 MINUTE), 70000, 'active'),
(43, 7, 8, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 20 DAY), '21:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 20 DAY), '21:00:00'), INTERVAL 660 MINUTE), 70000, 'active'),
(44, 7, 7, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 25 DAY), '22:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 25 DAY), '22:00:00'), INTERVAL 660 MINUTE), 70000, 'active'),

-- Güzergâh 8: İstanbul – Eskişehir – İzmir (6 sefer, 660 dk, 105.000 kr = 1.050 ₺)
(45, 8, 6, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 2 DAY),  '19:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 2 DAY),  '19:00:00'), INTERVAL 660 MINUTE), 105000, 'active'),
(46, 8, 5, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 4 DAY),  '19:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 4 DAY),  '19:30:00'), INTERVAL 660 MINUTE), 105000, 'active'),
(47, 8, 6, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 8 DAY),  '20:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 8 DAY),  '20:00:00'), INTERVAL 660 MINUTE), 105000, 'active'),
(48, 8, 5, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 13 DAY), '19:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 13 DAY), '19:00:00'), INTERVAL 660 MINUTE), 105000, 'active'),
(49, 8, 6, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 18 DAY), '20:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 18 DAY), '20:30:00'), INTERVAL 660 MINUTE), 105000, 'active'),
(50, 8, 5, TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 24 DAY), '19:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURRENT_DATE(), INTERVAL 24 DAY), '19:30:00'), INTERVAL 660 MINUTE), 105000, 'active');

-- Demo siparişler (yolcu@otobus.test -> user_id = 2)
INSERT IGNORE INTO orders (id, user_id, payment_status, total_kurus, card_last4) VALUES
(1, 2, 'simulated', 90000,  '4242'),
(2, 2, 'simulated', 140000, '4242');

-- Demo yolcular (sentetik test TCKN: 10000000146)
INSERT IGNORE INTO passengers (id, identity_number, full_name, gender) VALUES
(1, '10000000146', 'Demo Yolcu', 'female'),
(2, '10000000146', 'Demo Yolcu', 'female');

-- Demo biletler (PNR sorgulama, Biletlerim ve etap bazlı doluluk senaryoları için)
-- DEMO2026: Sefer #1 (İstanbul–Ankara–Sivas), Koltuk 5, İstanbul(0) -> Ankara(1) etabında dolu (Ankara -> Sivas boş!)
-- DEMO2027: Sefer #2 (İstanbul–Ankara–Sivas), Koltuk 8, İstanbul(0) -> Sivas(2) tam etap dolu
INSERT IGNORE INTO tickets (id, pnr, order_id, trip_id, passenger_id, seat_number, from_stop, to_stop, fare_kurus, status, refund_kurus) VALUES
(1, 'DEMO2026', 1, 1, 1, 5, 0, 1, 90000,  'active', 0),
(2, 'DEMO2027', 2, 2, 2, 8, 0, 2, 140000, 'active', 0);
