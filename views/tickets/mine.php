<div class="page-heading"><div class="eyebrow">Hesabım</div><h1 class="h2 fw-bold">Biletlerim</h1><p class="text-secondary">Hesabınıza bağlı biletleri görüntüleyin.</p></div>
<?php if (!$tickets): ?>
  <div class="empty-state"><h2 class="h5">Henüz hesabınıza bağlı bilet yok</h2><p class="text-secondary">Giriş yapmışken aldığınız biletler burada görünür.</p><a class="btn btn-primary" href="<?= e(app_url('/')) ?>">Sefer ara</a></div>
<?php else: ?>
  <div class="d-grid gap-3">
    <?php foreach ($tickets as $ticket): ?>
      <article class="ticket-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
          <div>
            <div class="eyebrow">PNR · <?= e($ticket['pnr']) ?></div>
            <h2 class="h5 fw-bold mt-2 mb-0"><?= e($ticket['route_name']) ?></h2>
          </div>
          <span class="badge-soft"><?= e($ticket['status'] === 'active' ? 'Aktif' : 'İptal edildi') ?></span>
        </div>
        <div class="ticket-grid">
          <div><small>Biniş → İniş</small><strong><?= e($ticket['from_city'] ?? 'Başlangıç') ?> → <?= e($ticket['to_city'] ?? 'Varış') ?></strong></div>
          <div><small>Kalkış</small><strong><?= e(date('d.m.Y H:i', strtotime($ticket['departure_at']))) ?></strong></div>
          <div><small>Koltuk</small><strong><?= e($ticket['seat_number']) ?></strong></div>
          <div><small>Ücret</small><strong><?= money((int)$ticket['fare_kurus']) ?></strong></div>
          <div><small>Yolcu</small><strong><?= e($ticket['full_name']) ?></strong></div>
          <div><small>T.C. Kimlik</small><strong><?= e($ticket['masked_identity']) ?></strong></div>
        </div>
        <div class="mt-3">
          <?php if ($ticket['status'] === 'active'): ?>
            <form method="post" action="<?= e(app_url('/tickets/mine/cancel')) ?>" data-confirm="Bu bileti iptal etmek istiyor musunuz?">
              <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
              <input type="hidden" name="ticket_id" value="<?= e($ticket['id']) ?>">
              <button class="btn btn-outline-danger">Bileti iptal et</button>
            </form>
          <?php else: ?>
            <span class="small text-secondary">İade tutarı: <?= money((int)($ticket['refund_kurus'] ?? 0)) ?></span>
          <?php endif ?>
        </div>
      </article>
    <?php endforeach ?>
  </div>
<?php endif ?>
