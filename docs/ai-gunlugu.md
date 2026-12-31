# Yapay Zekâ Kullanım Günlüğü

Bu günlük, YolBilet geliştirme ve denetim sürecinde yapay zekâdan alınan önerilerin hangilerinin **kabul edildiğini**, hangilerinin **değiştirilerek uygulandığını** ve hangilerinin **reddedildiğini** gerekçeleriyle belgelemektedir.

## 20–26 Kasım 2026 — İlk Teslim Hazırlığı ve JSON Sürümü
- **Kabul edilen:** PHPStan yapılandırması (`phpstan.neon`), PSR-12 `php-cs-fixer` ayarları ve `database/migrations/001_initial_schema.sql` ayrımı eklendi.
- **Değiştirilen:** Genel şablon servis sınıfları yerine SRS FR-01–FR-31 gereksinimlerine doğrudan bağlı `SeatInventoryService`, `SeatLockService`, `GenderRuleService` ve Strategy tabanlı `RefundPolicy` uyarlandı.

## 15–16 Aralık 2026 — MySQL `otobus_bilet` Geçişi
- **Kabul edilen:** Veritabanı adının `otobus_bilet` olarak tekilleştirilmesi, PDO oturumunda `+03:00` saat dilimi kullanılması ve `database/seed.sql` içinde `INSERT IGNORE` + `CURRENT_DATE()` kullanılması kabul edildi. Ayrıca `composer install` sonrası ilk PHPStan çıktısındaki iki uyarı (`Application::$root` kullanılmayan alan ve `CoreBusinessRulesTest` içindeki `assertTrue(true)`) ile sefer arama sorgusundaki ilk `b.layout` JOIN hatası giderildi.
- **Değiştirilen:** Windows Türkçe karakterli klasör yolunda MySQL CLI `SOURCE` hatası nedeniyle içe aktarma PHP PDO / phpMyAdmin üzerinden yapıldı.

## 23 Aralık 2026 — Kapsamlı Teknik Denetim, Hata Düzeltme ve 50 Seferli Yeniden Yapılandırma
- **Kabul edilen öneriler:**
  1. `PdoTripRepository::find()` içindeki `Unknown column 'b.layout'` kritik SQL hatasının `JOIN bus_types` ile giderilmesi ve `PdoTripRepository::search()` içine `b.plate AS bus_plate` ile `AND t.departure_at > NOW()` eklenmesi (canlı HTTP 500 ve geçmiş sefer hatasını çözdü).
  2. Fiyatlandırmanın tek gerçek kaynak olarak `route_stops.segment_fare_kurus` üzerinde birleştirilmesi ve `trips.fare_kurus` ile `arrival_at` (`departure_offset_minutes`) değerlerinin senkronize edilmesi.
  3. `TcknValidator` negatif modulo düzeltmesi (`19191919190` sınır vakası) ve `GenderRuleService` içinde `RouteSegment::overlaps()` tabanlı etap çakışması kontrolü.
  4. `PdoTicketRepository::cancel()` içinde çok biletli siparişlerde tüm biletler iptal edildiğinde `orders.payment_status='refunded'` güncellenmesi.
  5. `Router` CSRF yanıtının `419` yerine standart `403` yapılması, `Session::destroy()`, güvenlik başlıkları ve `session_write_close()` eklenmesi.
  6. İzole `otobus_bilet_test` veritabanında çalışan 8 yeni MySQL PDO entegrasyon testi (`tests/MysqlIntegrationTest.php`) ve 50 çakışmasız ileri tarihli sefer içeren güncel `database/seed.sql`.
  7. Gerçek 11 tabloluk SQL şemasıyla birebir uyumlu yeni ER diyagramı (`docs/er-diyagrami.mmd`, `docs/er_diyagrami.png`, `docs/er_diyagrami.jpeg`).
- **Değiştirilerek uygulanan öneriler:**
  1. Form hatalarında eski değerlerin korunması için PRG yönlendirmesi yerine `HTTP 422` ile aynı formun güvenli eski alan değerleriyle (`password`, `card_number`, `card_cvv` hariç) tekrar render edilmesi tercih edildi — böylece hem HTTP 422 test semantiği hem kullanıcı girdisinin korunması birlikte sağlandı.
  2. `passengers.identity_number` üzerinde `UNIQUE` kısıtı konulması önerisi yerine indeks (`idx_passenger_identity`) tercih edildi; çünkü aynı yolcu farklı seferlerde tekrar bilet alabilmektedir.
- **Reddedilen öneriler:**
  1. **Framework'e geçiş veya arayüzü sıfırdan yazma:** Hocanın framework yasağı ve mevcut tasarımı koruma kuralı gereği reddedildi.
  2. **Koltuk polling aralığını 2–3 saniyeye çıkarma:** NFR-09 gereksinimi koltuk güncellemelerini 1 saniyenin altında tanımladığı için reddedildi; bunun yerine `session_write_close()` ile oturum kilidi kaldırılmış 900 ms hafif JSON polling uygulandı ve gecikme canlı ölçüldü.
  3. **Teslim ZIP paketi oluşturma ve projeyi başka klasöre kopyalama:** Kullanıcının son kararı gereği reddedildi; tüm çalışmalar doğrudan mevcut proje dizininde tamamlandı.

## 25–30 Aralık 2026 — Canlı Bilet Doğrulaması, 50 Kullanıcı Yük Testi, Sunum ve GitHub Hazırlığı
- **Kabul edilen öneriler:**
  1. Kullanıcının canlı satın aldığı biletin mevcut kayıtları değiştirmeden/iptal etmeden PNR, Biletlerim, yönetici raporu ve SQL bütünlüğü açısından doğrulanması (`docs/son-satin-alma-dogrulama.md`).
  2. `NFR-01`, `NFR-02` ve `NFR-09` için canlı Apache + MySQL üzerinde proje dosyalarını değiştirmeden 50 eşzamanlı kullanıcı salt-okunur yük testi (950/950 başarı, max 378,9 ms) çalıştırılması ve sonuçların `docs/test-raporu.md` ile `docs/izlenebilirlik.md` belgelerine işlenmesi.
  3. 13 slaytlık Canva sunumunun gerçek ekran görüntüleri, güncel ER diyagramı ve Matplotlib grafikleriyle hazırlanması; Slayt 13'e 4 somut assertion örneği ve 50 kullanıcı yük testi özet kutusunun eklenmesi.
  4. `.gitignore` dosyasına `/var/`, `/.phpunit.cache/`, `/.php-cs-fixer.cache` ve `/.codex-build/` kalıplarının eklenmesi.
- **Değiştirilerek uygulanan öneriler:**
  1. İlk 12 slaytlık sunum metinlerindeki doğrudan sütun ve metot adları (`tickets.fare_kurus`, `orders.total_kurus`, `PdoSeatLockRepository::create()` vb.) kullanıcı geri bildirimi üzerine teknik anlam korunarak konuşma diline sadeleştirildi; Slayt 12 metrik ifadesi "19 test senaryosu, 106 kontrol noktası" biçiminde düzenlendi.
  2. Canva görsel yükleme adımında Python `urllib` ile alınan `HTTP 403` hatası nedeniyle `curl.exe --data-binary` ile ham yükleme yöntemine geçildi.
- **Reddedilen öneriler:**
  1. Mevcut raporların silinip baştan yazılması yerine mevcut geçmiş kayıtların korunup yeni dönemin (`25–30 Aralık 2026`) eklemeli olarak işlenmesi tercih edildi.
