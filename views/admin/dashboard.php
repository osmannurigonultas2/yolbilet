<div class="page-heading">
  <div class="eyebrow">Yönetici alanı</div>
  <h1 class="h2 fw-bold">Yönetim paneli ve raporlar</h1>
  <p class="text-secondary">Güzergâh, durak, otobüs, sefer ve tarih bazlı satış/doluluk raporlarını yönetin.</p>
</div>

<section class="card-surface mb-4">
  <form class="row g-3 align-items-end" method="get" action="<?= e(app_url('/admin')) ?>">
    <div class="col-sm-4">
      <label class="form-label">Rapor başlangıç tarihi</label>
      <input type="date" class="form-control" name="start_date" value="<?= e($report['start_date'] ?? '') ?>">
    </div>
    <div class="col-sm-4">
      <label class="form-label">Rapor bitiş tarihi</label>
      <input type="date" class="form-control" name="end_date" value="<?= e($report['end_date'] ?? '') ?>">
    </div>
    <div class="col-sm-4 d-flex gap-2">
      <button class="btn btn-primary flex-grow-1">Raporu filtrele</button>
      <?php if (!empty($report['start_date']) || !empty($report['end_date'])): ?>
        <a class="btn btn-outline-secondary" href="<?= e(app_url('/admin')) ?>">Temizle</a>
      <?php endif ?>
    </div>
  </form>
</section>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl-2"><div class="metric-card"><small>Toplam kullanıcı</small><strong><?= e($report['user_count'] ?? 0) ?></strong></div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="metric-card"><small>Gelecek aktif sefer</small><strong><?= e($report['future_trip_count'] ?? $report['trip_count'] ?? 0) ?></strong></div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="metric-card"><small>Toplam bilet</small><strong><?= e($report['total_ticket_count'] ?? 0) ?></strong></div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="metric-card"><small>Aktif / İptal bilet</small><strong><?= e($report['active_ticket_count'] ?? 0) ?> / <?= e($report['cancelled_ticket_count'] ?? 0) ?></strong></div></div>
  <div class="col-6 col-md-6 col-xl-2"><div class="metric-card"><small>Aktif satış geliri</small><strong><?= money((int)($report['revenue_kurus'] ?? 0)) ?></strong></div></div>
  <div class="col-6 col-md-6 col-xl-2"><div class="metric-card"><small>Toplam iade</small><strong><?= money((int)($report['refunded_kurus'] ?? 0)) ?></strong></div></div>
</div>

<?php if (!empty($report['route_sales'])): ?>
<section class="card-surface mb-4">
  <h2 class="h5 fw-bold mb-3">Güzergâha göre satış ve gelir raporu</h2>
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead><tr><th>Güzergâh</th><th>Sefer</th><th>Aktif bilet</th><th>İptal bilet</th><th>Aktif satış geliri</th></tr></thead>
      <tbody>
        <?php foreach ($report['route_sales'] as $rs): ?>
          <tr>
            <td><?= e($rs['route_name']) ?></td>
            <td><?= e($rs['trip_count']) ?></td>
            <td><?= e($rs['active_ticket_count']) ?></td>
            <td><?= e($rs['cancelled_ticket_count']) ?></td>
            <td><strong><?= money((int)$rs['revenue_kurus']) ?></strong></td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif ?>

<div class="row g-4">
  <div class="col-12">
    <section class="card-surface">
      <h2 class="h5 fw-bold">Tek sefer ekle</h2>
      <p class="small text-secondary mb-3">Varış saati seçilen güzergâhın durak sürelerinden, ücret ise güzergâhın etap toplamından otomatik hesaplanır.</p>
      <form class="row g-3" method="post" action="<?= e(app_url('/admin/trips/save')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
        <input type="hidden" name="trip_id" value="0">
        <div class="col-md-4">
          <label class="form-label">Güzergâh</label>
          <select class="form-select" name="route_id" required>
            <?php foreach ($routes as $route): ?>
              <option value="<?= e($route['id']) ?>"><?= e($route['name']) ?> (<?= money((int)($route['total_fare_kurus'] ?? 0)) ?>)</option>
            <?php endforeach ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Otobüs</label>
          <select class="form-select" name="bus_id" required>
            <?php foreach ($buses as $bus): ?>
              <option value="<?= e($bus['id']) ?>"><?= e($bus['plate']) ?> · <?= e($bus['layout']) ?> (<?= e($bus['seat_count']) ?>)</option>
            <?php endforeach ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Kalkış zamanı</label>
          <input type="datetime-local" class="form-control" name="departure_at" required>
        </div>
        <div class="col-md-2 d-flex align-items-end">
          <button class="btn btn-primary w-100">Sefer ekle</button>
        </div>
      </form>
    </section>
  </div>

  <div class="col-12">
    <section class="card-surface">
      <h2 class="h5 fw-bold">7 günlük toplu sefer üret</h2>
      <form class="row g-3" method="post" action="<?= e(app_url('/admin/trips/weekly')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
        <div class="col-md-4">
          <label class="form-label">Güzergâh</label>
          <select class="form-select" name="route_id" required>
            <?php foreach ($routes as $route): ?>
              <option value="<?= e($route['id']) ?>"><?= e($route['name']) ?> (<?= money((int)($route['total_fare_kurus'] ?? 0)) ?>)</option>
            <?php endforeach ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Otobüs</label>
          <select class="form-select" name="bus_id" required>
            <?php foreach ($buses as $bus): ?>
              <option value="<?= e($bus['id']) ?>"><?= e($bus['plate']) ?> · <?= e($bus['layout']) ?></option>
            <?php endforeach ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">İlk kalkış</label>
          <input type="datetime-local" class="form-control" name="first_departure" required>
        </div>
        <div class="col-md-2 d-flex align-items-end">
          <button class="btn btn-primary w-100">7 gün üret</button>
        </div>
      </form>
    </section>
  </div>

  <div class="col-12">
    <section class="card-surface">
      <h2 class="h5 fw-bold">Sefer bazlı doluluk, gelir ve yönetim (<?= count($trips) ?> gelecek aktif sefer)</h2>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead><tr><th>Güzergâh</th><th>Kalkış / Varış</th><th>Otobüs</th><th>Tam Ücret</th><th>Doluluk</th><th>Gelir</th><th>İşlem</th></tr></thead>
          <tbody>
            <?php foreach ($trips as $trip): ?>
              <tr>
                <td><?= e($trip['route_name']) ?></td>
                <td>
                  <div><?= e(date('d.m.Y H:i', strtotime($trip['departure_at']))) ?></div>
                  <small class="text-secondary">Varış: <?= e(date('d.m.Y H:i', strtotime($trip['arrival_at']))) ?></small>
                </td>
                <td><?= e($trip['plate'] ?? $trip['bus_plate'] ?? '') ?> <span class="badge-soft"><?= e($trip['layout'] ?? '') ?></span></td>
                <td><?= money((int)$trip['fare_kurus']) ?></td>
                <td><?= e($trip['ticket_count'] ?? 0) ?>/<?= e($trip['seat_count'] ?? '?') ?> · <?= e($trip['occupancy_percent'] ?? 0) ?>%</td>
                <td><?= money((int)($trip['revenue_kurus'] ?? 0)) ?></td>
                <td>
                  <details class="mb-1">
                    <summary class="small">Düzenle</summary>
                    <form class="admin-edit-trip mt-2" method="post" action="<?= e(app_url('/admin/trips/save')) ?>">
                      <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
                      <input type="hidden" name="trip_id" value="<?= e($trip['id']) ?>">
                      <label class="form-label small">Güzergâh</label>
                      <select class="form-select form-select-sm mb-2" name="route_id">
                        <?php foreach ($routes as $route): ?><option value="<?= e($route['id']) ?>" <?= (int)$trip['route_id'] === (int)$route['id'] ? 'selected' : '' ?>><?= e($route['name']) ?></option><?php endforeach ?>
                      </select>
                      <label class="form-label small">Otobüs</label>
                      <select class="form-select form-select-sm mb-2" name="bus_id">
                        <?php foreach ($buses as $bus): ?><option value="<?= e($bus['id']) ?>" <?= (int)($trip['bus_id'] ?? 0) === (int)$bus['id'] ? 'selected' : '' ?>><?= e($bus['plate']) ?> · <?= e($bus['layout']) ?></option><?php endforeach ?>
                      </select>
                      <label class="form-label small">Kalkış</label>
                      <input type="datetime-local" class="form-control form-control-sm mb-2" name="departure_at" value="<?= e(date('Y-m-d\TH:i', strtotime($trip['departure_at']))) ?>" required>
                      <button class="btn btn-sm btn-primary">Kaydet</button>
                    </form>
                  </details>
                  <form method="post" action="<?= e(app_url('/admin/trips/cancel')) ?>" data-confirm="Bu seferi satıştan kaldırmak istiyor musunuz?">
                    <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
                    <input type="hidden" name="trip_id" value="<?= e($trip['id']) ?>">
                    <button class="btn btn-sm btn-outline-danger">Kaldır</button>
                  </form>
                </td>
              </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <div class="col-lg-6">
    <section class="card-surface h-100">
      <h2 class="h5 fw-bold">Güzergâh ekle (etap ücretli)</h2>
      <form method="post" action="<?= e(app_url('/admin/routes')) ?>" data-route-builder>
        <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
        <label class="form-label">Güzergâh adı</label>
        <input class="form-control mb-3" name="name" placeholder="Örn. İstanbul – Bolu – Ankara" required>
        <label class="form-label">Duraklar (sırasıyla, en az 2)</label>
        <div class="input-group mb-2">
          <select class="form-select" id="routeCitySelect">
            <option value="">Durak olarak şehir seçin</option>
            <?php foreach ($cities as $city): ?><option value="<?= e($city['id']) ?>"><?= e($city['name']) ?></option><?php endforeach ?>
          </select>
          <button class="btn btn-outline-primary" type="button" data-add-stop>Durak ekle</button>
        </div>
        <ol class="route-stops-list mb-3" data-route-stop-list>
          <li class="text-secondary small">Duraklar eklenme sırasıyla listelenir.</li>
        </ol>
        <button class="btn btn-primary">Güzergâhı kaydet</button>
      </form>

      <hr class="my-4">
      <h3 class="h6 fw-bold mb-2">Mevcut güzergâhları düzenle</h3>
      <div class="d-grid gap-2">
        <?php foreach ($routes as $route): ?>
          <details class="border rounded p-2">
            <summary class="small fw-semibold"><?= e($route['name']) ?> · <?= money((int)($route['total_fare_kurus'] ?? 0)) ?> · <?= e((int)($route['duration_minutes'] ?? 0)) ?> dk</summary>
            <form class="mt-2" method="post" action="<?= e(app_url('/admin/routes/update')) ?>">
              <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
              <input type="hidden" name="route_id" value="<?= e($route['id']) ?>">
              <label class="form-label small">Güzergâh adı</label>
              <input class="form-control form-control-sm mb-2" name="name" value="<?= e($route['name']) ?>" required>
              <?php foreach ($route['stops'] ?? [] as $idx => $st): ?>
                <?php $isLast = ($idx === count($route['stops']) - 1); ?>
                <div class="row g-1 align-items-center mb-1">
                  <input type="hidden" name="city_id[]" value="<?= e($st['city_id']) ?>">
                  <div class="col-4 small fw-semibold"><?= ($idx + 1) ?>. <?= e($st['city']) ?></div>
                  <div class="col-4">
                    <input type="number" min="0" class="form-control form-control-sm" name="offset_minutes[]" value="<?= e($st['offset_minutes'] ?? 0) ?>" <?= $idx === 0 ? 'readonly' : '' ?> title="Kalkıştan itibaren dakika">
                  </div>
                  <div class="col-4">
                    <?php if (!$isLast): ?>
                      <input type="number" min="1" step="0.01" class="form-control form-control-sm" name="segment_fare[]" value="<?= e(number_format(((int)($st['fare_kurus'] ?? 0)) / 100, 2, '.', '')) ?>" title="Sonraki durağa etap ücreti (₺)">
                    <?php else: ?>
                      <input type="hidden" name="segment_fare[]" value="0"><span class="small text-secondary">Varış</span>
                    <?php endif ?>
                  </div>
                </div>
              <?php endforeach ?>
              <button class="btn btn-sm btn-primary mt-2">Güzergâhı güncelle</button>
            </form>
          </details>
        <?php endforeach ?>
      </div>
    </section>
  </div>

  <div class="col-lg-6">
    <section class="card-surface mb-4">
      <h2 class="h5 fw-bold">Koltuk planı (otobüs tipi) tanımla</h2>
      <form class="row g-2" method="post" action="<?= e(app_url('/admin/bus-types')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
        <div class="col-sm-5"><input class="form-control" name="name" placeholder="Örn. Suit 2+1" required></div>
        <div class="col-sm-3"><select class="form-select" name="layout"><option value="2+1">2+1</option><option value="2+2">2+2</option></select></div>
        <div class="col-sm-2"><input type="number" min="12" max="60" class="form-control" name="seat_count" value="30" required></div>
        <div class="col-sm-2"><button class="btn btn-primary w-100">Ekle</button></div>
      </form>
    </section>

    <section class="card-surface mb-4">
      <h2 class="h5 fw-bold">Otobüs yönetimi</h2>
      <form class="row g-2 mb-3" method="post" action="<?= e(app_url('/admin/buses')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
        <div class="col-sm-5"><input class="form-control" name="plate" placeholder="Plaka (34 XYZ 999)" required></div>
        <div class="col-sm-5">
          <select class="form-select" name="bus_type_id">
            <?php foreach ($bus_types as $bt): ?>
              <option value="<?= e($bt['id']) ?>"><?= e($bt['name']) ?> (<?= e($bt['layout']) ?> · <?= e($bt['seat_count']) ?>)</option>
            <?php endforeach ?>
          </select>
        </div>
        <div class="col-sm-2"><button class="btn btn-primary w-100">Ekle</button></div>
      </form>
      <div class="d-grid gap-2">
        <?php foreach ($all_buses as $bus): ?>
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 border rounded p-2">
            <div>
              <strong><?= e($bus['plate']) ?></strong>
              <span class="badge-soft ms-1"><?= e($bus['layout']) ?> · <?= e($bus['seat_count']) ?></span>
              <span class="small ms-1 <?= (int)$bus['is_active'] === 1 ? 'text-success' : 'text-danger' ?>"><?= (int)$bus['is_active'] === 1 ? 'Aktif' : 'Pasif' ?></span>
            </div>
            <div class="d-flex gap-1 align-items-center">
              <details>
                <summary class="small">Düzenle</summary>
                <form class="mt-2 d-flex flex-wrap gap-1" method="post" action="<?= e(app_url('/admin/buses/update')) ?>">
                  <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
                  <input type="hidden" name="bus_id" value="<?= e($bus['id']) ?>">
                  <input type="hidden" name="is_active" value="<?= e($bus['is_active']) ?>">
                  <input class="form-control form-control-sm" style="width:120px" name="plate" value="<?= e($bus['plate']) ?>" required>
                  <select class="form-select form-select-sm" style="width:150px" name="bus_type_id">
                    <?php foreach ($bus_types as $bt): ?><option value="<?= e($bt['id']) ?>" <?= (int)$bus['bus_type_id'] === (int)$bt['id'] ? 'selected' : '' ?>><?= e($bt['name']) ?></option><?php endforeach ?>
                  </select>
                  <button class="btn btn-sm btn-primary">Kaydet</button>
                </form>
              </details>
              <form method="post" action="<?= e(app_url('/admin/buses/toggle')) ?>">
                <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
                <input type="hidden" name="bus_id" value="<?= e($bus['id']) ?>">
                <input type="hidden" name="is_active" value="<?= (int)$bus['is_active'] === 1 ? '0' : '1' ?>">
                <button class="btn btn-sm <?= (int)$bus['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>"><?= (int)$bus['is_active'] === 1 ? 'Pasife al' : 'Aktifleştir' ?></button>
              </form>
            </div>
          </div>
        <?php endforeach ?>
      </div>
    </section>

    <section class="card-surface">
      <h2 class="h5 fw-bold">Şehir / durak yönetimi (<?= count($cities) ?> şehir)</h2>
      <form class="input-group mb-3" method="post" action="<?= e(app_url('/admin/cities')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
        <input class="form-control" name="name" placeholder="Yeni şehir adı" required>
        <button class="btn btn-primary">Şehir ekle</button>
      </form>
      <details>
        <summary class="small fw-semibold">Mevcut şehirleri düzenle / sil</summary>
        <div class="d-grid gap-1 mt-2" style="max-height:240px;overflow:auto">
          <?php foreach ($cities as $city): ?>
            <div class="d-flex gap-1 align-items-center">
              <form class="d-flex gap-1 flex-grow-1" method="post" action="<?= e(app_url('/admin/cities/update')) ?>">
                <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
                <input type="hidden" name="city_id" value="<?= e($city['id']) ?>">
                <input class="form-control form-control-sm" name="name" value="<?= e($city['name']) ?>" required>
                <button class="btn btn-sm btn-outline-primary">Kaydet</button>
              </form>
              <form method="post" action="<?= e(app_url('/admin/cities/delete')) ?>" data-confirm="Bu şehri silmek istiyor musunuz?">
                <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
                <input type="hidden" name="city_id" value="<?= e($city['id']) ?>">
                <button class="btn btn-sm btn-outline-danger">Sil</button>
              </form>
            </div>
          <?php endforeach ?>
        </div>
      </details>
    </section>
  </div>
</div>
