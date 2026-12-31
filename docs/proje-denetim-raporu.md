# YolBilet – Kapsamlı Proje Denetim Raporu

- **Denetim Tarihi:** 23 Aralık 2026
- **Proje Adı:** YolBilet – Otobüs Bilet Rezervasyon ve Satış Sistemi
- **İncelenen Proje Dizini:** `c:\wamp64\www\otobüsuygulaması_güncel`
- **Referans Standart / SRS Dizini:** `c:\Users\msi\Documents\Yazılım Mühendisliği\3. sınıf\1. dönem\php programlama\otobüsuygulaması_güncel`
- **Denetim Kapsamı:** Salt-okunur kaynak kod analizi, SQL şema/seed/canlı veritabanı incelemesi, PHPUnit/PHPStan/PSR-12 kontrolleri, canlı HTTP & gerçek tarayıcı (T01–T20) testleri ve 3. Aşama teslim şartları uyumluluk denetimi. *(Bu denetimde hiçbir uygulama kodu veya veritabanı şeması değiştirilmemiştir.)*

---

## 1. Projenin Genel Tanıtımı

**YolBilet**, şehirler arası otobüs firmaları için geliştirilmiş; yolcuların ara duraklar dâhil sefer arayabildiği, 2+1 ve 2+2 koltuk planlarında geçici koltuk kilidiyle koltuk seçebildiği, yan yana karşı cinsiyet ve T.C. Kimlik doğrulama kurallarına tabi olarak simüle ödeme ile PNR kodlu bilet alabildiği, PNR + TCKN veya üye hesabı üzerinden bilet sorgulayıp kademeli iade politikasıyla iptal edebildiği; yöneticilerin ise güzergâh, otobüs, tekil/7 günlük toplu sefer ve özet satış/doluluk raporlarını yönetebildiği saf PHP (framework'süz) bir web uygulamasıdır.

- **Kullanıcı Rolleri:**
  1. **Ziyaretçi (Oturumsuz):** Ana sayfa, sefer arama, koltuk seçimi/kilitleme, üyeliksiz simüle bilet satın alma, PNR + TCKN ile bilet sorgulama/iptal, kayıt ve giriş.
  2. **Yolcu (`passenger`):** Ziyaretçi haklarına ek olarak `/tickets/mine` ekranında kendi hesabıyla aldığı biletleri listeleme ve iptal etme.
  3. **Yönetici (`admin`):** Tüm yolcu haklarına ek olarak `/admin` yönetim paneli (özet metrikler, güzergâh ekleme, otobüs ekleme, tekil/7 günlük sefer oluşturma, sefer düzenleme ve satıştan kaldırma).
- **Kapsam Sınırı:** Gerçek ödeme entegrasyonu, SMS/e-posta bildirimi ve dinamik fiyatlandırma kapsam dışıdır; ödeme simüle edilmektedir.

---

## 2. Mevcut Mimari

Uygulama framework kullanmadan **katmanlı MVC-benzeri + Repository/Service** mimarisiyle tasarlanmıştır:

```text
public/index.php
  └─> App\Core\Application::fromEnvironment()
        ├─> App\Core\Router (URL eşleme, rol kontrolü, POST CSRF doğrulaması)
        ├─> App\Controller\* (Home, Auth, Trip, Ticket, Admin)
        ├─> App\Service\* (İş kuralları: Trip, Catalog, SeatInventory, SeatLock, SeatAvailability,
        │                  TicketPurchase, Ticket, Auth, Admin, GenderRule, TcknValidator,
        │                  SeatLimit, PnrGenerator, RefundPolicy + Strategy'ler, TripBatch, IdentityMasker)
        ├─> App\Repository\*Interface
        │     ├─> App\Repository\Pdo\* (MySQL 8.4 — APP_STORAGE=mysql)
        │     └─> App\Repository\Json\* (storage/app.json — APP_STORAGE=json)
        └─> App\Core\View -> views/layouts/main.php + views/**/*.php
```

- **Kullanılan Tasarım Desenleri:**
  1. **Repository Deseni:** 6 repository arayüzü (`Admin`, `Catalog`, `SeatLock`, `Ticket`, `Trip`, `User`) ve bunların `Pdo` ile `Json` uyarlamaları.
  2. **Strategy Deseni:** `RefundStrategyInterface` üzerinden `FullRefundPolicy` (>24 saat %100), `HalfRefundPolicy` (6–24 saat %50) ve `NoRefundPolicy` (<6 saat %0).
  3. **Dependency Injection (Bağımlılık Enjeksiyonu):** Servisler repository, `ClockInterface` (`SystemClock`/`MockClock`) ve kural nesnelerini kurucudan alır.
- **Mimari Tutarsızlıklar:**
  - `src/Model/` altında 8 alan sınıfı (`Bus`, `City`, `Passenger`, `Route`, `SeatLock`, `Ticket`, `Trip`, `User`) tanımlanmış olsa da uygulamanın **hiçbir yerinde** kullanılmamaktadır (tüm katmanlar `array` döndürür).
  - `src/Service/AccessControlService.php` gerçek uygulamada kullanılmamaktadır (`Router.php` rol kontrolünü kendi yapar); yalnızca `tests/CoreBusinessRulesTest.php` içinde test edilmektedir.
  - `Application::fromEnvironment()` (`src/Core/Application.php:57-58`) `APP_STORAGE=mysql` seçili olsa dahi her HTTP isteğinde `new JsonStore($root.'/storage/app.json', $seed)` nesnesini oluşturmaktadır.
  - Hocanın 11. proje kartında belirtilen PHP 8.1+ `enum` tipi kaynak kodda hiç kullanılmamıştır (yalnızca SQL şemasında `ENUM` sütunları vardır).

---

## 3. Teknolojiler

| Katman / Alan | Teknoloji / Sürüm (Doğrulanan) |
|---|---|
| Sunucu Ortamı | Windows + WampServer, Apache 2.4.65 (Win64) |
| Arka Uç Dili | PHP 8.3.28 (`composer.json` şartı: `>=8.2`, `ext-pdo`, `ext-json`) |
| Veritabanı | MySQL 8.4.7 (`utf8mb4`, `InnoDB`, `+03:00` oturum saat dilimi) |
| Paket / Autoload | Composer 2, PSR-4 (`App\` → `src/`, `Tests\` → `tests/`) |
| Ön Yüz | HTML5, Bootstrap 5.3.3 (CDN), özel CSS (`public/assets/css/app.css`), vanilla ES6 JS (`public/assets/js/app.js`) |
| Kalite / Test Araçları | PHPUnit 11.5.58, PHPStan 2.3 (level 5), PHP-CS-Fixer 3.95.32 (`@PSR12`) |

---

## 4. Mevcut Modüller

| Modül | Controller | Service | Repository | Görünüm(ler) |
|---|---|---|---|---|
| Ana Sayfa & Katalog | `HomeController` | `CatalogService` | `CatalogRepositoryInterface` | `views/home.php` |
| Kimlik Doğrulama | `AuthController` | `AuthService` | `UserRepositoryInterface` | `views/auth/login.php`, `register.php` |
| Sefer Arama & Koltuk & Satın Alma | `TripController` | `TripService`, `SeatInventoryService`, `SeatLockService`, `SeatAvailabilityService`, `TicketPurchaseService`, `GenderRuleService`, `TcknValidator`, `SeatLimitService`, `PnrGenerator` | `TripRepositoryInterface`, `SeatLockRepositoryInterface`, `TicketRepositoryInterface` | `views/trips/index.php`, `seats.php`, `checkout.php`, `tickets/success.php` |
| Bilet Sorgulama, Biletlerim & İptal | `TicketController` | `TicketService`, `RefundPolicy`, `IdentityMasker`, `TcknValidator` | `TicketRepositoryInterface`, `TripRepositoryInterface` | `views/tickets/lookup.php`, `mine.php`, `cancelled.php` |
| Yönetici Paneli & Rapor | `AdminController` | `AdminService`, `TripBatchService` | `AdminRepositoryInterface`, `CatalogRepositoryInterface`, `TripRepositoryInterface` | `views/admin/dashboard.php` |
| Veri Aktarım Aracı | — | — | Doğrudan PDO | `bin/import-json-to-mysql.php` |

---

## 5. SQL Entegrasyonu Değerlendirmesi

### 5.1. Bağlantı ve Veritabanı Adı Durumu
- **Gerçek Veritabanı Adı:** Canlı MySQL 8.4.7 sunucusunda `yolbilet` veritabanı **mevcut değildir** (`docs/surec-raporu.md` ve `docs/ai-gunlugu.md` kayıtlarıyla tutarlı olarak 16 Aralık 2026'da veriler aktarıldıktan sonra kaldırılmıştır). Aktif veritabanı **`otobus_bilet`** adını taşımaktadır.
- **Bağlantı Yapılandırması:** `.env` (`APP_STORAGE=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_NAME=otobus_bilet`, `DB_USER=root`), `.env.example`, `database/schema.sql`, `database/migrations/001_initial_schema.sql`, `database/seed.sql` ve `src/Core/Application.php` tamamı **`otobus_bilet`** adına ayarlıdır ve tutarlıdır.
- **PDO Güvenliği:** `src/Core/Database.php` bağlantıyı `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`, `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`, `PDO::ATTR_EMULATE_PREPARES => false` ve `utf8mb4` ile güvenli kurar; oturum saat dilimini `SET time_zone = '+03:00'` yapar.

### 5.2. JSON'dan SQL'e Geçiş ve Kırık Sorgu Analizi
- Uygulama `.env` üzerinden `APP_STORAGE=mysql` ile PDO repository'lerini aktif olarak kullanmaktadır (ana sayfadaki 50 şehir, sefer aramaları, kullanıcı kaydı/girişi, PNR sorgulama ve admin paneli canlı MySQL `otobus_bilet` veritabanından çalışmaktadır).
- **ANCAK JSON'dan SQL'e geçiş TAMAMLANAMAMIŞ ve KRİTİK bir şema uyumsuzluğu bırakılmıştır:**
  - `src/Repository/Pdo/PdoTripRepository.php:29` içindeki `find(int $id)` sorgusu şöyledir:
    ```sql
    SELECT t.*,b.layout,b.seat_count,r.name route_name
    FROM trips t
    JOIN buses b ON b.id=t.bus_id
    JOIN routes r ON r.id=t.route_id
    WHERE t.id=?
    ```
  - Gerçek MySQL şemasında `layout` ve `seat_count` sütunları `buses` tablosunda **YOKTUR**; `bus_types` tablosundadır (`bt.layout`, `bt.seat_count`).
  - Bu hata nedeniyle MySQL modunda `find()` çağrılan **tüm kritik akışlar** (`GET /trips/{id}/seats`, `GET /api/trips/{id}/seats`, `POST /api/trips/{id}/locks`, `GET /trips/{id}/checkout`, `POST /trips/{id}/checkout`, `POST /tickets/cancel`, `POST /tickets/mine/cancel`) **`SQLSTATE[42S22]: Column not found: 1054 Unknown column 'b.layout' in 'field list'`** hatasıyla **HTTP 500** vererek tamamen çökmektedir.
- **Diğer SQL Entegrasyon Uyumsuzlukları:**
  - `PdoTripRepository::search()` (`src/Repository/Pdo/PdoTripRepository.php:17`) `b.plate AS bus_plate` sütununu SELECT etmemektedir; bu yüzden `views/trips/index.php` plaka yerine sabit `"Otobüs"` metnini göstermektedir.
  - `PdoTripRepository::search()` (`satır 22`) yalnızca `DATE(t.departure_at)=:trip_date AND t.status='active'` filtresi uygular; `t.departure_at >= NOW()` kontrolü olmadığı için **geçmiş tarihli ve aynı gün kalkmış seferleri** de satışa açık listelemektedir.
  - `PdoTripRepository::search()` fiyatı `route_stops.segment_fare_kurus` toplamından hesaplarken, `trips.fare_kurus` sütunu yolcu ekranlarında hiç kullanılmamaktadır. Sonuç olarak canlı sistemde aynı sefer (ID 17) admin panelinde `1.350,00 ₺`, yolcu aramasında `1.400,00 ₺` görünmektedir.
  - `PdoTicketRepository::cancel()` bileti `cancelled` yapıp `refund_kurus` yazar ancak `orders.payment_status` sütununu (`refunded`) hiç güncellemez.
  - `Application::fromEnvironment()` MySQL modunda dahi her istekte `JsonStore` örneklemesi yaparak `storage/app.json` varlığını kontrol eder/yazar.

---

## 6. Veritabanı ve ER Yapısı Değerlendirmesi

### 6.1. Canlı Veritabanı Envanteri (`otobus_bilet`)

| Tablo | Kayıt Sayısı | Birincil Anahtar | Yabancı Anahtarlar | Unique Kısıtları | Durum / Notlar |
|---|---:|---|---|---|---|
| `users` | 2 | `id` | — | `email` | 1 admin (`admin@otobus.test`), 1 yolcu (`123@gmail.com`, ad: `aaaa` — test artığı) |
| `cities` | 50 | `id` | — | `name` | ID'ler `1..8, 15..32, 34..40, 42..58` (eski DB aktarımından atlamalı) |
| `routes` | 8 | `id` | — | — | `name` üzerinde UNIQUE yok; 4'ü ara duraklı |
| `route_stops` | 20 | `id` | `route_id -> routes`, `city_id -> cities` | `(route_id, stop_order)`, `(route_id, city_id)` | Doğru ilişkili; ancak admin güzergâh eklerken `segment_fare_kurus=0` ve `departure_offset_minutes=0` kaydediyor |
| `bus_types` | 2 | `id` | — | `name` | `Standart 2+1` (27), `Standart 2+2` (40); `layout` üzerinde UNIQUE yok |
| `buses` | 8 | `id` | `bus_type_id -> bus_types` | `plate` | 2+1 ve 2+2 dağılımlı 8 aktif otobüs |
| `trips` | 22 | `id` | `route_id -> routes`, `bus_id -> buses` | — | 7 `completed` (27 Kas–3 Ara), 8 geçmiş ama `active` (16–23 Ara 21:00), 7 gelecek `active` (23 Ara 22:45–29 Ara, **hepsi Route 1**) |
| `orders` | 4 | `id` | `user_id -> users (ON DELETE SET NULL)` | — | ID 2 iptal edilen bilete bağlı ama `payment_status='simulated'` |
| `passengers` | 4 | `id` | — | `(identity_number, id)` | **Anlamsız UNIQUE anahtarı:** `id` zaten PK olduğundan `(identity_number, id)` hiçbir tekillik sağlamaz |
| `tickets` | 4 | `id` | `order_id -> orders`, `trip_id -> trips`, `passenger_id -> passengers` | `pnr` | 3 `active` (1'i `DEMO2026` geçmiş 16 Ara seferi, 2'si `completed` 27 Kas seferi), 1 `cancelled` |
| `seat_locks` | 0 | `id` | `trip_id -> trips (ON DELETE CASCADE)` | — | `idx_lock_trip_seat (trip_id, seat_number, expires_at)` mevcut; `session_id` için indeks yok |

### 6.2. ER Diyagramı (`docs/er_diyagrami.jpeg`) ile Gerçek SQL Şeması (`database/schema.sql`) Karşılaştırması

`docs/er_diyagrami.jpeg` ile `database/schema.sql` arasında **doğrudan yapısal uyuşmazlıklar** tespit edilmiştir:

1. **İsimlendirme:** ER diyagramı tamamen Türkçe tablo ve sütun adları kullanır (`kullanicilar`, `siparisler`, `biletler`, `yolcular`, `koltuk_kilitleri`, `seferler`, `guzergah_duraklari`, `otobus_tipleri`, `otobusler`, `guzergahlar`, `sehirler`); gerçek SQL şeması İngilizcedir.
2. **`yolcular.tc_no UK` vs `passengers`:** ER diyagramında `tc_no` tekil (`UK`) ve `biletler` ile `N:1` ilişkilidir. Gerçek şemada `passengers` her bilet satışında yeni satır olarak eklenir ve `UNIQUE KEY (identity_number, id)` nedeniyle `identity_number` benzersiz değildir (canlı tabloda aynı TCKN ile 4 ayrı `passengers` satırı vardır).
3. **`koltuk_kilitleri` İlişkileri:** ER diyagramında `kullanicilar (1) -> (N) koltuk_kilitleri` (`FK kullanici`) ve `FK durak x2` gösterilir. Gerçek `seat_locks` tablosunda `user_id` FK'sı yoktur (`session_id VARCHAR(128)` vardır) ve `from_stop`/`to_stop` sütunları `route_stops`'a FK değildir.
4. **`biletler` Durak İlişkisi:** ER diyagramında `biletler` tablosunun `guzergah_duraklari` tablosuna `FK durak x2` ile bağlı olduğu gösterilir. Gerçek `tickets` tablosunda `from_stop` ve `to_stop` yalnızca `SMALLINT UNSIGNED` sıra numarasıdır (FK yoktur).
5. **`siparisler` Toplam Tutarı (3NF Notu):** ER diyagramı "Sipariş toplamı SUM ile hesaplanır" derken gerçek `orders` tablosu `total_kurus` (türetilmiş değer), `payment_status` ve `card_last4` alanlarını saklar.
6. **`otobus_tipleri` ve `guzergah_duraklari` Sütunları:** ER'de `kod UK, sira_sayisi` ve `baslangictan_ucret` yer alırken gerçek şemada `name, layout, seat_count, seat_map_json` ile `departure_offset_minutes, segment_fare_kurus` bulunur.

---

## 7. Uygulama İşlevlerinin Durumu

| Modül / İşlev | Mevcut Durum | Kanıt / Açıklama |
|---|---|---|
| Kullanıcı kaydı (`/register`) | **Kısmen Çalışıyor** | 10+ karakter parola ile MySQL'e kayıt ve bcrypt hash çalışıyor; ancak SRS FR-01 (en az 8 karakter) ile çelişiyor (8 karakter reddediliyor) ve hatalı gönderimde form değerleri korunmuyor. |
| Kullanıcı girişi & oturum & çıkış | **Çalışıyor** | `password_verify`, `session_regenerate_id(true)`, `HttpOnly`/`SameSite=Lax` cookie, rol ayrımı ve çıkış doğru çalışıyor. |
| Şehir listesi & sefer arama | **Kısmen Çalışıyor** | 50 şehir MySQL'den geliyor; gelecek ve ara duraklı seferler bulunuyor. Ancak geçmiş tarihli/kalkmış `active` seferler filtrelenmiyor, otobüs plakası gösterilmiyor (`Otobüs`), aynı şehir seçiminde hata mesajı verilmiyor, `/trips` çubuğunda `Ara` butonu `Bugün` butonunu kapatıyor. |
| Koltuk seçimi, kilitleme, süre & cinsiyet kuralı | **Çalışmıyor (MySQL'de Bloke)** | `PdoTripRepository::find()` SQL hatası yüzünden `/trips/{id}/seats`, `/api/trips/{id}/seats`, `/api/trips/{id}/locks` tamamı **HTTP 500** dönüyor. Ayrıca JS'de sayfa yenilemede seçili kilitlerin state'i geri yüklenmiyor, etap değişiminde özet ücreti güncellenmiyor, `GenderRuleService` etap çakışmasını kontrol etmiyor ve `TcknValidator` bazı geçerli TCKN'lerde negatif mod hatası veriyor. |
| Yolcu bilgileri, simüle ödeme & bilet satın alma | **Çalışmıyor (MySQL'de Bloke)** | `GET/POST /trips/{id}/checkout` aynı `find()` hatası yüzünden **HTTP 500** dönüyor. Ek olarak checkout sayfasında geri sayım (FR-28/FR-29) yok, kart formunda son kullanma/CVV/isim doğrulaması yok (yalnızca `>=4` rakam). |
| PNR ile bilet sorgulama & yazdırma | **Kısmen Çalışıyor** | `DEMO2026` + `10000000146` ile sorgulama ve TCKN maskeleme (`10*******46`) çalışıyor, `@media print` mevcut; ancak bilet kartında biniş/iniş durakları gösterilmiyor. |
| Biletlerim (`/tickets/mine`) | **Kısmen Çalışıyor** | Oturumlu kullanıcının bilet listeleme ekranı çalışıyor; ancak **iptal işlemi** (`/tickets/mine/cancel` ve `/tickets/cancel`) `TicketService` içinde `trips->find()` çağırdığı için MySQL'de **HTTP 500** verecektir. |
| Yönetici yetkilendirmesi & paneli | **Kısmen Çalışıyor** | Ziyaretçi ve yolcu rolü `/admin` için `403` ile engelleniyor. Admin paneli açılıyor, güzergâh/otobüs/tekil ve 7 günlük sefer formları ile yaklaşan sefer listesi mevcut. Ancak yeni güzergâhta durak ücretleri `0` kaydediliyor, `arrival_at` sabit `+10 saat` hesaplanıyor, şehir/durak CRUD (FR-05), koltuk planı CRUD (FR-07), otobüs güncelleme/pasife alma (FR-08), kullanıcı yönetimi ve tarih filtreli rapor (FR-26) bulunmuyor. |

---

## 8. Hocanın Teslim Şartlarına Göre Kontrol Tablosu

Durum anahtarı: **Karşılanıyor** · **Kısmen karşılanıyor** · **Karşılanmıyor** · **Doğrulanamadı**

### 8.1. Üçüncü Aşama Teslim Koşulları (Genel)

| Kategori | Teslim Şartı | Durum | Somut Kanıt / Açıklama |
|---|---|---|---|
| **A. Uygulama** | PHP kaynak kodları, sayfalar ve arayüz dosyaları | Karşılanıyor | `public/`, `src/` (katmanlı), `views/` (13 görünüm), CSS/JS eksiksiz mevcut; PHP syntax hatasız. |
| **A. Uygulama** | Uygulama çalıştırılabilir olmalı ve veriler MySQL'de tutulmalı | Kısmen karşılanıyor | Apache + MySQL (`otobus_bilet`) üzerinde ana sayfa, arama, auth, PNR sorgu ve admin çalışıyor; ancak çekirdek satış/koltuk/iptal akışı HTTP 500 veriyor. |
| **A. Uygulama** | Projenin çekirdek işlevi çalışmalı | Karşılanmıyor | Koltuk haritası, geçici kilit, checkout, bilet satın alma ve iptal MySQL modunda `Unknown column 'b.layout'` nedeniyle **tamamen çalışmıyor**. |
| **A. Uygulama** | Rapor ekranı çalışmalı (JOIN'li rapor, tarih/sefer bazlı satış/doluluk/gelir) | Kısmen karşılanıyor | `/admin` açılıyor, özet 3 kart ve yaklaşan sefer tablosunda doluluk/gelir görünüyor; ancak tarih aralığı filtresi yok, üst `Sefer` sayacı geçmiş aktif seferleri sayıyor (15 vs 7) ve `PdoAdminRepository::report()` JOIN içermiyor (JOIN yalnızca `listUpcoming()`'te). |
| **B. Veritabanı** | SQL tablo/ilişki şeması, migration ve seed dosyaları | Karşılanıyor | `database/schema.sql`, `database/migrations/001_initial_schema.sql` (11 tablo, InnoDB, FK) ve `database/seed.sql` (`INSERT IGNORE`) mevcut. |
| **B. Veritabanı** | Dosyaların çalıştırılma sırası açıklanmalı | Karşılanıyor | `docs/README.md` içinde `001_initial_schema.sql` -> `seed.sql` sırası açıkça belirtilmiş. |
| **B. Veritabanı** | Güncel ER diyagramı gerçek SQL şemasıyla uyumlu olmalı | Karşılanmıyor | `docs/er_diyagrami.jpeg` ile `database/schema.sql` arasında tablo/sütun adları, `passengers` UK, `seat_locks` user FK, `tickets`/`seat_locks` durak FK ve `orders.total_kurus` açısından 6 yapısal uyuşmazlık var. |
| **C. Örnek veriler** | Temel iş akışlarını ve kullanıcı rollerini gösterebilmeli | Kısmen karşılanıyor | `seed.sql` yalnızca 1 `admin` ekliyor (örnek `passenger` hesabı yok). Canlı DB'de gelecek sefer yalnızca Route 1 (İstanbul–Ankara–Sivas) için kalmış; diğer 7 güzergâhın seferleri geçmişte; canlı DB'de `aaaa` / `123@gmail.com` gibi kalitesiz test artığı kayıtlar mevcut. |
| **C. Örnek veriler** | Temiz veritabanına tekrar yüklenebilir olmalı | Karşılanıyor | `seed.sql` `INSERT IGNORE` ve `CURRENT_DATE() + INTERVAL 1..8 DAY` kullandığından temiz veritabanına hatasız ve mükerrer kayıt oluşturmadan yüklenebilir. |
| **D. Kurulum** | README ortam, bağımlılık, DB, migration, seed, başlatma, örnek hesaplar, test komutları | Kısmen karşılanıyor | Kök `README.md` çok kısa (13 satır) ve detayları `docs/README.md`'ye yönlendiriyor; `docs/README.md` kapsamlı olsa da örnek yolcu hesabı yok, `.env.example` temiz doldurulabilir şablon içeriyor ancak `.env` dosyası proje klasöründe mevcut. |
| **E. Belgeler** | `docs/srs.md`, `tasarim.md`, `izlenebilirlik.md`, `test-raporu.md`, `guvenlik.md`, `ai-gunlugu.md`, `surec-raporu.md` | Kısmen karşılanıyor | 7 belgenin tamamı mevcut ve dürüst yazılmış; ancak oldukça özet düzeyde (ör. `tasarim.md` 26 satır — hocanın kılavuzundaki 8 bölüm ve güncel UML/ER yok; `test-raporu.md` 12 satır — test senaryoları, beklenen/gerçekleşen tablo, çapraz test hataları ve MySQL test kanıtları yok). |
| **F. Test kanıtları** | En az 10 PHPUnit testi, PHPStan, izlenebilirlik, çapraz/eşzamanlılık testleri | Kısmen karşılanıyor | PHPUnit: 10 test / 27 assertion geçti; PHPStan: 0 hata. Ancak tüm PHPUnit testleri **yalnızca JSON/in-memory** üzerinde; MySQL entegrasyon testi, gerçek çoklu-oturum eşzamanlılık testi, beklenen/gerçekleşen senaryo tablosu ve çapraz test hata/düzeltme kayıtları yok. |
| **G. Süreç raporu** | JSON'dan SQL'e geçiş, teknik kararlar, sorunlar, ekip katkısı | Karşılanıyor | `docs/surec-raporu.md` bu başlıkların tamamını gerçekçi şekilde içeriyor (tek kişilik proje olduğu belirtilmiş). |
| **H. Yapay zekâ günlüğü** | Kabul edilen, değiştirilen veya reddedilen AI önerileri gerekçeleriyle | Kısmen karşılanıyor | `docs/ai-gunlugu.md` tarihli ve dürüst kayıtlar içeriyor; ancak önerilerin hangilerinin kabul edildiği, hangilerinin değiştirildiği veya reddedildiği gerekçeleriyle ayrıştırılmamış. |
| **Ortak Standartlar** | PSR-12 kod stili, form değerlerinin korunması, GitHub/PR geçmişi, 375px responsive | Kısmen karşılanıyor | 375px responsive doğrulandı (ana sayfa ve admin taşmıyor). Ancak 82 PHP dosyasının 22'sinde PSR-12 ihlali var, formlarda hatalı gönderimde eski değerler korunmuyor ve proje klasöründe `.git` deposu bulunmuyor (GitHub PR/commit/Projects doğrulanamadı). |

### 8.2. Referans SRS Gereksinimleri Özeti (FR-01–FR-31, NFR-01–NFR-18)

| Gereksinim Grubu | Durum | Detay |
|---|---|---|
| FR-01 (Kayıt ≥8 karakter) | Kısmen karşılanıyor | Kod en az 10 karakter şartı koyuyor (SRS: 8). |
| FR-02, FR-03, FR-04 (Giriş, Yönetici girişi, Çıkış) | Karşılanıyor | Canlı HTTP ve tarayıcıda doğrulandı. |
| FR-05 (Şehir/durak CRUD), FR-07 (Koltuk düzeni CRUD) | Karşılanmıyor | Yönetim panelinde ve controller/service'lerde yok. |
| FR-06 (Güzergâh + durak ücreti), FR-08 (Otobüs güncelle/pasife al) | Kısmen karşılanıyor | Yalnızca güzergâh ekleme (ücret=0!) ve otobüs ekleme var; güncelleme/pasife alma yok. |
| FR-09, FR-10, FR-31 (Sefer CRUD & 7 günlük toplu üretim) | Kısmen karşılanıyor | Kod ve arayüz mevcut; ancak canlı yazma testi veri bozmamak için yapılmadı (PHPUnit yalnızca 7 gün tarih üretimini doğruluyor), ayrıca `arrival_at` sabit +10 saat. |
| FR-11 (Ara duraklı sefer arama) | Kısmen karşılanıyor | Ara duraklı arama çalışıyor; geçmiş/kalkmış seferler filtrelenmiyor. |
| FR-12, FR-13, FR-14, FR-15, FR-16, FR-17, FR-18, FR-19, FR-20, FR-21, FR-25 | Karşılanmıyor (Canlı MySQL) | İş kuralları kısmen JSON PHPUnit ile geçse de canlı MySQL uygulamasında `PdoTripRepository::find()` hatası nedeniyle koltuk haritası, kilit, satın alma ve iptal **HTTP 500** veriyor. Ek olarak FR-16 (etap çakışmasız yan koltuk), FR-18 (negatif mod TCKN), FR-20 (eksik kart alanları) kusurlu. |
| FR-22 (Yazdırılabilir bilet — duraklar dâhil), FR-23 (PNR+TCKN sorgu) | Kısmen karşılanıyor | Sorgulama, maskeleme ve yazdırma CSS'i çalışıyor; biniş/iniş durakları bilette yazmıyor. |
| FR-24 (Kademeli iade %100/%50/%0) | Karşılanıyor (Birim test) / Karşılanmıyor (Canlı iptal) | `RefundPolicy` birim testi geçti; canlı iptal akışı `find()` hatasından bloke. |
| FR-26 (Tarih/sefer bazlı rapor) | Kısmen karşılanıyor | Özet kartlar ve yaklaşan sefer doluluk/gelir tablosu çalışıyor; tarih filtresi yok. |
| FR-27 (Yetkisiz erişim engeli) | Karşılanıyor | Ziyaretçi ve yolcu için `/admin` `403` döndü. |
| FR-28, FR-29 (Checkout 600 sn geri sayım & otomatik dönüş), FR-30 (Koltuk etap ayrıntısı) | Karşılanmıyor | Checkout sayfasında geri sayım/yönlendirme yok; koltuk etap ayrıntı açıklaması yok. |
| NFR-01, NFR-02 (50 kullanıcı yük & <2 sn) | Doğrulanamadı | Tek kullanıcı yanıtları 66–284 ms; ancak 50 eşzamanlı kullanıcı yük testi yapılmamıştır. |
| NFR-03, NFR-12 (Mükerrer satış engeli, atomik transaction) | Kısmen karşılanıyor | `PdoSeatLockRepository` ve `PdoTicketRepository` `FOR UPDATE` + transaction içeriyor; `PdoSeatLockRepository` doğrudan PDO testinde çakışmayı engelledi; ancak HTTP satın alma akışı `find()` hatası nedeniyle uçtan uca doğrulanamadı. |
| NFR-04, NFR-06, NFR-07, NFR-08, NFR-14, NFR-15, NFR-16, NFR-18 | Karşılanıyor | `password_hash`, `e()`, PDO native prepared statements, TCKN maskeleme, bağımsız PHPUnit + `MockClock`, PHP 8.3.28/MySQL 8.4.7 ve `+03:00`/`Europe/Istanbul` doğrulandı. |
| NFR-05 (CSRF) | Kısmen karşılanıyor | Geçersiz token engelleniyor; ancak `419` kodu Apache'de `HTTP 500` olarak dönüyor. |
| NFR-09 (<1 sn AJAX güncelleme) | Karşılanmıyor | Polling aralığı 15 saniye (`setInterval(refresh, 15000)`), ayrıca `/api/trips/{id}/seats` şu an HTTP 500 dönüyor. |
| NFR-10 (Türkçe yönlendirici hata mesajları) | Kısmen karşılanıyor | Genel olarak Türkçe; ancak aynı şehir seçiminde hiç mesaj verilmiyor. |
| NFR-11 (360–1920 px taşmasız arayüz) | Kısmen karşılanıyor | Ana sayfa ve `/admin` 375px'de yatay taşmasız; ancak `/trips` çubuğunda buton örtüşmesi var ve koltuk ekranı 500 verdiği için doğrulanamadı. |
| NFR-17 (Chrome, Firefox, Edge, Safari) | Doğrulanamadı | Yalnızca tek Chromium tabanlı tarayıcıda test edildi; çapraz tarayıcı testi yapılmadı. |

---

## 9. Gerçekleştirilen Testler

1. **Statik Analiz ve Kod Kalitesi:**
   - Tüm `.php` dosyalarında `php -l` syntax taraması (`public`, `src`, `tests`, `views`, `bin`).
   - `php vendor/bin/phpunit` (otomatik birim testleri).
   - `composer analyse` (PHPStan level 5).
   - `php vendor/bin/php-cs-fixer fix --dry-run --using-cache=no --sequential` (PSR-12 kontrolü).
2. **Canlı Veritabanı Denetimi (Salt-Okunur):**
   - MySQL 8.4.7 (`otobus_bilet`) tablo, sütun, FK, indeks ve tüm kayıtların incelenmesi.
3. **Canlı HTTP Uygulama Testleri (T01–T20):**
   - `http://localhost/otob%C3%BCsuygulamas%C4%B1_g%C3%BCncel/public` üzerinden oturum çerezli, CSRF'li gerçek `GET`/`POST` istekleri (T03/T04 için tek bir geçici test kullanıcısı oluşturulup test sonunda silindi; mevcut hiçbir kayıt değiştirilmedi).
   - `C:\wamp64\logs\php_error.log` hata izlerinin incelenmesi.
4. **Doğrudan PDO ve Sınır Durumu Testleri:**
   - `PdoTripRepository::find(17)` çağrısı, `PdoSeatLockRepository` çakışan/bitişik/süresi dolmuş kilit testi (geçici kilitler `finally` ile silindi), `TcknValidator('19191919190')` testi ve `GenderRuleService` çakışmayan etap testi.
5. **Gerçek Tarayıcı Testleri:**
   - Chromium tabanlı tarayıcıda ana sayfa, 375x812 mobil görünüm, sefer arama, koltuk seçimi, PNR sorgulama (`DEMO2026`), admin girişi/paneli/375px görünümü, çıkış ve JS konsol/ağ hata kontrolü.

---

## 10. Test Sonuçları

### 10.1. Zorunlu Test Senaryoları (T01–T20)

| No | Test Senaryosu | Sonuç | Kanıt / Gözlem |
|---|---|---|---|
| **T01** | Ana sayfa açılıyor mu? | **BAŞARILI** | `GET /` → `HTTP 200` (283.6 ms), Bootstrap/CSS/JS `200 OK`, JS konsol hatası yok. |
| **T02** | Şehirler MySQL'den geliyor mu? | **BAŞARILI** | `Nereden` ve `Nereye` select kutularında `otobus_bilet.cities` tablosundan 50 şehir (+1 placeholder = 51 option) geldi. |
| **T03** | Kullanıcı kaydı çalışıyor mu? | **KISMEN BAŞARILI** | 14 karakter parola ile `POST /register` → `HTTP 303` (`/login`), DB'de bcrypt hash ile kayıt oluştu. Ancak SRS FR-01'deki 8 karakter parola `HTTP 422` ile reddedildi. |
| **T04** | Kullanıcı girişi çalışıyor mu? | **BAŞARILI** | Yeni test kullanıcısı ve `admin@otobus.test` ile `POST /login` → `HTTP 303` (`/`), oturum açıldı. |
| **T05** | Hatalı giriş doğru yönetiliyor mu? | **BAŞARILI** | Yanlış parolada `HTTP 422` ve `"E-posta veya parola hatalı."` mesajı döndü (hassas bilgi sızmadı). |
| **T06** | Sefer arama çalışıyor mu? | **BAŞARILI** | `İstanbul → Sivas` (`2026-12-24`) ve ara duraklı `İstanbul → Ankara` (`2026-12-24`) için `HTTP 200` ile doğru sefer ve etap ücretleri (`1.400,00 ₺`, `900,00 ₺`) döndü. |
| **T07** | Tarih filtresi doğru çalışıyor mu? | **BAŞARISIZ** | Sefer olmayan tarih (`2026-12-31`) boş durum gösterdi; ancak **geçmiş tarih (`2026-12-16`)** ve **aynı gün 38 dk önce kalkmış sefer (`2026-12-23 21:00`)** filtrelenmeden satışa açık listelendi! |
| **T08** | Kalkış ve varış şehirleri doğru mu? | **KISMEN BAŞARILI** | Geçerli farklı şehirlerde doğru. Ancak aynı şehir seçildiğinde (`from=1&to=1`) işlem engellense de kullanıcıya hiçbir uyarı/hata mesajı gösterilmeden boş alan dönüyor. |
| **T09** | Otobüs bilgileri doğru geliyor mu? | **BAŞARISIZ** | Koltuk düzeni (`2+1`) geliyor fakat `PdoTripRepository::search()` `b.plate` çekmediği için otobüs plakası (`34 ABC 123`) yerine sabit **`Otobüs`** yazıyor. |
| **T10** | Koltuk düzeni doğru oluşturuluyor mu? | **BAŞARISIZ** | `GET /trips/17/seats` ve `GET /api/trips/17/seats` `Unknown column 'b.layout'` SQL hatasıyla **`HTTP 500`** verdi; koltuk haritası hiç açılamadı. |
| **T11** | Dolu koltuk seçilebiliyor mu? | **BAŞARISIZ (Bloke)** | HTTP akışında `POST /api/trips/17/locks` **`HTTP 500`** verdi. *(Not: Alt seviye `PdoSeatLockRepository::create()` doğrudan çağrıldığında dolu/çakışan koltuğu SQL seviyesinde engelliyor.)* |
| **T12** | Aynı koltuğa eşzamanlı rezervasyon engelleniyor mu? | **KISMEN BAŞARILI (HTTP Bloke / PDO Geçti)** | HTTP uç noktası `HTTP 500` ile bloke. Ancak doğrudan `PdoSeatLockRepository` testinde `SELECT ... FOR UPDATE` + transaction ile 2. oturumun çakışan kilidi (`0→2`) reddedildi, bitişik etap (`1→2`) kabul edildi; PHPUnit'te JSON sürümü geçti. |
| **T13** | Yolcu bilgileri kaydediliyor mu? | **BAŞARISIZ (Bloke)** | `GET /trips/17/checkout` **`HTTP 500`** (`Unknown column 'b.layout'`) verdiği için yolcu bilgi formu açılamadı. |
| **T14** | Sipariş oluşturuluyor mu? | **BAŞARISIZ (Bloke)** | `POST /trips/17/checkout` `TripController::trip()` içinde `find()` çağırdığından **`HTTP 500`** ile bloke. |
| **T15** | Bilet kaydı oluşturuluyor mu? | **BAŞARISIZ (Bloke)** | Satın alma akışı T10–T14'te `HTTP 500` nedeniyle bloke olduğundan canlı MySQL'de bilet kaydı oluşturulamadı. |
| **T16** | PNR sorgulaması çalışıyor mu? | **BAŞARILI** | `POST /tickets/lookup` (`DEMO2026` + `10000000146`) → `HTTP 200`, `Demo Yolcu`, maskeli TCKN (`10*******46`), koltuk `5`, ücret `900,00 ₺` doğru döndü; yanlış PNR → `HTTP 422`. *(Eksik: biniş/iniş durakları görünmüyor.)* |
| **T17** | Kullanıcı kendi biletlerini görüntüleyebiliyor mu? | **BAŞARILI** | Giriş yapmış yolcu `GET /tickets/mine` → `HTTP 200`, boş durum ve menü erişimi çalıştı. *(Not: Mevcut iptal butonu `find()` nedeniyle 500 verecektir.)* |
| **T18** | Yetkisiz kullanıcı yönetici sayfalarına girebiliyor mu? | **BAŞARILI** | Hem ziyaretçi hem `passenger` rolündeki kullanıcı için `GET /admin` → **`HTTP 403`**. |
| **T19** | Rapor ekranı doğru verileri gösteriyor mu? | **KISMEN BAŞARILI** | `GET /admin` → `HTTP 200`, 3 metrik (`Güzergâh=8`, `Sefer=15`, `Aktif bilet geliri=3.200,00 ₺`) ve 7 yaklaşan sefer listelendi. Ancak üstteki `Sefer=15` geçmiş 8 aktif seferi de sayıyor, tablodaki ücret (`1.350,00 ₺`) yolcu arama ücretiyle (`1.400,00 ₺`) çelişiyor ve tarih filtresi yok. |
| **T20** | Sayfa yenilendiğinde veriler korunuyor mu? | **KISMEN BAŞARILI** | Oturum bilgisi ve veritabanındaki kayıtlar sayfa yenilemede korunuyor. Ancak `public/assets/js/app.js` incelemesinde koltuk ekranı yenilendiğinde sunucudan `selected` dönen kilitlerin istemci `selected` Map'ine ve geri sayıma geri yüklenmediği saptandı (koltuk sayfası 500 verdiği için canlıda ayrıca bloke). |

### 10.2. Ek Teknik Kontrol Sonuçları

| Kontrol | Sonuç | Kanıt |
|---|---|---|
| PHP Syntax (`php -l`) | **BAŞARILI** | `public`, `src`, `tests`, `views`, `bin` içindeki tüm PHP dosyalarında 0 syntax hatası. |
| PHPUnit (`vendor/bin/phpunit`) | **BAŞARILI** | `OK (10 tests, 27 assertions)` — tamamı JSON/in-memory tabanlı. |
| PHPStan (`composer analyse`) | **BAŞARILI** | `[OK] No errors` (Level 5, `src` ve `tests`). |
| PSR-12 (`php-cs-fixer --dry-run`) | **BAŞARISIZ** | 82 dosyanın **22'sinde** PSR-12 stil ihlali saptandı. |
| 404 Yönetimi | **BAŞARILI** | `GET /olmayan-sayfa-xyz` → `HTTP 404`, Türkçe hata sayfası. |
| JS Console Hataları | **BAŞARILI** | Ziyaret edilen tüm sayfalarda (`/` , `/trips`, `/trips/17/seats`, `/tickets/lookup`, `/login`, `/admin`) 0 JS console hatası. |
| Mobil Uyumluluk (375px) | **KISMEN BAŞARILI** | Ana sayfa ve `/admin` 375px'de yatay taşmasız; ancak `/trips` çubuğunda `Ara` ve `Bugün` butonları örtüşüyor. |
| Test Sonrası DB Bütünlüğü | **DOĞRULANDI** | Tüm 11 tablonun kayıt sayıları test başlangıcıyla birebir aynı (`users=2, cities=50, routes=8, route_stops=20, bus_types=2, buses=8, trips=22, orders=4, passengers=4, tickets=4, seat_locks=0`). |

---

## 11. Güvenlik Değerlendirmesi

| Güvenlik Alanı | Durum | Bulgu ve Kanıt |
|---|---|---|
| **SQL Injection** | **Güvenli** | Tüm PDO sorguları `PDO::ATTR_EMULATE_PREPARES => false` ile native prepared statement (`?` veya `:param`) kullanmaktadır. Kullanıcı girdisi birleştirilen dinamik SQL yoktur. |
| **Parola Güvenliği** | **Güvenli** | `password_hash($password, PASSWORD_DEFAULT)` (bcrypt `$2y$10$...`) ve `password_verify()` kullanılıyor. |
| **XSS / Çıktı Kaçışı** | **Güvenli** | Görünümlerde `e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`) tutarlı kullanılıyor; JS'de `textContent` tercih edilmiş (`innerHTML` yok). |
| **CSRF Koruması** | **Kusurlu HTTP Kodu** | `Router::dispatch()` tüm POST isteklerinde `Csrf::verify()` (`hash_equals`) çalıştırıyor ve geçersiz token'ı engelliyor; ancak standart dışı `419` kodu Apache 2.4 tarafından **`HTTP 500 Internal Server Error`** olarak dışarı dönüyor. |
| **Oturum Yönetimi** | **İyi (Küçük Eksik)** | `HttpOnly=true`, `SameSite=Lax`, login ve logout'ta `session_regenerate_id(true)` mevcut. Ancak logout sırasında `session_destroy()` / cookie silme yapılmıyor, yalnızca `unset($_SESSION['user'])` çağrılıyor; ayrıca `/api/trips/{id}/seats` uç noktasında `session_write_close()` yok. |
| **Yetkilendirme** | **Güvenli** | Tüm `/admin*` rotaları `Router` katmanında `'admin'` rolüyle korunuyor; `/tickets/mine` ve `/tickets/mine/cancel` oturum ve `o.user_id = ?` sahiplik kontrolü yapıyor. |
| **TCKN Gizliliği** | **Güvenli (UI)** | Ekranda `IdentityMasker` ile `10*******46` maskeleniyor; `lookup` sayfasında açık TCKN sızmıyor. Ancak `passengers.identity_number` veritabanında düz metin saklanıyor (KVKK/SRS kapsamında kabul edilebilir ama not edilmeli). |
| **Hata Yönetimi & Bilgi Sızıntısı** | **İyi (Header Eksik)** | `Application::run()` beklenmeyen hatalarda stack trace'i kullanıcıya değil `error_log`'a yazıyor. Ancak güvenlik HTTP başlıkları (`X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`) eksik ve `X-Powered-By: PHP/8.3.28` başlığı açık. |
| **Hassas Dosyalar / Demo Sırları** | **Dikkat** | `.env` `.gitignore`'da yer alıyor ve `docs/README.md` demo şifreyi (`Admin123!`) yalnızca yerel ortam için not etmiş; ancak canlı DB'de `admin@otobus.test` hâlâ bu demo parolayla aktif. |

---

## 12. Kritik ve Yüksek Öncelikli Sorunlar

### K01 — MySQL Modunda `PdoTripRepository::find()` Sütun Hatası Tüm Koltuk, Satın Alma ve İptal Akışlarını Çökertiyor
- **Önem Derecesi:** **KRİTİK**
- **Dosya / Modül:** `src/Repository/Pdo/PdoTripRepository.php` (satır 27–32)
- **Nasıl Ortaya Çıktı:** `find()` sorgusu `b.layout` ve `b.seat_count` sütunlarını `buses` tablosundan seçmeye çalışıyor; oysa bu sütunlar `bus_types` tablosundadır ve `JOIN bus_types bt ON bt.id=b.bus_type_id` unutulmuştur.
- **Test Sonucu / Teknik Kanıt:** Canlı HTTP ve tarayıcı testinde `GET /trips/17/seats`, `GET /api/trips/17/seats`, `POST /api/trips/17/locks`, `GET /trips/17/checkout` tamamı **`HTTP 500`** döndü. `C:\wamp64\logs\php_error.log`: `PDOException: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'b.layout' in 'field list'`.
- **Projeye Etkisi:** Projenin çekirdek işlevi (koltuk seçimi, geçici kilit, simüle bilet satışı, PNR/üye bilet iptali) MySQL modunda **%100 çalışmaz** durumdadır; teslimi doğrudan engeller.
- **Önerilen Çözüm:** Sorguya `JOIN bus_types bt ON bt.id=b.bus_type_id` eklenip `bt.layout, bt.seat_count, b.plate AS bus_plate` seçilmelidir.

### K02 — Geçmiş Tarihli ve Kalkmış Seferler Arama Ekranında Satışa Açık Listeleniyor
- **Önem Derecesi:** **YÜKSEK**
- **Dosya / Modül:** `src/Repository/Pdo/PdoTripRepository.php` (satır 22) ve `src/Repository/Json/JsonTripRepository.php` (satır 24)
- **Nasıl Ortaya Çıktı:** `search()` sorgusu yalnızca `WHERE DATE(t.departure_at)=:trip_date AND t.status='active'` koşulunu kontrol ediyor; `t.departure_at > NOW()` filtresi bulunmuyor.
- **Test Sonucu / Teknik Kanıt:** 23 Aralık 2026 21:39 itibarıyla `GET /trips?from=1&to=3&date=2026-12-16` (7 gün geçmiş) ve `GET /trips?from=6&to=4&date=2026-12-23` (21:00'de kalkmış Antalya–İzmir seferi) `HTTP 200` ile `trip-card` döndürerek satışa açık listelendi.
- **Projeye Etkisi:** Yolcular kalkmış/geçmiş seferlere bilet alma akışına yönlendirilir; iş mantığı ve veri tutarlılığı bozulur.
- **Önerilen Çözüm:** `search()` sorgusuna `AND t.departure_at > NOW()` koşulu eklenmeli; geçmiş `active` seferler raporlarda ve listelerde ayrıştırılmalıdır.

### K03 — ER Diyagramı ile Gerçek SQL Şeması Uyuşmuyor
- **Önem Derecesi:** **YÜKSEK**
- **Dosya / Modül:** `docs/er_diyagrami.jpeg` vs `database/schema.sql` & `database/migrations/001_initial_schema.sql`
- **Nasıl Ortaya Çıktı:** Tasarım aşamasındaki 15.10.2026 tarihli ER görseli, sonradan geliştirilen SQL şemasına göre güncellenmemiş.
- **Test Sonucu / Teknik Kanıt:** 6 yapısal fark: Türkçe/İngilizce adlandırma, `passengers` tablosunda `tc_no UK` olmaması (`UNIQUE(identity_number, id)`), `seat_locks`'ta `user_id` ve durak FK'larının olmaması, `tickets`'ta durak FK olmaması, `orders.total_kurus` bulunması, `bus_types`/`route_stops` sütun farkları.
- **Projeye Etkisi:** Hocanın 3. Aşama teslim şartı ("Güncel ER diyagramı gerçek SQL şemasıyla uyumlu olmalı") doğrudan ihlal edilmektedir.
- **Önerilen Çözüm:** `database/schema.sql` ile birebir uyumlu güncel bir ER diyagramı (Mermaid + görsel) oluşturulup `docs/tasarim.md` ve `docs/er_diyagrami.jpeg` güncellenmelidir.

### K04 — `PdoTripRepository::search()` Otobüs Plakasını Döndürmüyor ve Sefer Ücretleri Çelişiyor
- **Önem Derecesi:** **YÜKSEK**
- **Dosya / Modül:** `src/Repository/Pdo/PdoTripRepository.php` (satır 17), `src/Service/AdminService.php` (satır 33), `views/trips/index.php` (satır 3), `views/admin/dashboard.php`
- **Nasıl Ortaya Çıktı:** (a) `search()` SQL'inde `b.plate` seçilmediği için görünüm fallback olarak `'Otobüs'` yazıyor. (b) `search()` ve `segmentFare()` `route_stops.segment_fare_kurus` toplamını kullanırken, admin sefer ekleme/düzenleme yalnızca `trips.fare_kurus`'u değiştiriyor; ayrıca yeni güzergâh eklerken tüm durak ücretleri `0` kaydediliyor.
- **Test Sonucu / Teknik Kanıt:** Canlı testte aynı sefer (ID 17) `/admin` tablosunda `1.350,00 ₺` ve `34 ABC 123` görünürken `/trips?from=1&to=3&date=2026-12-24` sayfasında `1.400,00 ₺` ve plaka yerine **`Otobüs`** göründü.
- **Projeye Etkisi:** T09 başarısız olur; yöneticinin eklediği yeni güzergâhlar yolcuya `0,00 ₺` görünür ve admin ücret güncellemesi satış fiyatına yansımaz.
- **Önerilen Çözüm:** `search()` içine `b.plate AS bus_plate` eklenmeli; güzergâh oluşturma formuna etap ücreti girişi eklenmeli ve sefer ücreti ile etap ücreti modeli tutarlı hâle getirilmelidir.

### K05 — `GenderRuleService` ve `TicketPurchaseService` Etap Bazlı Cinsiyet Kontrolünü Hatalı Uyguluyor
- **Önem Derecesi:** **YÜKSEK**
- **Dosya / Modül:** `src/Service/GenderRuleService.php` (satır 17–24), `src/Service/TicketPurchaseService.php` (satır 42–45)
- **Nasıl Ortaya Çıktı:** `TicketPurchaseService` tüm aktif biletleri `seat_number` anahtarıyla tekil diziye yazarak aynı koltuktaki farklı etap biletlerini eziyor; `GenderRuleService` ise yan koltuktaki yolcuyla etap çakışması (`RouteSegment::overlaps`) kontrolü yapmıyor.
- **Test Sonucu / Teknik Kanıt:** Doğrudan PHP testinde 2 nolu koltukta `0→1` (İstanbul–Ankara) erkek yolcu varken 1 nolu koltuğa çakışmayan `1→2` (Ankara–Sivas) etabında kadın yolcu alınması **`DomainException` ile hatalı biçimde engellendi**.
- **Projeye Etkisi:** Ara duraklı seferlerde çakışmayan etaplarda koltuk satışı gereksiz yere reddedilir veya aynı koltukta çoklu etap bileti varsa yanlış yolcunun cinsiyeti kontrol edilir.
- **Önerilen Çözüm:** `existingPassengers` koltuk bazında bilet listesi (`array<int, array[]>`) olarak geçilmeli ve `GenderRuleService` yalnızca `RouteSegment::overlaps()` true dönen komşu biletler için cinsiyet kuralı uygulamalıdır.

### K06 — `TcknValidator` Bazı Geçerli Gerçek T.C. Kimlik Numaralarını Reddediyor (Negatif Mod Hatası)
- **Önem Derecesi:** **YÜKSEK**
- **Dosya / Modül:** `src/Service/TcknValidator.php` (satır 15)
- **Nasıl Ortaya Çıktı:** PHP'de `%` operatörü negatif sayılarda negatif kalan döndürür (`-1 % 10 === -1`). Çift hanelerin toplamı tek haneler×7'den büyük olan geçerli TCKN'lerde `$tenth` negatif çıkıp 10. hane ile eşleşmiyor.
- **Test Sonucu / Teknik Kanıt:** Doğrudan testte matematiksel olarak %100 geçerli `19191919190` numarası için `TcknValidator::isValid('19191919190') === false` döndü.
- **Projeye Etkisi:** Gerçek yolcuların bir kısmı geçerli T.C. kimlik numaralarıyla bilet alamaz ve bilet sorgulayamaz.
- **Önerilen Çözüm:** `$tenth = (((($odd * 7) - $even) % 10) + 10) % 10;` şeklinde pozitif mod alınmalıdır.

### K07 — Canlı Örnek Verilerin 7/8 Güzergâhı Geçmiş Tarihli ve Test Artıkları Barındırıyor
- **Önem Derecesi:** **YÜKSEK**
- **Dosya / Modül:** Canlı `otobus_bilet` veritabanı (`trips`, `users`, `tickets`), `database/json_seed.json`, `database/seed.sql`
- **Nasıl Ortaya Çıktı:** 15 Aralık'ta çalıştırılan `seed.sql`'in ürettiği 8 seferin tarihleri 16–23 Aralık 21:00 olduğundan 23 Aralık 21:38 itibarıyla tamamı geçmişte kalmıştır. Gelecek tarihli tek seferler `storage/app.json`'dan aktarılan Route 1 (`İstanbul–Ankara–Sivas`) 7 günlük seferleridir. Ayrıca `seed.sql` içinde örnek `passenger` hesabı yoktur; canlı DB'deki tek yolcu `aaaa` / `123@gmail.com` test artığıdır.
- **Test Sonucu / Teknik Kanıt:** Canlı `otobus_bilet.trips` incelemesi: 22 seferin 15'i geçmiş (7 `completed`, 8 geçmiş ama `active`), yalnızca 7'si gelecek (hepsi `route_id=1`). `database/json_seed.json` ise hâlâ sabit `2026-12-02 .. 2026-12-09` tarihlerine sahiptir.
- **Projeye Etkisi:** Jüri/hoca sunumunda İstanbul–Bursa, Ankara–Antalya, İzmir–Ankara gibi 7 güzergâhta arama yapıldığında **hiç sefer çıkmaz**; üstelik admin panelindeki `Sefer=15` metrik kartı ile 7 satırlık yaklaşan sefer tablosu çelişir.
- **Önerilen Çözüm:** Demo/sunum öncesi mevcut veriler bozulmadan güncel tarihli tüm güzergâh seferleri ve gerçekçi bir örnek yolcu hesabı (ör. `yolcu@otobus.test`) seed stratejisine dâhil edilmeli; `json_seed.json` da dinamik/güncel tarihlerle desteklenmelidir.

### K08 — Otomatik Testlerin Tamamı JSON Üzerinde; MySQL Entegrasyon Testi Yok
- **Önem Derecesi:** **YÜKSEK**
- **Dosya / Modül:** `tests/CoreBusinessRulesTest.php`
- **Nasıl Ortaya Çıktı:** 10 PHPUnit testinin tamamı `JsonStore`, `JsonSeatLockRepository`, `JsonTicketRepository` kullanır; hiçbir `Pdo*Repository` sınıfı test edilmemiştir.
- **Test Sonucu / Teknik Kanıt:** `composer test` `OK (10 tests, 27 assertions)` verirken canlı MySQL uygulaması **K01** (`Unknown column 'b.layout'`) ile çökmüştür.
- **Projeye Etkisi:** SQL geçişindeki kırıcı hatalar otomatik test ağı tarafından yakalanamamıştır.
- **Önerilen Çözüm:** Ayrı bir test veritabanı veya transaction-rollback tabanlı PDO entegrasyon test grubu (`PdoTripRepository`, `PdoSeatLockRepository`, `PdoTicketRepository`, `PdoAdminRepository`) eklenmelidir.

### K09 — Yönetici ve Checkout Eksik Fonksiyonel Gereksinimleri (FR-05, FR-07, FR-08, FR-20, FR-22, FR-26, FR-28, FR-29, FR-30)
- **Önem Derecesi:** **YÜKSEK**
- **Dosya / Modül:** `src/Controller/AdminController.php`, `views/admin/dashboard.php`, `views/trips/checkout.php`, `views/trips/seats.php`, `views/tickets/lookup.php`
- **Nasıl Ortaya Çıktı:** SRS'de tanımlı bazı temel özellikler uygulamaya eklenmemiştir.
- **Test Sonucu / Teknik Kanıt:** Kod ve canlı arayüz incelemesinde: şehir/durak CRUD (FR-05), koltuk düzeni CRUD (FR-07), otobüs düzenleme/pasife alma (FR-08), tarih filtreli rapor (FR-26), checkout geri sayımı ve süre dolunca otomatik dönüş (FR-28/FR-29), koltuk etap ayrıntı açıklaması (FR-30), bilet kartında biniş/iniş durakları (FR-22) ve kart son kullanma/CVV/isim doğrulaması (FR-20) bulunmamaktadır.
- **Projeye Etkisi:** SRS izlenebilirlik kapsamı ciddi oranda eksik kalır.
- **Önerilen Çözüm:** Öncelikle bilet kartında biniş/iniş durakları, checkout geri sayımı, tarih filtreli rapor ve otobüs/güzergâh düzenleme işlemleri eklenmelidir.

---

## 13. Orta ve Düşük Öncelikli Sorunlar

### O01 — Geçersiz CSRF İsteği Apache'de HTTP 500 Döndürüyor
- **Önem Derecesi:** **ORTA**
- **Dosya / Modül:** `src/Core/Router.php` (satır 32)
- **Nasıl Ortaya Çıktı:** Standart dışı `419` durum kodu kullanıldığı için Apache 2.4 yanıtı `HTTP/1.1 500 Internal Server Error`'a çeviriyor.
- **Test Sonucu / Teknik Kanıt:** `curl -i -X POST -d "_csrf=bad" .../tickets/lookup` → `HTTP/1.1 500 Internal Server Error` (gövdede CSRF mesajı olsa da durum kodu 500).
- **Projeye Etkisi:** İstemci/izleme araçları CSRF reddini sunucu çökmesi olarak algılar.
- **Önerilen Çözüm:** `419` yerine standart `403` (Forbidden) kullanılmalıdır.

### O02 — Kayıt Parola Uzunluğu SRS ile Çelişiyor (10 vs 8 Karakter) ve Form Değerleri Korunmuyor
- **Önem Derecesi:** **ORTA**
- **Dosya / Modül:** `src/Service/AuthService.php` (satır 26), `views/auth/register.php`, `src/Core/Application.php` (satır 101–103)
- **Nasıl Ortaya Çıktı:** `AuthService` 10 karakter isterken SRS FR-01 8 karakter belirtir. Ayrıca tüm `DomainException` hataları `errors/error.php` sayfasına yönlendirildiği için hatalı gönderimde kullanıcının girdiği alanlar silinir (hocanın ortak asgari şartı: *"formda hatalı gönderimde girilen değerlerin korunması"*).
- **Test Sonucu / Teknik Kanıt:** `POST /register` (`password=Test1234`) → `HTTP 422` hata sayfası, form verileri kayboldu.
- **Projeye Etkisi:** Kullanılabilirlik düşer ve ortak arayüz şartı karşılanmaz.
- **Önerilen Çözüm:** Minimum parola uzunluğu SRS ile uyumlu 8 karaktere çekilmeli (veya SRS güncellenmeli) ve form doğrulama hatalarında session flash + old input ile aynı forma geri dönülmelidir.

### O03 — Koltuk Sayfası Yenilemede Seçili Kilit State'i ve Geri Sayım Kayboluyor; Etap Değişiminde Ücret Güncellenmiyor
- **Önem Derecesi:** **ORTA**
- **Dosya / Modül:** `public/assets/js/app.js` (satır 53–95), `views/trips/seats.php` (satır 1–2)
- **Nasıl Ortaya Çıktı:** `refresh()` sunucudan `status === 'selected'` dönen koltukları `selected` Map'ine eklemiyor; geri sayım sunucu `expires_at` yerine sabit `600` ile sayıyor; `segmentSelect` değişince sağdaki `Ücret` etiketi güncellenmiyor; `seats.php` başlığında `from_city`/`to_city` olmadığından `Güzergâh → ` şeklinde ucu boş ok oluşuyor.
- **Test Sonucu / Teknik Kanıt:** `app.js` statik inceleme (satır 54, 68, 92) ve `views/trips/seats.php` (satır 1).
- **Projeye Etkisi:** Sayfa yenileyen kullanıcı kendi kilitli koltuğuyla checkout'a geçemez (buton disabled kalır); etap değiştiren kullanıcı yanlış ücret görür.
- **Önerilen Çözüm:** `/api/trips/{id}/seats` yanıtına `expires_at` ve `fare_kurus` eklenip `refresh()` içinde `selected` Map'i, geri sayım ve özet ücreti senkronize edilmelidir.

### O04 — `/trips` Arama Çubuğunda Buton Örtüşmesi ve Aynı Şehir Seçiminde Sessiz Boş Ekran
- **Önem Derecesi:** **ORTA**
- **Dosya / Modül:** `views/trips/index.php`, `public/assets/css/app.css`, `src/Controller/TripController.php` (satır 38)
- **Nasıl Ortaya Çıktı:** `search-strip` esnek genişlikleri tarih grubunu sıkıştırıyor; `from === to` olduğunda `$searched = false` dönerek mesaj göstermiyor.
- **Test Sonucu / Teknik Kanıt:** Tarayıcı testinde `/trips` üzerinde `Ara` butonu `Bugün` butonunun üzerine bindi (`[occluded]`); `GET /trips?from=1&to=1&date=2026-12-24` hiçbir uyarı göstermedi.
- **Projeye Etkisi:** Masaüstü/tablet kullanıcı deneyimi bozulur; NFR-10 ihlal edilir.
- **Önerilen Çözüm:** `.search-strip` için uygun grid/flex sarmalama tanımlanmalı; `from === to` durumunda açık Türkçe uyarı mesajı gösterilmelidir.

### O05 — `PdoAdminRepository` Sabit `+10 Saat` Varış Hesabı ve `orders.payment_status` Güncellenmemesi
- **Önem Derecesi:** **ORTA**
- **Dosya / Modül:** `src/Repository/Pdo/PdoAdminRepository.php` (satır 53, 67, 75), `src/Repository/Pdo/PdoTicketRepository.php` (satır 81–95)
- **Nasıl Ortaya Çıktı:** Sefer oluşturma/güncellemede `route_stops.departure_offset_minutes` kullanılmıyor, tüm seferlere sabit `+10 hours` ekleniyor (ör. İstanbul–Bursa 4 saat yerine 10 saat olur). İptalde `orders.payment_status` `refunded` yapılmıyor.
- **Test Sonucu / Teknik Kanıt:** Kod incelemesi ve canlı `orders` tablosu (ID 2 iptal edilen bilete bağlı ama `payment_status='simulated'`).
- **Projeye Etkisi:** Raporlarda ve sefer kartlarında gerçekçi olmayan varış süreleri ve tutarsız ödeme durumları oluşur.
- **Önerilen Çözüm:** Varış süresi güzergâhın son durağındaki `departure_offset_minutes` değerinden hesaplanmalı; bir siparişin tüm biletleri iptal edilince `orders.payment_status='refunded'` güncellenmelidir.

### O06 — PSR-12 Kod Stili İhlalleri ve Eksik Git Deposu
- **Önem Derecesi:** **ORTA**
- **Dosya / Modül:** 22 PHP dosyası (`src/`, `tests/`, `views/`) ve proje kökü (`.git` yok)
- **Nasıl Ortaya Çıktı:** Sonradan yapılan hızlı düzenlemelerde `composer format` çalıştırılmamış; çalışma klasöründe `.git` dizini bulunmuyor.
- **Test Sonucu / Teknik Kanıt:** `php-cs-fixer --dry-run` → `Found 22 of 82 files that can be fixed`; `Test-Path .git` → `False`.
- **Projeye Etkisi:** Hocanın ortak şartlarındaki PSR-12 ve GitHub commit/PR süreci kontrolünde puan kaybı yaratır.
- **Önerilen Çözüm:** `composer format` çalıştırılmalı ve proje GitHub deposu/PR geçmişiyle teslim edilmelidir.

### D01 — Kullanılmayan (Ölü) Kodlar ve Gereksiz `JsonStore` Başlatması
- **Önem Derecesi:** **DÜŞÜK**
- **Dosya / Modül:** `src/Model/*.php` (8 dosya), `src/Service/AccessControlService.php`, `src/Service/GenderRuleService.php` (satır 13–16), `src/Core/Application.php` (satır 57–58), `.codex-build/`
- **Nasıl Ortaya Çıktı:** Geliştirme sürecinde array tabanlı yapıya geçilmiş, eski Model sınıfları ve geçici sunum üretim artıkları (`.codex-build/`) temizlenmemiş.
- **Test Sonucu / Teknik Kanıt:** `App\Model` referans sayısı: `0`; `AccessControlService` üretim kodu referansı: `0`; `Application.php` MySQL modunda bile `new JsonStore()` çağırıyor.
- **Projeye Etkisi:** Bakım maliyeti artar, teslim klasörü gereksiz dosyalar içerir.
- **Önerilen Çözüm:** `JsonStore` yalnızca `APP_STORAGE !== 'mysql'` dalında oluşturulmalı, ölü kodlar ya aktif kullanılmalı ya kaldırılmalı, `.codex-build/` teslim paketinden çıkarılmalıdır.

### D02 — Güvenlik Başlıkları, `session_write_close()`, Polling Aralığı ve UI Küçük İyileştirmeler
- **Önem Derecesi:** **DÜŞÜK**
- **Dosya / Modül:** `public/index.php`, `src/Controller/TripController.php` (satır 57), `public/assets/js/app.js` (satır 36, 94), `views/home.php`
- **Nasıl Ortaya Çıktı:** HTTP güvenlik başlıkları eklenmemiş; `/api/trips/{id}/seats` içinde `session_write_close()` çağrılmamış; `app.js` güzergâh oluşturucuda `"yukarı/aşağı ile sıralayın"` yazmasına rağmen sıralama butonu yok; polling 15 sn (NFR-09: 1 sn).
- **Test Sonucu / Teknik Kanıt:** `curl -i` yanıt başlıkları (`X-Powered-By` açık, güvenlik başlıkları yok) ve `app.js` incelemesi.
- **Projeye Etkisi:** Küçük güvenlik sertleştirme ve kullanıcı deneyimi eksikleri.
- **Önerilen Çözüm:** Güvenlik başlıkları ve `session_write_close()` eklenmeli, güzergâh metni veya sıralama butonları tutarlı hâle getirilmeli, polling aralığı ihtiyaca göre 2–3 sn'ye çekilmelidir.

---

## 14. Eksik ve Geliştirilmesi Gereken Belgeler

Projede istenen 7 doküman dosyası (`docs/srs.md`, `tasarim.md`, `izlenebilirlik.md`, `test-raporu.md`, `guvenlik.md`, `ai-gunlugu.md`, `surec-raporu.md`) ile `docs/README.md` ve `docs/srs-kaynak.pdf` **fiziksel olarak mevcuttur**. Ancak içerik ve tutarlılık denetiminde şu eksikler saptanmıştır:

1. **`docs/tasarim.md` & Diyagramlar:** `er_diyagrami.jpeg` ve `class_diyagram.jpeg` gerçek kod/SQL şemasıyla uyuşmamaktadır (sınıf diyagramındaki `SeferService`, `SatinAlmaService`, `MySqlBiletRepository` vb. isimler ve ER ilişkileri eski tasarımdır). `tasarim.md` yalnızca 26 satırdır; kılavuzdaki 8 bölümü (sıralama diyagramı, katman-sınıf eşlemesi, güncel ER) kapsamamaktadır.
2. **`docs/test-raporu.md`:** Test senaryoları listesi, beklenen/gerçekleşen sonuç tablosu, çapraz testte bulunan hatalar ve yapılan düzeltmeler, eşzamanlılık test çıktıları eksiktir; ayrıca canlı MySQL'deki `PdoTripRepository::find()` hatası raporlanmamıştır.
3. **`docs/izlenebilirlik.md`:** 31 FR ve 18 NFR'nin büyük bölümü (FR-01–FR-12, FR-17, FR-20, FR-22, FR-26, FR-28–FR-30 vb.) kanıtsız bırakılmıştır.
4. **`docs/ai-gunlugu.md`:** AI önerilerinin hangilerinin **kabul edildiği**, hangilerinin **değiştirildiği** ve hangilerinin **reddedildiği** gerekçeleriyle ayrıştırılmamıştır.
5. **Kök `README.md`:** Yalnızca 13 satırdır; değerlendirici ilk açtığında kurulum adımlarını doğrudan kök README'de görmek ister (şu an `docs/README.md`'ye yönlendiriyor). Ayrıca örnek yolcu hesabı ve Windows Türkçe karakterli yol uyarısı kök README'de yer almalıdır.

---

## 15. Kurulum ve Teslim Edilebilirlik Değerlendirmesi

- **Başka Bilgisayarda Kurulum:**
  - `composer.json` + `composer.lock`, `.env.example`, `database/migrations/001_initial_schema.sql`, `database/schema.sql` ve `database/seed.sql` mevcuttur; yeni bir WampServer/PHP 8.2+/MySQL 8.0+ makinesinde `composer install` ve SQL içe aktarımıyla uygulama ayağa kalkar.
  - **Önemli Taşınabilirlik Riskleri:**
    1. Klasör adındaki Türkçe karakterler (`otobüsuygulaması_güncel`) Windows MySQL CLI `SOURCE` komutunda ve bazı araçlarda yol sorunu çıkarabilmektedir (ASCII klasör adı, ör. `yolbilet`, önerilir).
    2. `views/layouts/main.php` Bootstrap 5.3.3'ü harici CDN'den (`cdn.jsdelivr.net`) yüklemektedir; internetsiz sunum ortamında stil bozulabilir.
    3. `database/seed.sql` temiz veritabanında bugünden sonraki 8 gün için dinamik sefer üretir (`DATE_ADD(CURRENT_DATE(), INTERVAL 1..8 DAY)`) ve `INSERT IGNORE` sayesinde tekrar çalıştırıldığında mükerrer kayıt oluşturmaz — ancak **mevcut kurulu veritabanında** ID 1–8 zaten eski tarihli (16–23 Aralık) olduğu için `seed.sql` tekrar çalıştırılsa bile eski seferleri güncellemez.
    4. `.env` ve `.codex-build/` klasörü teslim paketine dâhil edilmemelidir.
- **Şu An Teslim Edilebilir mi?** **HAYIR.** MySQL modunda çekirdek bilet satın alma ve koltuk seçimi akışı **HTTP 500** verdiği için mevcut hâliyle teslim edilmesi hâlinde canlı gösterimde temel senaryolar başarısız olacaktır.

---

## 16. Önerilen Düzeltme Sırası

1. **[KRİTİK — P0] `PdoTripRepository::find()` Düzeltmesi:** `JOIN bus_types bt ON bt.id=b.bus_type_id` eklenip `bt.layout, bt.seat_count, b.plate AS bus_plate` döndürülmesi (T10–T15 ve bilet iptalini anında çalışır hâle getirir).
2. **[YÜKSEK — P1] `PdoTripRepository::search()` Düzeltmesi:** `b.plate AS bus_plate` ve `AND t.departure_at > NOW()` eklenmesi; geçmiş/kalkmış seferlerin kapatılması; `from === to` için Türkçe uyarı mesajı eklenmesi (T07, T08, T09).
3. **[YÜKSEK — P1] İş Kuralı Hatalarının Giderilmesi:** `TcknValidator` pozitif mod düzeltmesi; `GenderRuleService` + `TicketPurchaseService` etap çakışması bazlı cinsiyet kontrolü; `AuthService` 8 karakter parola uyumu.
4. **[YÜKSEK — P1] Ücret ve Sefer Tutarsızlıklarının Giderilmesi:** Güzergâh eklemede etap ücreti desteği, `trips.fare_kurus` ile `segment_fare_kurus` tutarlılığı, `arrival_at` için `departure_offset_minutes` kullanımı, iptalde `orders.payment_status='refunded'`.
5. **[YÜKSEK — P1] Canlı Örnek Verilerin Güncellenmesi:** Tüm 8 güzergâh için gelecek tarihli seferler, temiz örnek `passenger` hesabı eklenmesi, test artığı kayıtların (`aaaa`, `123@gmail.com`) temizlenmesi ve `json_seed.json` güncellenmesi.
6. **[ORTA — P2] Arayüz, JS ve Güvenlik İyileştirmeleri:** CSRF durum kodunun `419 -> 403` yapılması, `app.js` sayfa yenilemede seçili kilit/geri sayım ve etap değişiminde ücret güncellemesi, checkout geri sayımı (FR-28/FR-29), bilet kartında biniş/iniş durakları (FR-22), `/trips` çubuğunda buton örtüşmesinin giderilmesi, formda hatalı gönderimde eski değerlerin korunması, `session_write_close()` ve HTTP güvenlik başlıkları.
7. **[ORTA — P2] Yönetim Paneli ve Rapor Tamamlama:** Tarih aralığı filtreli JOIN'li rapor (FR-26), otobüs güncelleme/pasife alma (FR-08) ve mümkünse şehir/durak yönetimi (FR-05).
8. **[ORTA — P2] PDO Entegrasyon Testleri & PSR-12:** MySQL üzerinde çalışan PHPUnit entegrasyon + eşzamanlılık testlerinin eklenmesi, `composer format` çalıştırılması, ölü dosyaların (`.codex-build/`, kullanılmayan sınıflar) temizlenmesi.
9. **[ORTA — P2] Dokümantasyon ve Diyagram Senkronizasyonu:** Gerçek SQL şemasıyla birebir uyumlu güncel ER diyagramı, güncel sınıf diyagramı, genişletilmiş `test-raporu.md`, `tasarim.md`, `ai-gunlugu.md` (kabul/değiştirilen/reddedilen) ve kök `README.md` güncellenmesi.

---

## 17. Genel Proje Değerlendirmesi

YolBilet projesi, mimari omurga (katmanlı yapı, Repository & Strategy desenleri, DI, `ClockInterface`, native PDO prepared statements, bcrypt, CSRF, TCKN maskeleme) ve arayüz tasarımı açısından **sağlam bir temel** üzerine kurulmuştur. Ayrıca önceki belgelendirme çalışmalarında dürüst bir yaklaşım sergilenmiştir.

Bununla birlikte, JSON'dan MySQL'e geçiş sonrasında **canlı MySQL üzerinde uçtan uca test yapılmaması** nedeniyle `PdoTripRepository::find()` içindeki tek bir eksik `JOIN` (`bus_types`), uygulamanın tüm çekirdek değer önerisini (koltuk haritası, 10 dakikalık kilit, satın alma ve iptal) **HTTP 500** ile durdurmuştur. Buna ek olarak geçmiş tarihli seferlerin arama ekranında görünmesi, 7 güzergâhın gelecek seferinin kalmaması, `TcknValidator` negatif mod hatası, `GenderRuleService` etap çakışması eksiği ve ER diyagramı–SQL şeması uyumsuzluğu projenin şu anki hâliyle teslim edilmesini engellemektedir.

Önerilen düzeltme sırası (özellikle P0 ve P1 maddeleri) uygulandığında proje hem teknik olarak sağlam hem de 3. Aşama teslim şartlarını yüksek düzeyde karşılayan, sunuma hazır bir yazılıma dönüşecektir.


---

## 18. 23 Aralık 2026 Düzeltme ve Yeniden Doğrulama Özeti

İlk denetimde tespit edilen tüm **KRİTİK (K01)**, **YÜKSEK (K02–K09)** ve **ORTA (O01–O06)** öncelikli sorunlar mevcut mimari ve tasarım korunarak giderilmiştir:

- **SQL ve Veritabanı:** Mevcut `otobus_bilet` veritabanı yedeklendikten sonra `database/schema.sql`, `database/migrations/001_initial_schema.sql`, `002_constraints_and_indexes.sql` ve **50 ileri tarihli, çakışmasız, 8 güzergâha dengeli dağıtılmış örnek sefer** içeren `database/seed.sql` önce izole `otobus_bilet_test`, ardından `otobus_bilet` üzerinde doğrulanmıştır.
- **Düzeltilen Kritik/Yüksek Hatalar:** `PdoTripRepository::find()` (`JOIN bus_types`), `PdoTripRepository::search()` (`b.plate AS bus_plate`, `t.departure_at > NOW()`), fiyatlandırma tekleştirmesi (`route_stops.segment_fare_kurus` <-> `trips.fare_kurus`), `departure_offset_minutes` tabanlı varış hesabı, otobüs zaman çakışması engeli, `TcknValidator` pozitif mod, `GenderRuleService` etap çakışması, çok biletli siparişte kısmi/tam iptal `orders.payment_status`, 8 karakter parola, CSRF `403`, güvenlik başlıkları, `session_write_close()`, form eski değerlerinin korunması, `app.js` sayfa yenilemede kilit kurtarma + etap güncelleme + `?v=<filemtime>` cache-busting, checkout geri sayımı, bilet durak gösterimi, şehir/güzergâh/otobüs/koltuk planı yönetimi ve tarih filtreli JOIN'li raporlar tamamlanmıştır.
- **Güncel Doğrulama Sonuçları:** PHP syntax `0 hata`, PHPUnit **`19 test / 106 assertion OK`** (11 birim + 8 MySQL entegrasyon), PHPStan level 5 **`No errors`**, PSR-12 **`0 of 83 files`**, canlı E2E HTTP (bilet satın alma, PNR sorgu, iptal, eşzamanlı 409 kilit, raporlar) ve gerçek tarayıcı testleri (0 JS konsol/ağ hatası, 375px taşmasız) başarıyla geçmiştir.
- **Güncel ER Diyagramı:** `docs/er-diyagrami.mmd`, `docs/er_diyagrami.png` ve `docs/er_diyagrami.jpeg` gerçek 11 tabloluk SQL şemasıyla birebir uyumlu olarak yenilenmiştir.
- **Kalan Kapsam Sınırları:** 50 eşzamanlı kullanıcı stres/yük testi (NFR-01/NFR-02) ve Firefox/Edge/Safari çapraz tarayıcı testi (NFR-17) gerçekleştirilmemiştir.

---

## 19. 25–30 Aralık 2026 — Ek Doğrulamalar, 50 Kullanıcı Yük Testi ve Teslim Öncesi Güncelleme

Önceki denetim ve düzeltme raporlarına dokunulmadan şu ek doğrulamalar ve iyileştirmeler tamamlanmıştır:

- **Gerçek Satın Alınan Biletin Salt-Okunur Doğrulaması:** Kullanıcının canlı satın aldığı bilet üzerinde PNR sorgulama, TCKN maskeleme, biniş/iniş durakları, misafir satın alma (`orders.user_id = NULL`) ile `/tickets/mine` davranışı, yönetici satış/doluluk raporuna yansıması ve DB bütünlüğü `9/9` kontrolle doğrulandı (`docs/son-satin-alma-dogrulama.md`).
- **50 Eşzamanlı Kullanıcı Yük Testi (`NFR-01`, `NFR-02`, `NFR-09`):** Canlı Apache + PHP 8.3 + MySQL 8.4 üzerinde hiçbir kayıt değiştirilmeden toplam **950 eşzamanlı GET isteği** (tek dalga 4×50 + sürekli 3×250) çalıştırıldı: **950 / 950 başarı (`0` hata)**, ortalama `55–102 ms`, en yavaş `378,9 ms` ile 2 sn (`NFR-01/02`) ve 1 sn (`NFR-09`) sınırları karşılandı.
- **Sunum ve GitHub Teslim Hazırlığı:** 13 slaytlık Canva sunumu (gerçek ekran görüntüleri, güncel ER diyagramı, 3 grafik, 4 örnek assertion senaryosu ve 50 kullanıcı yük testi özeti) tamamlandı; `.gitignore` önbellek dizinlerini (`/var/`, `/.phpunit.cache/`, `/.php-cs-fixer.cache`, `/.codex-build/`) dışlayacak şekilde güncellendi.
- **Güncel Kalan Kapsam Sınırı:** Yalnızca çoklu tarayıcı çapraz testi (`NFR-17` — Firefox, Edge, Safari) yapılmamıştır; uygulama Chromium tabanlı tarayıcıda canlı doğrulanmıştır.
