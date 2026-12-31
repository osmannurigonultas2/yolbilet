# Test Raporu

## 1. Otomatik Testler (PHPUnit + PHPStan + PSR-12)

23 Aralık 2026 son doğrulama çıktıları (PHP 8.3.28, MySQL 8.4.7):

| Araç / Suite | Komut | Sonuç |
|---|---|---|
| **PHP Syntax** | `php -l` (`public`, `src`, `tests`, `views`, `bin`) | **0 hata** |
| **PHPUnit — Unit** (`CoreBusinessRulesTest`) | `php vendor/bin/phpunit --testsuite Unit` | **11 test, geçti** |
| **PHPUnit — Integration** (`MysqlIntegrationTest`, `otobus_bilet_test`) | `php vendor/bin/phpunit --testsuite Integration` | **8 test, geçti** |
| **PHPUnit Toplam** | `php vendor/bin/phpunit` | **19 test, 106 assertion, OK** |
| **PHPStan (Level 5)** | `composer analyse` | **`[OK] No errors`** |
| **PHP-CS-Fixer (`@PSR12`)** | `php vendor/bin/php-cs-fixer fix --dry-run` | **`Found 0 of 83 files that can be fixed`** |

### Birim Test Kapsamı (`tests/CoreBusinessRulesTest.php` — 11 test)
- Etap çakışması (`RouteSegment::overlaps` ve `SeatAvailabilityService`).
- 600 saniyelik geçici koltuk kilidinin `MockClock` ile 599. saniyede aktif, 601. saniyede sona ermiş olması.
- Aynı koltuğa çakışan ikinci satışın atomik olarak reddi.
- Etap bazlı yan yana karşı cinsiyet kuralı (çakışmayan etapta izin, aynı siparişte izin, çakışan farklı siparişte engel).
- TCKN doğrulama algoritması (negatif modulo sınır vakaları `19191919190`, `19090909018` ve `10000000146` — sentetik test örnekleri) ve `10*******46` maskeleme.
- Tek işlemde en fazla 5 koltuk sınırı.
- Strategy tabanlı iade politikası (`>24 sa` %100, `6–24 sa` %50, `<6 sa` %0).
- İptal edilen biletin koltuğu tekrar satışa açması.
- PNR + TCKN eşleşmesi ve 100 ardışık PNR benzersizliği.
- Rol yetkilendirmesi (`403`), CSRF doğrulaması ve 7 günlük toplu sefer tarih üretimi.
- `AuthService` 8 karakter parola kabulü / 7 karakter reddi.

### Gerçek MySQL PDO Entegrasyon Test Kapsamı (`tests/MysqlIntegrationTest.php` — 8 test)
İzole `otobus_bilet_test` veritabanı üzerinde çalışır; demo `otobus_bilet` veritabanına dokunmaz:
1. 50 örnek seferin 8 güzergâhın tamamında gelecek aktif olduğu ve aranabildiği (`bus_plate` ve `fare_kurus` tutarlılığıyla).
2. `PdoTripRepository::find()` ile `bt.layout`, `bt.seat_count`, `b.plate AS bus_plate`, `r.name` dönüşü.
3. `PdoTripRepository::search()` geçmiş tarihli seferleri dışlaması.
4. `PdoCatalogRepository` (50 şehir, 2 otobüs tipi, 8 otobüs) ve `PdoUserRepository` (`admin@otobus.test`, `yolcu@otobus.test`, yeni kayıt).
5. **İki ayrı MySQL bağlantısıyla gerçek eşzamanlı koltuk kilitleme (`SELECT ... FOR UPDATE`)**, çakışan etapta ret, bitişik etapta kabul ve süresi dolmuş kilidin düşmesi.
6. Satın alma transaction'ı, PNR sorgulamada `from_city`/`to_city` dönüşü, 2 biletli siparişte kısmi iptalde `orders.payment_status='simulated'` korunması, tam iptalde `'refunded'` olması ve ikinci iptalin engellenmesi.
7. MySQL üzerinde uçtan uca etap bazlı karşı cinsiyet kuralı (`0→1` erkek varken `1→2` kadın kabul, `0→1` kadın ret).
8. `PdoAdminRepository` şehir/koltuk planı/otobüs CRUD, `departure_offset_minutes` tabanlı varış süresi (240 dk), otobüs zaman çakışma engeli ve tarih filtreli JOIN'li raporlarda çift sayım olmaması.

---

## 2. Temiz Kurulum ve 50 Örnek Sefer Doğrulaması

Hem izole `otobus_bilet_test` hem de uygulama veritabanı `otobus_bilet` üzerinde `schema.sql` -> `001_initial_schema.sql` -> `002_constraints_and_indexes.sql` -> `seed.sql` (2 kez idempotency testiyle) çalıştırıldı:

- **Temiz Kurulum Sonucu:** `total_trips = 50`, `route_count = 8`, `future_active_trips = 50`.
- **Güzergâh Dağılımı:** Route 1 (7), Route 2 (7), Route 3 (6), Route 4 (6), Route 5 (6), Route 6 (6), Route 7 (6), Route 8 (6) — her güzergâhta hem 2+1 hem 2+2 otobüs.
- **Tutarlılık Kontrolleri:** Otobüs zaman çakışması = **0**, ücret uyuşmazlığı = **0**, süre uyuşmazlığı = **0**, 2. seed çalıştırmada eklenen mükerrer satır = **0**.

---

## 3. Canlı HTTP ve Gerçek Tarayıcı Test Sonuçları

| Senaryo | Beklenen | Gerçekleşen | Durum |
|---|---|---|---|
| Ana sayfa (`/`) & 50 şehir | 200 OK, 50 şehir, güvenlik başlıkları | 200 OK (86 ms), 50 şehir, `nosniff`/`SAMEORIGIN`, `X-Powered-By` yok | **Geçti** |
| Geçersiz CSRF (`POST`) | 403 Forbidden | `HTTP/1.1 403 Forbidden` | **Geçti** |
| 8 güzergâhta canlı arama & plaka | Her güzergâhta gerçek plaka + tutarlı fiyat | 8/8 güzergâhta sefer + gerçek plaka (`34 ABC 123` vb.) | **Geçti** |
| Geçmiş tarih & aynı şehir | Geçmişte 0 sefer; aynı şehirde Türkçe uyarı | Dün için 0 sefer; `Kalkış ve varış şehri aynı olamaz` uyarısı | **Geçti** |
| Koltuk haritası & AJAX (`NFR-09`) | 200 OK, <1000 ms yanıt, 900 ms senkron | 200 OK, 5 istek ortalama **52,3 ms**, 27 koltuk doğru çizildi | **Geçti** |
| Etap değişimi (`Ankara → Sivas`) | Başlık, URL, ücret (`500 ₺`) ve Koltuk 5 müsait | Başlık, URL, `500,00 ₺` güncellendi; Koltuk 5 `available` oldu | **Geçti** |
| Eşzamanlı kilit (2 oturum) | 2. oturum `409 Conflict` | Oturum 1 kilitledi (`200`), Oturum 2 çakışan etapta reddedildi (`409`) | **Geçti** |
| Sayfa yenileme (`reload`) | Seçili koltuk, geri sayım ve checkout butonu korunur | Koltuk 12 `selected`, geri sayım `09:59 → 09:52`, buton aktif | **Geçti** |
| Checkout + Simüle ödeme + PNR | Sipariş & bilet kaydı, PNR üretimi | `200 OK`, 8 karakter PNR üretildi (`19191919190` TCKN geçti) | **Geçti** |
| PNR sorgulama (`DEMO2026` & test PNR) | Maskeli TCKN + biniş/iniş durakları | `10*******46`, `İstanbul` → `Ankara`, `900,00 ₺` doğru | **Geçti** |
| Test bileti iptali | `cancelled`, `%100` iade, `orders=refunded` | DB'de `cancelled`, `90000`, `refunded` doğrulandı, temizlendi | **Geçti** |
| Yolcu girişi & Biletlerim & Yetkisiz `/admin` | `DEMO2026`/`DEMO2027` görünür, `/admin` `403` | Her iki demo bilet göründü; `/admin` `403`; çıkışta cookie temizlendi | **Geçti** |
| Yönetici girişi & Rapor & Tarih filtresi | Metrikler, güzergâh tablosu, tarih filtresi | 6 metrik kartı, 8 güzergâh tablosu, tarih filtresi (`900,00 ₺`) geçti | **Geçti** |
| Mobil uyumluluk (`375x812`) & Konsol | Yatay taşma yok, 0 JS konsol hatası | Ana sayfa ve `/admin` taşmasız; `/trips` buton çakışması giderildi; 0 JS hatası | **Geçti** |

---

## 4. Bulunan ve Düzeltilen Çapraz/Tarayıcı Hataları
1. İlk canlı denetimde `PdoTripRepository::find()` `Unknown column 'b.layout'` nedeniyle tüm koltuk/checkout/iptal rotalarını `500` hatasına düşürüyordu → `JOIN bus_types` ile giderildi.
2. İlk tarayıcı doğrulamasında `/trips` filtre çubuğunda `Ara` butonu `Bugün` butonunu kapatıyordu → CSS Grid düzeniyle giderildi (~10,4 px boşlukla doğrulandı).
3. İkinci tarayıcı doğrulamasında tarayıcı eski `app.js` önbelleğini okuyarak etap güncellemesini ve sayfa yenilemede kilit geri yüklemesini kaçırıyordu → `views/layouts/main.php` içine `?v=<filemtime>` cache-busting eklenip yeniden doğrulandı.

## 5. Bilinen Sınırlar (23 Aralık 2026 İlk Tespit)
- **50 eşzamanlı kullanıcı yük testi (NFR-01 / NFR-02):** 23 Aralık 2026 tarihinde yalnızca tek kullanıcı ölçümü (52–86 ms) yapılmıştı; **25–30 Aralık 2026 ek aşamasında 50 eşzamanlı kullanıcı yük testi tamamlandı (bkz. Bölüm 6).**
- **Çoklu tarayıcı çapraz testi (NFR-17):** Gerçek tarayıcı testi Chromium tabanlı motor üzerinde yapılmıştır; Firefox, Edge ve Safari üzerinde ayrıca denenmemiştir.

---

## 6. 25–30 Aralık 2026 — Canlı Satın Alma Doğrulaması ve 50 Eşzamanlı Kullanıcı Yük Testi

### 6.1. Gerçek Satın Alınan Biletin Salt-Okunur Doğrulaması
Kullanıcı tarafından canlı arayüzde satın alınan gerçek biletin PNR sorgulama, Biletlerim ekranı, yönetici raporu ve veritabanı bütünlüğü üzerindeki etkisi mevcut kayıtları bozmadan doğrulandı (ayrıntılı rapor: `docs/son-satin-alma-dogrulama.md`):
- **PNR sorgulama:** Maskeli TCKN, biniş/iniş durakları, koltuk numarası, ücret ve yazdırılabilir görünüm (`9/9` kontrol) **Başarılı**.
- **Misafir satın alma ve Biletlerim:** `orders.user_id = NULL` olan misafir siparişin kayıtlı yolcu `/tickets/mine` listesinde görünmemesi SRS'e uygun beklenen davranış olarak doğrulandı.
- **Yönetici raporu ve SQL tutarlılığı:** Misafir biletin satış tutarı, aktif bilet adedi ve sefer doluluk oranına doğrudan SQL sorgusuyla birebir eşit yansıdığı kanıtlandı.

### 6.2. 50 Eşzamanlı Kullanıcı Yük Testi (`NFR-01`, `NFR-02`, `NFR-09`)
Canlı Apache + PHP 8.3 + MySQL 8.4 üzerinde hiçbir dosya veya veritabanı kaydı değiştirilmeden, yalnızca salt-okunur GET istekleriyle (`trip_id=4`, İstanbul → Sivas) 50 iş parçacıklı eşzamanlı yük testi uygulandı (`threading.Barrier(50)` ile eşzamanlı başlatma):

| Senaryo | İstek | Başarı | Ortalama | p95 | En Yavaş (Max) | SRS Sınırı | Sonuç |
|---|---:|---:|---:|---:|---:|---:|---|
| **Tek dalga — NFR-01 Sefer arama (`/trips`)** | 50 | 50 / 50 | 102,0 ms | 131,9 ms | 143,0 ms | ≤ 2000 ms | **Geçti** |
| **Tek dalga — NFR-02 Koltuk haritası (`/trips/4/seats`)** | 50 | 50 / 50 | 59,1 ms | 84,9 ms | 89,2 ms | ≤ 2000 ms | **Geçti** |
| **Tek dalga — NFR-09 Koltuk API (`/api/trips/4/seats`)** | 50 | 50 / 50 | 55,1 ms | 84,9 ms | 88,5 ms | ≤ 1000 ms | **Geçti** |
| **Tek dalga — Karma (25 arama + 15 koltuk + 10 API)** | 50 | 50 / 50 | 63,5 ms | 101,5 ms | 106,7 ms | ≤ 2000 ms | **Geçti** |
| **Sürekli yük — NFR-01 Sefer arama (50×5 tur)** | 250 | 250 / 250 | 65,6 ms | 299,7 ms | 375,0 ms | ≤ 2000 ms | **Geçti** |
| **Sürekli yük — NFR-02 Koltuk haritası (50×5 tur)** | 250 | 250 / 250 | 60,7 ms | 267,6 ms | 378,9 ms | ≤ 2000 ms | **Geçti** |
| **Sürekli yük — NFR-09 Koltuk API (50×5 tur)** | 250 | 250 / 250 | 65,9 ms | 271,2 ms | 291,1 ms | ≤ 1000 ms | **Geçti** |

- **Toplam:** `950 / 950` içerik doğrulamalı başarı (`0` HTTP/PHP/MySQL hatası, 419–513 istek/sn).
- **Karşılaşılan durumlar:** WampServer kapalıyken bağlantı reddi (`HTTP 000`) alındı; servis açıldıktan sonraki ilk soğuk `localhost` ısınma isteği 3,48 sn sürdü, ısınmış sunucuda 50 eşzamanlı yük altındaki tüm 950 istek 7,4–378,9 ms aralığında tamamlandı. Test yerel ağda (`127.0.0.1`) salt-okunur GET yükünü kapsar; yazma (eşzamanlı POST) yükü ayrı olarak `MysqlIntegrationTest` ve 2 oturumlu canlı 409 testiyle doğrulanmıştır.

---

## 7. Tarihsel Test İlerlemesi (16 Aralık → 30 Aralık 2026)

| Dönem | Otomatik Test / Kalite | Canlı & Yük Doğrulaması | O Tarih İtibarıyla Henüz Yapılmayanlar |
|---|---|---|---|
| **16 Aralık 2026** | `10` birim testi / `27` assertion, PHPStan `0` hata | Ana sayfa ve SQL sefer araması `HTTP 200`, JSON→SQL aktarımında `0` mükerrer / `0` sahipsiz bilet | Canlı SQL bilet al/iptal, eşzamanlılık testi, 50 kullanıcı yük testi, çoklu tarayıcı |
| **23 Aralık 2026** | `19` test / `106` assertion (`11` birim + `8` MySQL PDO entegrasyon), PHPStan `0`, PSR-12 `0` | 50 ileri tarihli sefer temiz kurulumu, 14 canlı HTTP/tarayıcı senaryosu, 2 oturumlu eşzamanlı `409` kilit testi, mobil `375px` | 50 kullanıcı yük testi (`NFR-01/02`), çoklu tarayıcı (`NFR-17`) |
| **25–30 Aralık 2026** | Aynı `19` test / `106` assertion korundu | Gerçek satın alınan biletin `9/9` salt-okunur doğrulaması, 50 eşzamanlı kullanıcı yük testi (`950/950`, max `378,9 ms`) | Yalnız çoklu tarayıcı çapraz testi (`NFR-17`: Firefox, Edge, Safari) |
