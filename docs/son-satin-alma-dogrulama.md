# YolBilet – Son Satın Alınan Biletin Doğrulama Raporu

- **Doğrulama Tarihi:** 23 Aralık 2026
- **Aktif Veritabanı:** `otobus_bilet` (MySQL 8.4.7)
- **Test Modu:** Tamamen salt-okunur doğrulama (hiçbir bilet iptal edilmedi, yeni kayıt oluşturulmadı, mevcut kayıt değiştirilmedi veya silinmedi).
- **Kişisel Veri Maskeleme Notu:** T.C. Kimlik numarası raporda yalnızca maskeli (`10*******46`), PNR kodu ise kısmi maskeli (`7D****CA`) gösterilmiştir.

---

## 1. Doğrulama Sonuç Tablosu

| Test | Sonuç | Kanıt |
|---|---|---|
| **Son satın alınan bileti bulma** | **Başarılı** | `otobus_bilet.tickets` tablosunda `DEMO2026`/`DEMO2027` dışında en yeni kayıt `tickets.id = 4` (`sold_at = 2026-12-23 23:01:58`, PNR `7D****CA`, `order_id = 4`, `trip_id = 1`, Koltuk `9`, `900,00 ₺`, `user_id = 1` / `admin@otobus.test`) olarak tespit edildi. **Önemli gerçek durum:** Bu bilet test başlamadan önce iptal edilmiş (`tickets.status = 'cancelled'`, `refund_kurus = 45000` / `450,00 ₺` = %50 iade, `orders.payment_status = 'refunded'`). |
| **PNR sorgulama** | **Kısmen başarılı** | Gerçek tarayıcıda `/tickets/lookup` üzerinden PNR + TCKN ile sorgulandı (`HTTP 200`, 0 JS/ağ hatası). PNR, yolcu adı, maskeli TCKN (`10*******46`), biniş/iniş durakları, kalkış tarihi, koltuk (`9`), ücret (`900,00 ₺`), durum (`İptal edildi`), iade (`450,00 ₺`), `Yazdır` butonu ve `@media print` CSS kuralları doğru çalıştı. **Eksik:** Bilet kartında **otobüs plakası ve koltuk düzeni** gösterilmiyor (`PdoTicketRepository.php:17-34`, `views/tickets/lookup.php:21-32`). |
| **Yolcu bilgilerinin doğruluğu** | **Başarılı** | Bilet sorgulamada ve Biletlerim ekranında yolcu adı (`Osman Nuri Gönültaş`), maskeli TCKN (`10*******46`) ve ücret (`900,00 ₺`) veritabanındaki `passengers` (`id = 4`) ve `tickets` (`id = 4`) kayıtlarıyla birebir eşleşti; açık TCKN sızmadı. |
| **Bilet duraklarının doğruluğu** | **Başarılı** | `tickets.from_stop = 0`, `to_stop = 1` değerleri hem `/tickets/lookup` (`Biniş durağı: İstanbul`, `İniş durağı: Ankara`) hem `/tickets/mine` (`İstanbul → Ankara`) ekranlarında doğru şehir adlarıyla gösterildi. |
| **Biletlerim ekranı** | **Başarılı** | Sipariş misafir değil, `orders.user_id = 1` (`admin@otobus.test`) hesabına bağlıdır. İlgili hesapla giriş yapılıp `/tickets/mine` açıldığında bilet listede eksiksiz görüntülendi (`İstanbul – Ankara – Sivas`, `İstanbul → Ankara`, `24.12.2026 21:00`, Koltuk `9`, `900,00 ₺`, `Osman Nuri Gönültaş`, `10*******46`, `İptal edildi`, `İade tutarı: 450,00 ₺`). |
| **Yönetici raporuna yansıması** | **Başarılı** | `/admin` metrikleri (`Toplam kullanıcı: 2`, `Gelecek aktif sefer: 57`, `Toplam bilet: 3`, `Aktif / İptal bilet: 2 / 1`, `Aktif satış geliri: 2.300,00 ₺`, `Toplam iade: 450,00 ₺`), güzergâh satış satırı (`İstanbul – Ankara – Sivas`: 7 sefer, 2 aktif, 1 iptal, `2.300,00 ₺`) ve `2026-12-24` tarih filtresi (`Toplam bilet: 2`, `Aktif / İptal: 1 / 1`, `Aktif satış geliri: 900,00 ₺`, `Toplam iade: 450,00 ₺`) SQL sonuçlarıyla birebir uyumlu. |
| **SQL satış tutarı kontrolü** | **Başarılı** | Doğrudan MySQL sorguları ile yönetici ekranı %100 eşleşti: Aktif bilet toplamı `SUM(fare_kurus WHERE status='active') = 230000 kr (2.300,00 ₺)`, iptal iade toplamı `SUM(refund_kurus WHERE status='cancelled') = 45000 kr (450,00 ₺)`. İptal edilen bilet aktif satış gelirine eklenmemiş, toplam iadeye doğru yansımıştır. |
| **Koltuk doluluk kontrolü** | **Başarılı** | `/trips/1/seats?from_stop=0&to_stop=1` ekranında iptal edilmiş olan Koltuk `9` yeniden **`available` (boş)** görünmektedir (FR-25 iptal sonrası koltuğun satışa açılması kuralı doğrulandı). Aynı seferdeki aktif `DEMO2026` bileti Koltuk `5` ise **`occupied` (Dolu · Kadın)** görünmekte; Sefer #1 doluluğu `/admin` ekranında `1/27 · 4%` ve `900,00 ₺` olarak doğru hesaplanmaktadır. |
| **Veritabanı bütünlüğü** | **Başarılı** | Test öncesi ve sonrası kayıt sayıları birebir aynı kaldı (`users=2, trips=57, orders=3, passengers=3, tickets=3, seat_locks=0`). `tickets.id = 4` kaydına ve diğer hiçbir kayda dokunulmadı. *(Not: Bilet test öncesi zaten `cancelled` durumdaydı ve aynen korundu.)* |

---

## 2. Son Satın Alınan Biletin Veritabanı Özeti (`otobus_bilet`)

| Alan | Değer |
|---|---|
| `tickets.id` / `orders.id` / `passengers.id` | `4` / `4` / `4` |
| PNR (kısmi maskeli) | `7D****CA` |
| Satın Alma Zamanı (`sold_at`) | `2026-12-23 23:01:58` |
| Bağlı Kullanıcı (`orders.user_id`) | `1` (`admin@otobus.test` — Sistem Yöneticisi) |
| Yolcu / Cinsiyet / TCKN | `Osman Nuri Gönültaş` / `male` / `10*******46` |
| Sefer (`trip_id = 1`) | `İstanbul – Ankara – Sivas` · Kalkış: `2026-12-24 21:00:00` · Varış: `2026-12-25 08:00:00` |
| Otobüs (`buses` + `bus_types`) | `34 ABC 123` · `2+1` (27 koltuk) |
| Etap & Koltuk | `from_stop = 0 (İstanbul)` → `to_stop = 1 (Ankara)` · Koltuk `9` |
| Ücret / Kart Son 4 Hane | `90.000 kuruş (900,00 ₺)` / `4242` |
| Bilet & Sipariş Durumu | `tickets.status = 'cancelled'`, `refund_kurus = 45000 (450,00 ₺)`, `orders.payment_status = 'refunded'` |

> **İade Oranı Doğrulaması (FR-24):** Satın alma/iptal zamanı (`2026-12-23 23:01:58`) ile sefer kalkışı (`2026-12-24 21:00:00`) arasında **21 saat 58 dakika** bulunduğundan `6–24 saat arası %50 iade` politikası (`HalfRefundPolicy`) çalışmış ve `900,00 ₺` ücretin tam yarısı olan `450,00 ₺` hesaplanmıştır.

---

## 3. Misafir Satın Alma vs. Biletlerim Ekranı Değerlendirmesi

- Bu son satın almada sipariş misafir olarak değil, oturumu açık olan **`admin@otobus.test` (`orders.user_id = 1`)** hesabıyla yapılmıştır; dolayısıyla `admin@otobus.test` hesabının `/tickets/mine` ekranında görünmektedir.
- **Misafir Satın Alma Durumu (Genel Değerlendirme):** Kullanıcı giriş yapmadan bilet aldığında `orders.user_id` veritabanında `NULL` olarak kaydedilir (`schema.sql:72`). Bu durumda bilet herhangi bir kullanıcı hesabına ait olmadığından hiçbir hesabın `/tickets/mine` ekranında listelenmez — bu bir **hata değil, beklenen davranıştır** (`views/tickets/mine.php:2`: *"Giriş yapmışken aldığınız biletler burada görünür."*).
- **SRS Uyumu:** `docs/srs.md` gereksinimlerinde misafir bilet erişimi **FR-23** (*"PNR ve yolcunun T.C. kimlik numarasıyla bilet sorgulanır"*) üzerinden sağlanır. Öte yandan yönetici rapor sorguları (`PdoAdminRepository::report()`) `tickets` ve `trips` tabloları üzerinden hesaplandığı için `orders.user_id IS NULL` olan misafir biletleri de satış, gelir ve doluluk istatistiklerine eksiksiz dâhil edilir.

---

## 4. Yönetici Paneli vs. Doğrudan SQL Karşılaştırması

| Metrik | Doğrudan MySQL Sorgusu | `/admin` Ekranı | Tarih Filtreli (`2026-12-24`) | Eşleşme |
|---|---:|---:|---:|---|
| Toplam kullanıcı | `2` | `2` | `2` | Birebir |
| Gelecek aktif sefer | `57` | `57` | `4` | Birebir |
| Toplam bilet | `3` | `3` | `2` | Birebir |
| Aktif bilet | `2` | `2` | `1` | Birebir |
| İptal edilmiş bilet | `1` | `1` | `1` | Birebir |
| Aktif satış geliri | `2.300,00 ₺` (`230000 kr`) | `2.300,00 ₺` | `900,00 ₺` | Birebir |
| Toplam iade | `450,00 ₺` (`45000 kr`) | `450,00 ₺` | `450,00 ₺` | Birebir |
| Sefer #1 (`24.12.2026 21:00`) doluluk | `1 / 27 (%3,7 → %4)` | `1/27 · 4%` | `1` aktif, `1` iptal | Birebir |
| Sefer #1 aktif gelir | `900,00 ₺` | `900,00 ₺` | `900,00 ₺` | Birebir |

---

## 5. Tespit Edilen Eksikler / İyileştirme Notları

1. **Bilet Kartında Otobüs Plakası ve Koltuk Düzeni Eksikliği (Düşük/Orta):**
   - **Konum:** `src/Repository/Pdo/PdoTicketRepository.php` (satır 17–34 ve 48–66), `views/tickets/lookup.php` (satır 21–32), `views/tickets/mine.php` (satır 16–23).
   - **Neden:** `findByPnrAndIdentity()` ve `findByUser()` sorguları `buses` ve `bus_types` tablolarını JOIN etmediği için bilet kartında koltuk numarası (`9`) görünmesine karşın otobüs plakası (`34 ABC 123`) ve koltuk düzeni (`2+1`) gösterilmemektedir.
2. **Son Biletin Durum Notu:**
   - En son satın alınan bilet (`tickets.id = 4`) doğrulama başladığında hâlihazırda `cancelled` (`450,00 ₺` iade) durumundaydı. Bu nedenle aktif satış gelirine değil, iptal bilet sayısına (`1`) ve toplam iade tutarına (`450,00 ₺`) yansımıştır; Koltuk `9` ise tekrar satışa açılmıştır (`available`). Eğer **aktif** bir biletin satış gelirini ve doluluğunu canlı gözlemlemek isterseniz yeni bir aktif satın alma yapıp iptal etmeden kontrol edebilirsiniz.
3. **Veritabanı Bütünlüğü Kanıtı (Önce / Sonra):**
   - Test Öncesi: `users=2, cities=50, routes=8, route_stops=20, bus_types=2, buses=8, trips=57, orders=3, passengers=3, tickets=3, seat_locks=0`
   - Test Sonrası: `users=2, cities=50, routes=8, route_stops=20, bus_types=2, buses=8, trips=57, orders=3, passengers=3, tickets=3, seat_locks=0`
   - JS Konsol Hatası: `0`, HTTP `>= 400` Ağ Hatası: `0`.
