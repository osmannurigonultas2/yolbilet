# YolBilet — Ayrıntılı Kurulum ve Çalıştırma Kılavuzu

## Ortam ve Sürümler
- **İşletim Sistemi / Sunucu:** Windows + WampServer 3.4.0 (Apache 2.4.65)
- **PHP:** 8.3.28 (`>= 8.2` zorunlu; `pdo_mysql`, `json` eklentileri etkin)
- **Veritabanı:** MySQL 8.4.7 (`InnoDB`, `utf8mb4_turkish_ci`, oturum saat dilimi `+03:00`)
- **Araçlar:** Composer 2, PHPUnit 11, PHPStan 2.3, PHP-CS-Fixer 3

## Kurulum Sırası
1. Proje kökünde `composer install` çalıştırın.
2. MySQL'de `otobus_bilet` veritabanını `utf8mb4_turkish_ci` karşılaştırmasıyla oluşturun.
3. Sırasıyla şu SQL dosyalarını `otobus_bilet` veritabanı seçiliyken yükleyin:
   - `database/schema.sql` *(veya eşdeğeri `database/migrations/001_initial_schema.sql`)*
   - `database/migrations/002_constraints_and_indexes.sql`
   - `database/seed.sql`
4. `.env.example` dosyasını `.env` olarak kopyalayın (`APP_STORAGE=mysql`, `DB_NAME=otobus_bilet`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_USER`, `DB_PASSWORD`). `.env` git'e eklenmez.
5. WampServer Apache + MySQL servislerini başlatıp `http://localhost/otob%C3%BCsuygulamas%C4%B1_g%C3%BCncel/public/` adresini açın. *(Not: Türkçe karakterli klasör yollarında Windows MySQL CLI `SOURCE` komutu sorun çıkarabilir; phpMyAdmin İçe Aktar veya PHP PDO üzerinden yükleme sorunsuz çalışır.)*

## İzole Test Veritabanı (`otobus_bilet_test`)
`tests/MysqlIntegrationTest.php` gerçek MySQL PDO testlerini `otobus_bilet_test` üzerinde koşar ve demo `otobus_bilet` veritabanına dokunmaz:
```sql
CREATE DATABASE IF NOT EXISTS otobus_bilet_test CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
```
Ardından `schema.sql`, `002_constraints_and_indexes.sql` ve `seed.sql` dosyalarını `otobus_bilet_test` içine yükleyip `composer test` çalıştırın.

## Demo Hesaplar
- **Yönetici:** `admin@otobus.test` / `Admin123!`
- **Yolcu:** `yolcu@otobus.test` / `Yolcu123!`
- **Demo Biletler:** `DEMO2026` ve `DEMO2027` (Sentetik test TCKN: `10000000146`, gerçek kişi verisi değildir)

## JSON Demo Modu
MySQL olmadan hızlı demo için `.env` içinde `APP_STORAGE=json` ayarlanabilir (`database/json_seed.json` -> `storage/app.json`). Gerçek ödeme, SMS ve e-posta entegrasyonu yoktur.
