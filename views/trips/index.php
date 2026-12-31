<div class="page-heading"><div class="eyebrow">Sefer arama</div><h1 class="h2 fw-bold">Size uygun seferler</h1><p class="text-secondary">Ara duraklar dâhil seferleri karşılaştırın.</p></div>
<form class="search-strip mb-4" action="<?= e(app_url('/trips')) ?>" method="get">
  <select class="form-select" name="from" aria-label="Nereden" required>
    <option value="">Nereden</option>
    <?php foreach ($cities as $c): ?><option value="<?= e($c['id']) ?>" <?= (int)($_GET['from'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?>
  </select>
  <span class="search-arrow text-secondary" aria-hidden="true">→</span>
  <select class="form-select" name="to" aria-label="Nereye" required>
    <option value="">Nereye</option>
    <?php foreach ($cities as $c): ?><option value="<?= e($c['id']) ?>" <?= (int)($_GET['to'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?>
  </select>
  <div class="date-control">
    <button class="btn btn-outline-secondary date-arrow" type="button" data-date-step="-1" aria-label="Önceki gün">‹</button>
    <input class="form-control" type="date" name="date" min="<?= e(date('Y-m-d')) ?>" value="<?= e($_GET['date'] ?? date('Y-m-d')) ?>" aria-label="Sefer tarihi" required>
    <button class="btn btn-outline-secondary date-arrow" type="button" data-date-step="1" aria-label="Sonraki gün">›</button>
    <button class="btn btn-outline-secondary date-today" type="button" data-date-today>Bugün</button>
  </div>
  <button class="btn btn-primary search-submit">Ara</button>
</form>
<?php if (!empty($search_error)): ?>
  <div class="alert alert-warning" role="alert"><?= e($search_error) ?></div>
<?php elseif ($searched && !$trips): ?>
  <div class="empty-state"><div class="empty-icon">↗</div><h2 class="h5">Bu tarihte sefer bulamadık</h2><p class="text-secondary mb-0">Başka bir tarih veya güzergâh deneyin.</p></div>
<?php elseif ($trips): ?>
  <div class="d-grid gap-3">
    <?php foreach ($trips as $trip): ?>
      <article class="trip-card">
        <div class="trip-time"><strong><?= e(substr($trip['departure_at'], 11, 5)) ?></strong><small><?= e($trip['from_city']) ?></small></div>
        <div class="trip-route"><span></span><small><?= e($trip['route_name']) ?></small><span></span><small><?= e($trip['to_city']) ?></small></div>
        <div class="trip-time"><strong><?= e(substr($trip['arrival_at'], 11, 5)) ?></strong><small><?= e(date('d.m.Y', strtotime($trip['arrival_at']))) ?></small></div>
        <div class="trip-meta"><span class="badge-soft"><?= e($trip['layout']) ?></span><span><?= e($trip['bus_plate'] ?? 'Otobüs') ?></span><small class="trip-availability"><?= e($trip['available_seats']) ?> boş koltuk · <?= e(intdiv((int)$trip['duration_minutes'], 60)) ?> sa <?= e((int)$trip['duration_minutes'] % 60) ?> dk</small></div>
        <div class="trip-price"><strong><?= money((int)$trip['fare_kurus']) ?></strong><a class="btn btn-primary" href="<?= e(app_url('/trips/' . $trip['id'] . '/seats?from_stop=' . $trip['from_order'] . '&to_stop=' . $trip['to_order'])) ?>">Koltuk seç</a></div>
      </article>
    <?php endforeach ?>
  </div>
<?php endif ?>
