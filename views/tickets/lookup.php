<div class="page-heading"><div class="eyebrow">Bilet işlemleri</div><h1 class="h2 fw-bold">Biletinizi sorgulayın</h1><p class="text-secondary">Bilet ayrıntısı için PNR kodu ve T.C. Kimlik numaranızı girin.</p></div>
<?php if (!empty($error)): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif ?>
<div class="row g-4">
  <div class="col-lg-5">
    <section class="card-surface">
      <form method="post" action="<?= e(app_url('/tickets/lookup')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
        <label class="form-label">PNR kodu</label>
        <input class="form-control mb-3 text-uppercase" name="pnr" value="<?= e($old['pnr'] ?? '') ?>" minlength="8" maxlength="8" required>
        <label class="form-label">T.C. Kimlik numarası</label>
        <input class="form-control mb-4" name="identity_number" inputmode="numeric" pattern="[0-9]{11}" maxlength="11" required>
        <button class="btn btn-primary w-100">Bileti sorgula</button>
      </form>
    </section>
  </div>
  <?php if ($ticket): ?>
    <div class="col-lg-7">
      <section class="ticket-card">
        <div class="d-flex justify-content-between align-items-start gap-2">
          <div>
            <div class="eyebrow">Elektronik bilet</div>
            <h2 class="h4 fw-bold mt-1"><?= e($ticket['route_name'] ?? 'Otobüs seferi') ?></h2>
          </div>
          <span class="badge-soft"><?= e($ticket['status'] === 'active' ? 'Aktif' : 'İptal edildi') ?></span>
        </div>
        <div class="ticket-grid">
          <div><small>PNR</small><strong><?= e($ticket['pnr']) ?></strong></div>
          <div><small>Yolcu</small><strong><?= e($ticket['full_name']) ?></strong></div>
          <div><small>T.C. Kimlik</small><strong><?= e($ticket['masked_identity']) ?></strong></div>
          <div><small>Koltuk</small><strong><?= e($ticket['seat_number']) ?></strong></div>
          <div><small>Biniş durağı</small><strong><?= e($ticket['from_city'] ?? ('Durak ' . ((int)$ticket['from_stop'] + 1))) ?></strong></div>
          <div><small>İniş durağı</small><strong><?= e($ticket['to_city'] ?? ('Durak ' . ((int)$ticket['to_stop'] + 1))) ?></strong></div>
          <div><small>Kalkış</small><strong><?= e($ticket['departure_at'] ?? '') ?></strong></div>
          <div><small>Ücret</small><strong><?= money((int)$ticket['fare_kurus']) ?></strong></div>
          <?php if (($ticket['status'] ?? '') === 'cancelled'): ?>
            <div><small>İade tutarı</small><strong><?= money((int)($ticket['refund_kurus'] ?? 0)) ?></strong></div>
          <?php endif ?>
        </div>
        <?php if ($ticket['status'] === 'active'): ?>
          <form class="mt-4" method="post" action="<?= e(app_url('/tickets/cancel')) ?>" data-confirm="Biletinizi iptal etmek istediğinize emin misiniz?">
            <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
            <input type="hidden" name="pnr" value="<?= e($ticket['pnr']) ?>">
            <label class="form-label small">İptal için T.C. Kimlik numaranızı tekrar girin</label>
            <input class="form-control mb-2" name="identity_number" inputmode="numeric" pattern="[0-9]{11}" maxlength="11" required>
            <button class="btn btn-outline-danger">Bileti iptal et</button>
            <button class="btn btn-outline-secondary ms-2" type="button" onclick="window.print()">Yazdır</button>
          </form>
        <?php else: ?>
          <div class="mt-4"><button class="btn btn-outline-secondary" type="button" onclick="window.print()">Yazdır</button></div>
        <?php endif ?>
      </section>
    </div>
  <?php endif ?>
</div>
