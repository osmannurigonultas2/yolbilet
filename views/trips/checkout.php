<div class="page-heading">
  <div class="eyebrow">Yolcu bilgileri</div>
  <h1 class="h2 fw-bold">Biletinizi tamamlayın</h1>
  <p class="text-secondary">Seçilen koltuklar: <?= e(implode(', ', $seats)) ?> · <?= e($from_city ?? '') ?> → <?= e($to_city ?? '') ?> (<?= e($trip['route_name']) ?>)</p>
</div>
<?php if (!empty($error)): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif ?>
<div class="countdown mb-4" data-checkout-timer data-expires-at="<?= e($expires_at ?? '') ?>" data-server-time="<?= e($server_time ?? '') ?>" data-return-url="<?= e(app_url('/trips/' . $trip['id'] . '/seats?from_stop=' . $from_stop . '&to_stop=' . $to_stop)) ?>">
  Koltuk kilidinizin kalan süresi: <strong data-timer>10:00</strong>
</div>
<form method="post" action="<?= e(app_url('/trips/' . $trip['id'] . '/checkout')) ?>" class="row g-4">
  <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
  <input type="hidden" name="_return_seat_url" value="<?= e(app_url('/trips/' . $trip['id'] . '/seats?from_stop=' . $from_stop . '&to_stop=' . $to_stop)) ?>">
  <input type="hidden" name="from_stop" value="<?= e($from_stop) ?>">
  <input type="hidden" name="to_stop" value="<?= e($to_stop) ?>">
  <div class="col-lg-8">
    <div class="d-grid gap-3">
      <?php foreach ($seats as $i => $seat): ?>
        <?php $oldGender = $old['gender'][$i] ?? 'female'; ?>
        <section class="card-surface">
          <h2 class="h6 fw-bold">Yolcu <?= $i + 1 ?> · Koltuk <?= e($seat) ?></h2>
          <input type="hidden" name="seat_number[]" value="<?= e($seat) ?>">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Ad soyad</label>
              <input class="form-control" name="full_name[]" value="<?= e($old['full_name'][$i] ?? '') ?>" required minlength="3" maxlength="120">
            </div>
            <div class="col-md-6">
              <label class="form-label">T.C. Kimlik numarası</label>
              <input class="form-control" name="identity_number[]" value="<?= e($old['identity_number'][$i] ?? '') ?>" inputmode="numeric" pattern="[0-9]{11}" maxlength="11" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Cinsiyet</label>
              <select class="form-select" name="gender[]">
                <option value="female" <?= $oldGender === 'female' ? 'selected' : '' ?>>Kadın</option>
                <option value="male" <?= $oldGender === 'male' ? 'selected' : '' ?>>Erkek</option>
                <option value="other" <?= $oldGender === 'other' ? 'selected' : '' ?>>Belirtmek istemiyorum</option>
              </select>
            </div>
          </div>
        </section>
      <?php endforeach ?>
    </div>
  </div>
  <div class="col-lg-4">
    <aside class="card-surface">
      <h2 class="h5 fw-bold">Simüle ödeme</h2>
      <p class="small text-secondary">Gerçek tahsilat yapılmaz. Tam kart numarası ve CVV kaydedilmez; yalnızca test amaçlı son 4 hane tutulur.</p>
      <label class="form-label">Kart üzerindeki ad soyad</label>
      <input class="form-control mb-3" name="card_holder" value="<?= e($old['card_holder'] ?? '') ?>" minlength="3" maxlength="120" required>
      <label class="form-label">Kart numarası (16 hane)</label>
      <input class="form-control mb-3" name="card_number" inputmode="numeric" maxlength="19" placeholder="4242 4242 4242 4242" required>
      <div class="row g-2 mb-3">
        <div class="col-6">
          <label class="form-label">Son kullanma (AA/YY)</label>
          <input class="form-control" name="card_expiry" pattern="(0[1-9]|1[0-2])/[0-9]{2}" maxlength="5" placeholder="12/28" required>
        </div>
        <div class="col-6">
          <label class="form-label">CVV</label>
          <input class="form-control" name="card_cvv" inputmode="numeric" pattern="[0-9]{3,4}" maxlength="4" placeholder="123" required>
        </div>
      </div>
      <div class="summary-line"><span>Etap</span><strong><?= e($from_city ?? '') ?> → <?= e($to_city ?? '') ?></strong></div>
      <div class="summary-line"><span>Koltuk</span><strong><?= count($seats) ?></strong></div>
      <div class="summary-line"><span>Toplam</span><strong><?= money((int)$fare_kurus * count($seats)) ?></strong></div>
      <button class="btn btn-primary w-100 mt-3">Ödemeyi simüle et</button>
    </aside>
  </div>
</form>
