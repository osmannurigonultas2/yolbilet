<section class="page-heading">
  <div class="eyebrow">Satın alma tamamlandı</div>
  <h1 class="h2 fw-bold">Biletiniz hazır</h1>
  <p class="text-secondary">Ödeme simülasyonu başarılı. PNR kodlarınızı güvenli bir yerde saklayın.</p>
</section>
<div class="row g-3">
  <?php foreach ($tickets as $ticket): ?>
    <div class="col-md-6">
      <article class="ticket-card">
        <div class="eyebrow">PNR</div>
        <div class="pnr-code"><?= e($ticket['pnr']) ?></div>
        <div class="ticket-grid">
          <div><small>Koltuk</small><strong><?= e($ticket['seat_number']) ?></strong></div>
          <div><small>Güzergâh</small><strong><?= e($trip['route_name']) ?></strong></div>
          <div><small>Biniş → İniş</small><strong><?= e($from_city ?? '') ?> → <?= e($to_city ?? '') ?></strong></div>
          <div><small>Ücret</small><strong><?= money((int)($ticket['fare_kurus'] ?? 0)) ?></strong></div>
        </div>
      </article>
    </div>
  <?php endforeach ?>
</div>
<div class="mt-4 d-flex gap-2 flex-wrap">
  <a class="btn btn-primary" href="<?= e(app_url('/tickets/lookup')) ?>">Bileti sorgula ve yazdır</a>
  <?php if (App\Core\Session::user()): ?><a class="btn btn-outline-primary" href="<?= e(app_url('/tickets/mine')) ?>">Biletlerime git</a><?php endif ?>
</div>
