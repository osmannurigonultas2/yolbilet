<div class="page-heading">
  <div class="eyebrow">Koltuk seçimi</div>
  <h1 class="h2 fw-bold"><span data-from-city><?= e($from_city ?? $trip['route_name']) ?></span> <span class="text-secondary">→</span> <span data-to-city><?= e($to_city ?? '') ?></span></h1>
  <p class="text-secondary"><?= e(date('d.m.Y H:i', strtotime($trip['departure_at']))) ?> · <?= e($trip['layout']) ?> otobüs düzeni · <?= e($trip['bus_plate'] ?? '') ?></p>
</div>
<div class="row g-4" data-seat-page data-base-path="<?= e(app_base_path()) ?>" data-trip-id="<?= e($trip['id']) ?>" data-seat-count="<?= e($trip['seat_count']) ?>" data-from-stop="<?= e($from_stop ?? 0) ?>" data-to-stop="<?= e($to_stop ?? 1) ?>">
  <div class="col-lg-7">
    <section class="card-surface">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0">Koltuk planı</h2>
        <span class="bus-front"><b class="direction-arrow" aria-hidden="true">↑</b> OTOBÜSÜN ÖNÜ · ÖN KAPI</span>
      </div>
      <label class="form-label" for="segmentSelect">Yolculuk etabı</label>
      <select class="form-select mb-3" id="segmentSelect">
        <?php for ($i = 0; $i < count($stops) - 1; $i++): for ($j = $i + 1; $j < count($stops); $j++): ?>
          <option value="<?= e($i) ?>:<?= e($j) ?>" <?= ((int)($from_stop ?? 0) === $i && (int)($to_stop ?? 1) === $j) ? 'selected' : '' ?>><?= e($stops[$i]['city']) ?> → <?= e($stops[$j]['city']) ?></option>
        <?php endfor; endfor ?>
      </select>
      <div class="seat-legend">
        <span><i class="seat-dot free"></i>Boş</span>
        <span><i class="seat-dot occupied-male"></i>Dolu · Erkek</span>
        <span><i class="seat-dot occupied-female"></i>Dolu · Kadın</span>
        <span><i class="seat-dot occupied"></i>Dolu · Diğer</span>
        <span><i class="seat-dot locked"></i>Kilitli</span>
        <span><i class="seat-dot selected"></i>Seçili</span>
      </div>
      <div class="bus-cabin">
        <div class="bus-cockpit"><span>ŞOFÖR</span><span class="bus-wheel">◉</span></div>
        <div class="seat-map" data-seat-map data-layout="<?= e($trip['layout']) ?>"></div>
      </div>
      <div class="small text-secondary mt-3 p-2 rounded border bg-light" data-seat-detail>Koltuk ayrıntısı: Bir koltuğun üzerine gelerek veya odaklanarak ara duraklardaki doluluk bilgisini görebilirsiniz.</div>
      <p class="small text-secondary mt-2 mb-0">Koltuk seçiminiz 10 dakika tutulur. Seçimleriniz sunucu tarafından doğrulanır.</p>
    </section>
  </div>
  <div class="col-lg-5">
    <aside class="card-surface summary-card">
      <h2 class="h5 fw-bold">Sefer özeti</h2>
      <div class="summary-line"><span>Kalkış</span><strong><?= e(date('d.m.Y H:i', strtotime($trip['departure_at']))) ?></strong></div>
      <div class="summary-line"><span>Güzergâh</span><strong><?= e($trip['route_name']) ?></strong></div>
      <div class="summary-line"><span>Seçili etap</span><strong data-segment-label><?= e($from_city ?? '') ?> → <?= e($to_city ?? '') ?></strong></div>
      <div class="summary-line"><span>Otobüs</span><strong><?= e($trip['bus_plate'] ?? 'Otobüs') ?> · <?= e($trip['layout']) ?></strong></div>
      <div class="summary-line"><span>Etap ücreti</span><strong data-fare><?= money((int)$fare_kurus) ?></strong></div>
      <div class="countdown mt-3" data-countdown hidden>Koltuklarınız <strong data-timer>10:00</strong> boyunca tutuluyor</div>
      <div class="alert alert-light border mt-3 mb-3" data-seat-message>Koltuk seçmek için boş bir koltuğa dokunun.</div>
      <a class="btn btn-primary w-100 disabled" data-checkout href="#">Yolcu bilgilerine geç</a>
      <div class="small text-secondary mt-3">Etaplar ayrı hesaplanır. Her yolculuk aralığında koltuk durumu yeniden kontrol edilir.</div>
    </aside>
  </div>
</div>
