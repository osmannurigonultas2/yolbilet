# Güvenlik Kontrol Listesi ve Uygulanan Önlemler

- [x] **Parola Güvenliği (NFR-04):** Parolalar `password_hash($password, PASSWORD_DEFAULT)` (bcrypt) ile saklanır ve `password_verify()` ile doğrulanır. Kayıt alt sınırı SRS FR-01 uyumlu 8 karakterdir.
- [x] **SQL Injection Koruması (NFR-07):** `src/Core/Database.php` bağlantıyı `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` ve `PDO::ATTR_EMULATE_PREPARES => false` ile kurar; tüm sorgular native prepared statement kullanır.
- [x] **XSS Koruması (NFR-06):** Görünümlerde tüm dinamik çıktılar `e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`) ile kaçışlanır; JavaScript DOM güncellemelerinde `textContent` kullanılır.
- [x] **CSRF Koruması (NFR-05):** Tüm POST rotaları `Router::dispatch()` içinde `hash_equals` tabanlı `Csrf::verify()` ile doğrulanır; geçersiz istekler Apache'de gerçek `HTTP 403 Forbidden` ile reddedilir.
- [x] **Oturum Güvenliği:** Oturum çerezi `HttpOnly=true`, `SameSite=Lax` ve HTTPS'de `Secure=true` ayarlıdır. Girişte `session_regenerate_id(true)`, çıkışta `Session::destroy()` ile oturum verisi ve tarayıcı çerezi temizlenir. Polling uç noktasında (`GET /api/trips/{id}/seats`) `session_write_close()` uygulanır.
- [x] **Yetkilendirme (FR-27):** Tüm `/admin*` rotaları `Router` düzeyinde `admin` rolüyle korunur; `/tickets/mine` ve `/tickets/mine/cancel` yalnızca oturum sahibi kullanıcının kendi siparişlerindeki biletlerde işlem yapar.
- [x] **HTTP Güvenlik Başlıkları:** `public/index.php` `X-Powered-By` başlığını kaldırır ve `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin` başlıklarını ekler.
- [x] **TCKN Gizliliği (NFR-08):** T.C. Kimlik numarası ekran çıktılarında `IdentityMasker` ile `10*******46` biçiminde maskelenir.
- [x] **Simüle Ödeme Güvenliği (FR-20):** Gerçek tahsilat yapılmaz; tam kart numarası ve CVV veritabanına, session'a veya günlüklere kaydedilmez. Sipariş kaydında yalnızca son 4 hane (`card_last4`) tutulur.
- [x] **Sır Yönetimi:** `.env` dosyası `.gitignore` içindedir; kurulum örneği `.env.example` üzerinden verilir.
- [ ] **Kapsam Dışı:** Gerçek ödeme/SMS/e-posta sağlayıcısı, TLS sertifikası ve harici penetrasyon testi yerel akademik teslim kapsamı dışındadır.
