# Gereksinim–Test İzlenebilirliği

Kaynak gereksinimler `docs/srs.md` ve `docs/srs-kaynak.pdf` içinde `FR-01–FR-31` ve `NFR-01–NFR-18` olarak tanımlanır. Aşağıdaki matris her gereksinimin gerçek test kanıtını ve dürüst doğrulama durumunu gösterir.

| Gereksinim | Gerçekleştirilen Test / Kanıt | Durum |
|---|---|---|
| FR-01 | `CoreBusinessRulesTest::testAuthServiceAcceptsEightCharPasswordAndRejectsSeven`, canlı `/register` | Doğrulandı |
| FR-02, FR-03, FR-04 | Canlı HTTP & tarayıcı testleri (`yolcu@otobus.test`, `admin@otobus.test`, `Session::destroy()`) | Doğrulandı |
| FR-05 | `MysqlIntegrationTest::testAdminRepositoryDurationOffsetBusOverlapAndReports` (şehir CRUD) + `/admin` arayüzü | Doğrulandı |
| FR-06 | `PdoAdminRepository::createRoute/updateRoute` (etap ücretleri ve offset süreleri) + `/admin` arayüzü | Doğrulandı |
| FR-07, FR-08 | `MysqlIntegrationTest::testAdminRepositoryDurationOffsetBusOverlapAndReports` (`createBusType`, `createBus`) + `/admin` düzenle/pasife al | Doğrulandı |
| FR-09, FR-10, FR-31 | `MysqlIntegrationTest::testAdminRepositoryDurationOffsetBusOverlapAndReports`, `testAdminRoleCsrfAndSevenDayBatch`, canlı `/admin` | Doğrulandı |
| FR-11 | `MysqlIntegrationTest::testFiftyTripsExistAcrossAllEightRoutesAndAreSearchable`, `testPdoTripSearchExcludesPastTrips`, canlı 8 güzergâh araması | Doğrulandı |
| FR-12, FR-30 | Canlı tarayıcı testi (`/trips/1/seats` 2+1 harita, cinsiyet renkleri, etap değişimi, koltuk dolu etap ayrıntısı) | Doğrulandı |
| FR-13, FR-14, NFR-15 | `testTenMinuteLockExpiresAfterMockClockPasses`, `testSeatLockLifecycleOverlapAndConcurrentConnections` | Doğrulandı |
| FR-15, NFR-03 | `testSegmentOverlapAllowsAdjacentLegAndRejectsOverlappingLeg`, `testAtomicTicketRepositoryRejectsSecondOverlappingSale`, canlı tarayıcı etap testi | Doğrulandı |
| FR-16 | `testAdjacentOppositeGenderIsBlockedOnOverlappingLegButAllowedOnNonOverlappingAndSameOrder`, `testSegmentBasedOppositeGenderRuleOnMysql` | Doğrulandı |
| FR-17, FR-20 | `testPurchaseTransactionPnrLookupPartialAndFullCancelOrderStatus`, canlı E2E checkout & simüle kart doğrulama testi | Doğrulandı |
| FR-18, NFR-08 | `testTcknChecksumIncludingNegativeModuloEdgeCasesAndMasking` (`10000000146`, `19191919190`, `19090909018`), canlı PNR maskeleme | Doğrulandı |
| FR-19 | `testMaximumFiveSeatsPerPurchase` | Doğrulandı |
| FR-21, FR-23 | `testPnrLookupRequiresMatchingIdentityAndGeneratedPnrIsUnique`, canlı E2E & tarayıcı `DEMO2026` sorgusu | Doğrulandı |
| FR-22 | Canlı tarayıcı `/tickets/lookup` (PNR, yolcu, sefer, biniş/iniş durakları, koltuk, `@media print`) | Doğrulandı |
| FR-24, FR-25 | `testRefundStrategyAtAllThreeTimeBands`, `testCancelledTicketNoLongerOccupiesItsSeat`, `testPurchaseTransactionPnrLookupPartialAndFullCancelOrderStatus`, canlı E2E iptal | Doğrulandı |
| FR-26 | `testAdminRepositoryDurationOffsetBusOverlapAndReports`, canlı `/admin` tarih filtreli rapor (`900,00 ₺` ve `2.300,00 ₺`) | Doğrulandı |
| FR-27 | `testAdminRoleCsrfAndSevenDayBatch`, canlı HTTP yolcu/ziyaretçi `/admin` → `403` | Doğrulandı |
| FR-28, FR-29 | Canlı tarayıcı `seats` & `checkout` gerçek `expires_at` geri sayım doğrulaması ve `app.js` süre dolumu yönlendirmesi | Doğrulandı |
| NFR-01, NFR-02 | Tek kullanıcı ölçümleri (86 ms / 52,3 ms) + 25–30 Aralık 2026 canlı 50 eşzamanlı kullanıcı yük testi: 950/950 başarı, ortalama 55–102 ms, en yavaş 378,9 ms (<2 sn) | Doğrulandı |
| NFR-04, NFR-05, NFR-06, NFR-07 | `password_hash`, CSRF `403` canlı testi, `e()` kaçışlama, PDO `ATTR_EMULATE_PREPARES=false`, güvenlik başlıkları | Doğrulandı |
| NFR-09 | `session_write_close()` + 900 ms polling + canlı 5 istek ortalama 52,3 ms ölçümü | Doğrulandı |
| NFR-10 | Türkçe yönlendirici hata mesajları (aynı şehir, hatalı giriş, TCKN, kilit çakışması) + form değerlerinin korunması | Doğrulandı |
| NFR-11 | `375x812` mobil tarayıcı testi (ana sayfa ve `/admin` yatay taşmasız, `/trips` buton çakışması yok) | Doğrulandı |
| NFR-12 | `PdoSeatLockRepository::create()`, `PdoTicketRepository::createOrder()`, `PdoTicketRepository::cancel()` (`FOR UPDATE` + transaction) | Doğrulandı |
| NFR-13, NFR-14 | `APP_STORAGE=mysql|json` ayrımı, 11 bağımsız birim testi + 8 MySQL entegrasyon testi | Doğrulandı |
| NFR-16, NFR-18 | PHP 8.3.28, MySQL 8.4.7, `Europe/Istanbul` ve `+03:00` canlı ortam doğrulaması | Doğrulandı |
| NFR-17 | Chromium tabanlı tarayıcıda doğrulandı; Firefox, Edge ve Safari üzerinde çapraz test yapılmadı | Doğrulanamadı (çoklu tarayıcı) |
