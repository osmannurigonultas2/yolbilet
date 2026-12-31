# Tasarım ve Mimari

## 1. Katmanlı Mimari

Uygulama harici PHP framework kullanmadan 6 sorumluluk katmanına ayrılmıştır:

| Katman | Dizin | Sınıflar ve Görev |
|---|---|---|
| Giriş / Ön Yüz | `public/` | `index.php` (güvenlik başlıkları + bootstrap), `.htaccess`, `assets/css/app.css`, `assets/js/app.js` |
| Çekirdek Altyapı | `src/Core/` | `Application`, `Router`, `Session`, `Csrf`, `Database`, `View`, `HttpException`, `ClockInterface`, `SystemClock`, `MockClock` |
| Kontrolcü | `src/Controller/` | `HomeController`, `AuthController`, `TripController`, `TicketController`, `AdminController` |
| Servis (İş Kuralları) | `src/Service/` | `CatalogService`, `TripService`, `SeatInventoryService`, `SeatLockService`, `SeatAvailabilityService`, `TicketPurchaseService`, `TicketService`, `AuthService`, `AdminService`, `GenderRuleService`, `TcknValidator`, `SeatLimitService`, `PnrGenerator`, `RefundPolicy`, `FullRefundPolicy`, `HalfRefundPolicy`, `NoRefundPolicy`, `TripBatchService`, `IdentityMasker`, `RouteSegment` |
| Veri Erişimi | `src/Repository/` | 6 arayüz (`Admin`, `Catalog`, `SeatLock`, `Ticket`, `Trip`, `User`) + `Pdo\*` (MySQL 8) ve `Json\*` uyarlamaları |
| Görünüm | `views/` | `layouts/main.php`, `home.php`, `auth/*`, `trips/*`, `tickets/*`, `admin/dashboard.php`, `errors/error.php` |

`Application::fromEnvironment()` `APP_STORAGE` değerine göre (`mysql` varsayılan, `json` alternatif) ilgili repository kümesini kurar. MySQL modunda `JsonStore` başlatılmaz.

## 2. Tasarım Desenleri

1. **Repository Deseni:** İş kuralları depolama ayrıntısından ayrıştırılmıştır. Servisler yalnızca `src/Repository/*Interface` sözleşmelerini bilir; depolama `Pdo\*` ve `Json\*` arasında tek yapılandırma anahtarıyla değiştirilebilir.
2. **Strategy Deseni:** İptal iade hesabı `RefundStrategyInterface` üzerinden `FullRefundPolicy` (>24 sa %100), `HalfRefundPolicy` (6–24 sa %50) ve `NoRefundPolicy` (<6 sa %0) stratejileriyle ayrıştırılmıştır.
3. **Dependency Injection (DI):** Tüm servisler bağımlılıklarını (`Repository`, `ClockInterface`, doğrulayıcılar) kurucudan alır; böylece zaman bağımlı kilit ve iade kuralları `MockClock` ile deterministik test edilir.

## 3. Fiyatlandırma, Süre ve İş Akışı Kararları

- **Tekleştirilmiş Fiyatlandırma:** Etap ücretlerinin tek kaynağı `route_stops.segment_fare_kurus` (kuruş) alanıdır. Ara duraklı veya tam yolculuk ücreti `from_stop <= stop_order < to_stop` aralığının toplamıdır. `trips.fare_kurus` güzergâhın tam etap toplamıyla senkronize tutulur; böylece yolcu arama, koltuk seçimi, checkout, bilet ve yönetici raporunda aynı sefer için tek fiyat görünür. Bilet ve sipariş tutarları satış anı snapshot'ı olarak saklanır.
- **Varış Süresi Hesabı:** Sefer oluşturulurken veya güncellenirken `arrival_at` güzergâhın son durağındaki `route_stops.departure_offset_minutes` değerine göre hesaplanır; aynı otobüs için çakışan zaman aralığında ikinci aktif sefer engellenir.
- **Eşzamanlılık ve Kilit:** `PdoSeatLockRepository::create()` ve `PdoTicketRepository::createOrder()` işlemleri `trips` satırını `SELECT ... FOR UPDATE` ile kilitleyerek InnoDB transaction içinde yürütür. Etap çakışması yarı açık aralık (`a.from_stop < b.to_stop AND b.from_stop < a.to_stop`) kuralıyla denetlenir.
- **İptal ve Sipariş Durumu:** `PdoTicketRepository::cancel()` ilgili bilet satırını `FOR UPDATE` ile kilitleyip `status='cancelled'` ve `refund_kurus` yazar; aynı siparişe ait kalan aktif bilet sayısı `0` olduğunda `orders.payment_status='refunded'` güncellenir (kısmi iptalde diğer aktif biletler etkilenmez).
- **AJAX Koltuk Güncelleme:** `GET /api/trips/{id}/seats` uç noktası `session_id()` okuduktan hemen sonra `session_write_close()` çağırarak PHP oturum kilidini serbest bırakır; istemci 900 ms aralıkla hafif JSON yoklaması yapar ve sayfa yenilendiğinde kendi aktif kilitlerini ve gerçek `expires_at` geri sayımını sunucudan geri yükler.

## 4. Güncel Veritabanı ve ER Diyagramı

Veritabanı adı `otobus_bilet` olup 11 InnoDB/utf8mb4 tablodan oluşur. Kesin kaynak dosyalar `database/schema.sql`, `database/migrations/001_initial_schema.sql` ve `database/migrations/002_constraints_and_indexes.sql` dosyalarıdır.

- **Görsel ER Diyagramı:** [er_diyagrami.png](er_diyagrami.png) ([er_diyagrami.jpeg](er_diyagrami.jpeg))
- **Düzenlenebilir Mermaid Kaynağı:** [er-diyagrami.mmd](er-diyagrami.mmd)

```mermaid
erDiagram
    users ||--o{ orders : "places (user_id)"
    orders ||--|{ tickets : "contains (order_id)"
    passengers ||--o{ tickets : "assigned (passenger_id)"
    trips ||--o{ tickets : "issues (trip_id)"
    trips ||--o{ seat_locks : "holds (trip_id)"
    routes ||--o{ trips : "schedules (route_id)"
    buses ||--o{ trips : "operates (bus_id)"
    bus_types ||--o{ buses : "defines (bus_type_id)"
    routes ||--|{ route_stops : "has stops (route_id)"
    cities ||--o{ route_stops : "located at (city_id)"
```

## 5. Referans Mimari Görseller

- [Güncel ER diyagramı (11 tablo, SQL uyumlu)](er_diyagrami.png)
- [Katman mimarisi şeması](mimarivekatman_semasi.jpeg)
- [Arayüz sayfa haritası](arayuz_sayfa_haritasi.jpeg)
- [İlk tasarım sınıf diyagramı (tarihsel referans)](class_diyagram.jpeg)
