# YolBilet Yazılım Gereksinimleri (SRS)

Bu dosya kaynak SRS'nin teslim klasöründeki metinsel özeti ve referansıdır. Gereksinimlerin tam özgün metni `srs-kaynak.pdf` içindedir; numaralar kaynak belgeyle aynıdır. Kaynak belge: 13.10.2026, hazırlayan Osman Nuri Gönültaş (2407231079).

## Amaç ve kapsam

YolBilet şehirler arası otobüs seferi arama, 2+1/2+2 otobüste etap bazlı koltuk seçimi, simüle ödeme, PNR bilet işlemleri ve firma çalışanı rolündeki yöneticinin filo/sefer/rapor işlerini tek web uygulamasında toplar. Gerçek ödeme, SMS ve e-posta entegrasyonu kapsam dışıdır.

## Fonksiyonel gereksinimler

| No | Gereksinim özeti |
|---|---|
| FR-01 | Ziyaretçi ad-soyad, e-posta ve en az 8 karakterli parolayla yolcu hesabı açar. |
| FR-02 | Yolcu e-posta ve parolayla oturum açar. |
| FR-03 | Yönetici e-posta ve parolayla oturum açar. |
| FR-04 | Oturum güvenli biçimde kapatılır. |
| FR-05 | Yönetici şehir ve durakları ekler, günceller, siler. |
| FR-06 | Yönetici sıralı durakları ve duraklar arası ücretleri tanımlayan güzergâh oluşturur. |
| FR-07 | Yönetici 2+1 veya 2+2 koltuk düzeni tanımlar. |
| FR-08 | Yönetici otobüs ekler, bilgilerini günceller ve pasife alır. |
| FR-09 | Yönetici güzergâh, otobüs ve kalkış bilgileriyle sefer oluşturur. |
| FR-10 | Yönetici seferin kalkış zamanını ve aktiflik durumunu günceller. |
| FR-11 | Kullanıcı kalkış, varış ve tarih ile ara durakları kapsayan sefer arar. |
| FR-12 | Koltuk haritası boş/dolu/kilitli/seçili durumlarını ayırt eder. |
| FR-13 | Seçilen koltuk etap için 600 saniye kilitlenir. |
| FR-14 | Süresi dolan, satın alınmamış koltuk kilidi otomatik kalkar. |
| FR-15 | Koltuk doluluğu tüm sefer yerine seçilen durak aralığına göre hesaplanır. |
| FR-16 | Aynı sipariş dışındaki farklı cinsiyetli yolcuların yan yana koltuk seçimi engellenir. |
| FR-17 | Her yolcu için ad, soyad, cinsiyet ve 11 haneli T.C. kimlik numarası alınır. |
| FR-18 | T.C. kimlik numarasının biçimi ve doğrulama algoritması denetlenir. |
| FR-19 | Bir siparişte en fazla 5 koltuk alınabilir. |
| FR-20 | Kart alanları doğrulanarak simüle ödeme yapılır. |
| FR-21 | Her bilet için benzersiz PNR üretilir. |
| FR-22 | PNR, yolcu, sefer, duraklar ve koltuk içeren yazdırılabilir bilet sunulur. |
| FR-23 | PNR ve yolcunun T.C. kimlik numarasıyla bilet sorgulanır. |
| FR-24 | İade, kalkışa kalan süreye göre 24 saatten fazla %100, 6–24 saat %50, 6 saatten az %0 hesaplanır. |
| FR-25 | Onaylanan iptal bileti iptal eder ve ilgili etap koltuğunu satışa açar. |
| FR-26 | Yönetici tarih/sefer bazında satış, doluluk ve gelir raporu görür. |
| FR-27 | Yönetici işlemleri yolcu ve ziyaretçiye kapalıdır. |
| FR-28 | Aktif koltuk kilidinin 600 saniyelik geri sayımı gösterilir. |
| FR-29 | Süre dolunca koltuk ekranına dönülür ve uyarı gösterilir. |
| FR-30 | Koltuk ayrıntısı, ara duraklarda dolu/müsait olduğu etapları açıklar. |
| FR-31 | Yönetici seçilen başlangıç gününden itibaren 7 gün için toplu sefer üretir. |

## Fonksiyonel olmayan gereksinimler

| No | Gereksinim özeti |
|---|---|
| NFR-01 | 50 eşzamanlı kullanıcı altında arama sunucu yanıtı en çok 2 sn. |
| NFR-02 | Koltuk haritası sunucu yanıtı en çok 2 sn. |
| NFR-03 | Çakışan etaplarda aynı koltuk mükerrer satılamaz. |
| NFR-04 | Parolalar açık metin tutulmaz, hash olarak saklanır. |
| NFR-05 | Veri değiştiren POST isteklerinde CSRF doğrulaması yapılır. |
| NFR-06 | Kullanıcı metinleri HTML çıktısında escape edilir. |
| NFR-07 | Veritabanı sorguları prepared statement kullanır. |
| NFR-08 | T.C. kimlik numarası ekranda ilk/son ikili haneler dışında maskelenir. |
| NFR-09 | Koltuk durumları tam sayfa yenilemeden 1 sn içinde güncellenir. |
| NFR-10 | Hata mesajı Türkçe ve düzeltme yönlendirmeli olur. |
| NFR-11 | 360–1920 px arayüz yatay taşma ve işlev kaybı olmadan çalışır. |
| NFR-12 | Çok adımlı satış/iptal işlemleri transaction ile atomiktir. |
| NFR-13 | JSON/MySQL değişimi veri erişim katmanında yapılabilir. |
| NFR-14 | Çekirdek iş kuralları veritabanından bağımsız birim test edilir. |
| NFR-15 | Kilit/iade zaman kuralları sahte saatle test edilebilir. |
| NFR-16 | PHP 8.2+ ve MySQL 8.0+ ortamında çalışır. |
| NFR-17 | Chrome, Firefox, Edge, Safari'nin son iki kararlı sürümünde işlevler çalışır. |
| NFR-18 | Uygulama ve veritabanı Europe/Istanbul saat dilimini kullanır. |

## İzleme

Gereksinim-test eşlemesi ve ölçüm/test sınırları `izlenebilirlik.md` ile `test-raporu.md` dosyalarındadır. Kaynak PDF teslimde birlikte tutulur.