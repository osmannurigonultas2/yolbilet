# Üçüncü Aşama Süreç Raporu

## 1. JSON'dan SQL'e Geçiş ve Başlangıç Kurulumu (15–16 Aralık 2026)
- Uygulama markası **YolBilet**, aktif MySQL veritabanı adı **`otobus_bilet`** olarak tekilleştirildi.
- Eski `yolbilet` veritabanı kaldırılıp 11 tabloluk InnoDB/utf8mb4 şema `otobus_bilet` üzerinde kuruldu; `.env` dosyası `APP_STORAGE=mysql` moduna alındı.
- JSON repository ve `database/json_seed.json` dosyaları alternatif demo modu olarak korundu.
- `bin/import-json-to-mysql.php` ile mevcut kayıtlar aktarıldı (`50` alfabetik şehir, `8` güzergâh, `20` durak, `8` otobüs, `22` sefer, `4` sipariş/yolcu/bilet); tekrar çalıştırmada `0` mükerrer kayıt ve `0` sahipsiz bilet doğrulandı.
- **Karşılaşılan hatalar ve 16 Aralık düzeltmeleri:**
  - *MySQL 1298 saat dilimi hatası:* Yerel WampServer MySQL kurulumunda adlandırılmış `Europe/Istanbul` saat dilimi tablosu bulunmadığı için bağlantı hata verdi; MySQL oturumu `+03:00`, PHP tarafı `Europe/Istanbul` ayarlanarak çözüldü.
  - *Sefer arama `b.layout` sütun hatası:* `PdoTripRepository` arama sorgusunda `layout` ve `seat_count` alanları `buses` yerine `bus_types` JOIN'i üzerinden okunacak şekilde düzeltildi (aynı eksikliğin `find()` metodunda kaldığı 23 Aralık denetiminde tespit edildi).
  - *İlk PHPStan kurulumu ve 2 uyarı:* `composer install` ardından `Application::$root` kullanılmayan alan ve `CoreBusinessRulesTest` içindeki işlevsiz `assertTrue(true)` düzeltilerek PHPStan `0` hataya indirildi (`10 test / 27 assertion`).
- **16 Aralık itibarıyla kalan işler:** Canlı SQL üzerinden uçtan uca bilet al/iptal, eşzamanlı koltuk kilidi testi, 50 kullanıcı yük testi ve ikinci tarayıcı testi o tarihte henüz yapılmamıştı (sonraki 23 Aralık ve 25–30 Aralık aşamalarında sırayla tamamlandı).

## 2. Kapsamlı Teknik Denetim ve Kök Neden Tespiti (23 Aralık 2026)
Canlı MySQL ve tarayıcı denetiminde (`docs/proje-denetim-raporu.md`) şu kritik/yüksek sorunlar saptandı:
- `PdoTripRepository::find()` sorgusunda `bus_types` JOIN'i eksik olduğu için tüm koltuk, kilit, checkout ve iptal rotaları `HTTP 500` veriyordu.
- `PdoTripRepository::search()` plaka döndürmüyor ve geçmiş/kalkmış seferleri filtrelemiyordu.
- Admin tablosu (`trips.fare_kurus`) ile yolcu araması (`route_stops.segment_fare_kurus`) farklı ücret gösteriyordu; sefer varışı sabit `+10 saat` hesaplanıyordu.
- `TcknValidator` negatif modulo hatası, `GenderRuleService` etap çakışması eksiği, 7/8 güzergâhta gelecek sefer kalmaması, ER diyagramı uyumsuzluğu ve MySQL entegrasyon testi yokluğu tespit edildi.

## 3. Uygulanan Düzeltmeler ve Teknik Kararlar (23 Aralık 2026)
- **Güvenli Yedek & Şema Yenileme:** Mevcut `otobus_bilet` veritabanının tam SQL yedeği proje dışı güvenli konuma alındı. `database/schema.sql`, `database/migrations/001_initial_schema.sql` ve idempotent `002_constraints_and_indexes.sql` (`CHECK (from_stop < to_stop)`, indeksler, `passengers` temizliği) oluşturuldu.
- **50 Gerçek Örnek Sefer:** `database/seed.sql` 8 güzergâha dengeli (7+7+6+6+6+6+6+6 = 50), tamamı `CURRENT_DATE()` bazlı gelecek tarihli, 0 otobüs çakışmalı, 2+1 ve 2+2 dağılımlı 50 aktif sefer + `admin@otobus.test` ve `yolcu@otobus.test` demo hesapları + 2 demo bilet (`DEMO2026`, `DEMO2027`) üretecek şekilde yeniden yapılandırıldı. Önce izole `otobus_bilet_test` üzerinde temiz kurulum + 2x seed idempotency testi doğrulandı, ardından `otobus_bilet` güncellendi.
- **Kod, Güvenlik ve Arayüz Düzeltmeleri:** Tüm PDO/JSON repository'leri, fiyatlandırma, durak offset varış süresi, çok biletli sipariş iptal durumu (`orders.payment_status`), TCKN pozitif mod, etap bazlı cinsiyet kuralı, 8 karakter parola, CSRF `403`, güvenlik başlıkları, `session_write_close()`, checkout geri sayımı, bilet durak gösterimi, sayfa yenilemede kilit kurtarma, 900 ms koltuk güncelleme, şehir/güzergâh/otobüs/koltuk planı yönetimi ve tarih filtreli JOIN'li rapor ekranı tamamlandı.
- **Test ve Belgelendirme:** PHPUnit 19 test (11 birim + 8 MySQL PDO entegrasyon), PHPStan level 5 (`0 error`), PSR-12 (`0` düzeltilebilir dosya), güncel 11 tabloluk ER diyagramı (`er-diyagrami.mmd` + `er_diyagrami.png/jpeg`) ve tüm `docs/*.md` belgeleri güncellendi.

## 4. 25–30 Aralık 2026 — Canlı Bilet Doğrulaması, Yük Testi, Sunum ve GitHub Hazırlığı
- **Canlı Satın Alınan Biletin Salt-Okunur Doğrulaması:** Kullanıcının canlı arayüzde satın aldığı gerçek bilet üzerinde PNR sorgulama, TCKN maskeleme, biniş/iniş durakları, misafir satın alma (`orders.user_id = NULL`) ile Biletlerim ayrımı, yönetici satış/doluluk raporuna yansıması ve veritabanı bütünlüğü tek tek doğrulanıp `docs/son-satin-alma-dogrulama.md` olarak belgelendi.
- **50 Eşzamanlı Kullanıcı Yük Testi (`NFR-01`, `NFR-02`, `NFR-09`):** Canlı Apache + PHP + MySQL üzerinde proje dosyalarına ve veritabanına dokunulmadan salt-okunur GET istekleriyle 50 eşzamanlı kullanıcı testi (tek dalga 4×50 = 200 istek + sürekli yük 3×250 = 750 istek = toplam 950 istek) çalıştırıldı. `950 / 950` başarı, ortalama `55–102 ms`, en yavaş `378,9 ms` ile 2 sn ve 1 sn sınırları doğrulandı.
- **Sunum Hazırlığı ve Karşılaşılan Teknik Sorunlar (13 Slayt, Canva):**
  - WampServer hizmetleri kapalıyken gerçek uygulama görünümünü yakalamak için geçici `scratch` PHP yönlendiricisi + headless Chrome kullanıldı; ilk denemede `SCRIPT_NAME` yolu nedeniyle `app.css` yüklenmemesi yönlendiricide düzeltildi, headless Chrome'un erken kapanması `-Wait` parametresiyle giderildi.
  - Grafik üretiminde `chart_routes_trips.png` açıklama kutusunun (legend) çubuk etiketine yaklaşması üst sağ konuma alınarak çözüldü.
  - Canva görsel yüklemesinde Python `urllib` istemcisinin `HTTP 403` engeline takılması üzerine ham ikili yükleme `curl.exe --data-binary` ile tamamlandı.
  - İlk 12 slaytlık sürümde ham sütun/metot isimleri konuşma diline sadeleştirildi, Slayt 6/9/10/11'deki alt başlık tekrarları temizlendi, Slayt 12 "19 test senaryosu, 106 kontrol noktası" olarak güncellendi ve 13. slayt (4 örnek assertion senaryosu + 50 eşzamanlı kullanıcı yük testi kutusu) eklendi.
- **GitHub Teslim Hazırlığı:** `.gitignore` dosyasına geçici ve önbellek dizinleri (`/var/`, `/.phpunit.cache/`, `/.php-cs-fixer.cache`, `/.codex-build/`) eklenerek yalnızca temiz kaynak, SQL ve dokümantasyon dosyalarının paylaşılması sağlandı.

## 5. Ekip Katkıları
Kaynak SRS belgesinde proje tek kişilik çalışma olarak **Osman Nuri Gönültaş (2407231079)** adına kayıtlıdır. Denetim, hata ayıklama, test, yük testi, sunum ve dokümantasyon adımlarında yapay zekâ desteği kullanılmış ve kararlar `docs/ai-gunlugu.md` dosyasında kayıt altına alınmıştır.
