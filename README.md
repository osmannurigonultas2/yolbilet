# YolBilet – Otobüs Bilet Rezervasyon ve Satış Sistemi

Şehirler arası otobüs seferi arama (ara duraklar dâhil), 2+1 / 2+2 koltuk planında 600 saniyelik geçici koltuk kilidiyle koltuk seçimi, etap bazlı karşı cinsiyet ve T.C. Kimlik doğrulama kuralları, simüle ödeme, PNR bilet sorgulama/iptal (kademeli iade) ve yönetici filo/sefer/rapor ekranlarını sunan framework'süz katmanlı PHP + MySQL web uygulaması.

## Gereksinimler

- **PHP:** 8.2 veya üzeri (test edilen: PHP 8.3.28)
- **PHP Eklentileri:** `pdo_mysql`, `json`
- **Veritabanı:** MySQL 8.0+ / MariaDB 10.6+ (test edilen: MySQL 8.4.7, InnoDB, `utf8mb4`)
- **Paket Yöneticisi:** Composer 2
- **Web Sunucusu:** Apache 2.4 (`mod_rewrite` etkin, ör. WampServer) veya PHP yerleşik geliştirme sunucusu

## Temiz Kurulum Adımları

1. **Bağımlılıkları kurun:**
   ```powershell
   composer install
   ```

2. **Ortam dosyasını oluşturun:**
   `.env.example` dosyasını `.env` olarak kopyalayın ve yerel MySQL bilgilerinizi girin (`.env` dosyası `.gitignore` içindedir, paylaşılmamalıdır):
   ```env
   APP_ENV=local
   APP_TIMEZONE=Europe/Istanbul
   APP_STORAGE=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=otobus_bilet
   DB_USER=root
   DB_PASSWORD=
   ```

3. **Veritabanını oluşturun:**
   phpMyAdmin veya MySQL CLI üzerinden `otobus_bilet` veritabanını oluşturun:
   ```sql
   CREATE DATABASE IF NOT EXISTS otobus_bilet
     CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
   USE otobus_bilet;
   ```

4. **Şema, migration ve seed dosyalarını sırasıyla yükleyin (`otobus_bilet` seçiliyken):**
   1. `database/schema.sql` (veya `database/migrations/001_initial_schema.sql`) — 11 ana tabloyu oluşturur.
   2. `database/migrations/002_constraints_and_indexes.sql` — idempotent kısıt ve indeks doğrulamasını uygular.
   3. `database/seed.sql` — 2 demo kullanıcı, 50 şehir, 8 güzergâh (4'ü ara duraklı), 20 durak, 2 otobüs tipi, 8 otobüs, **50 ileri tarihli çakışmasız aktif sefer** ve 2 demo bilet yükler (`INSERT IGNORE` ile tekrar çalıştırılabilir).

5. **Uygulamayı başlatın:**
   - **WampServer / Apache:** Apache ve MySQL'i başlatın, tarayıcıdan `http://localhost/<klasor-adi>/public/` adresini açın (veya Apache VirtualHost `DocumentRoot`'u `public/` olarak ayarlayın).
   - **Alternatif (PHP yerleşik sunucu):**
     ```powershell
     php -S 127.0.0.1:8000 -t public
     ```

## Demo Hesaplar ve Örnek Veriler

> **Uyarı:** Aşağıdaki hesaplar yalnızca yerel geliştirme ve sunum amaçlı demo verileridir; gerçek ortamda değiştirilmelidir. Parolalar veritabanında `password_hash()` (bcrypt) ile saklanır.

- **Yönetici (`admin`):** `admin@otobus.test` / `Admin123!`
- **Yolcu (`passenger`):** `yolcu@otobus.test` / `Yolcu123!`
- **Örnek Biletler (`yolcu@otobus.test` hesabına bağlı):**
  - PNR: `DEMO2026` · Sentetik test TCKN: `10000000146` (İstanbul → Ankara, Koltuk 5, 900,00 ₺)
  - PNR: `DEMO2027` · Sentetik test TCKN: `10000000146` (İstanbul → Sivas, Koltuk 8, 1.400,00 ₺)

## Test ve Kalite Komutları

MySQL entegrasyon testleri izole `otobus_bilet_test` veritabanını kullanır (kurulumu `otobus_bilet` ile aynı 3 SQL adımıyla yapılır; demo veritabanına dokunmaz):

```powershell
composer test        # PHPUnit (Birim + MySQL PDO Entegrasyon testleri)
composer analyse     # PHPStan (Level 5 statik analiz)
composer format      # PHP-CS-Fixer (PSR-12 kod stili)
```

Yalnızca birim testleri veya yalnızca MySQL entegrasyon testleri:
```powershell
php vendor/bin/phpunit --testsuite Unit
php vendor/bin/phpunit --testsuite Integration
```

## Kapsam Notu

- Gerçek banka/ödeme sağlayıcısı, SMS ve e-posta gönderimi bulunmamaktadır; ödeme akışı simülasyondur. Tam kart numarası ve CVV veritabanına veya günlüklere kaydedilmez; yalnızca son 4 hane tutulur.
- `APP_STORAGE=json` modu alternatif demo/yedek katman olarak korunmuştur (`database/json_seed.json`).

## Dokümantasyon

- [docs/README.md](docs/README.md) — Ayrıntılı kurulum ve ortam notları
- [docs/srs.md](docs/srs.md) ve [docs/srs-kaynak.pdf](docs/srs-kaynak.pdf) — Yazılım gereksinimleri (FR-01–FR-31, NFR-01–NFR-18)
- [docs/tasarim.md](docs/tasarim.md) — Mimari, tasarım desenleri ve güncel ER diyagramı ([docs/er-diyagrami.mmd](docs/er-diyagrami.mmd), [docs/er_diyagrami.png](docs/er_diyagrami.png))
- [docs/izlenebilirlik.md](docs/izlenebilirlik.md) — Gereksinim–test izlenebilirlik matrisi
- [docs/test-raporu.md](docs/test-raporu.md) — Birim, MySQL entegrasyon, canlı HTTP ve tarayıcı test sonuçları
- [docs/guvenlik.md](docs/guvenlik.md) — Güvenlik önlemleri ve kontrol listesi
- [docs/surec-raporu.md](docs/surec-raporu.md) — Geliştirme, SQL geçişi ve düzeltme süreci
- [docs/ai-gunlugu.md](docs/ai-gunlugu.md) — Yapay zekâ kullanım günlüğü
- [docs/proje-denetim-raporu.md](docs/proje-denetim-raporu.md) — Kapsamlı teknik denetim ve düzeltme özeti
- [docs/son-satin-alma-dogrulama.md](docs/son-satin-alma-dogrulama.md) — Canlı satın alınan biletin PNR, Biletlerim ve yönetici raporu doğrulaması
- [docs/YolBilet-Sunum.pptx](docs/YolBilet-Sunum.pptx) — 13 slaytlık proje, veritabanı ve test sunumu
