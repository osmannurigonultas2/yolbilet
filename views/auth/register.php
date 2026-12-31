<section class="narrow card-surface">
  <div class="eyebrow">YolBilet'e katılın</div>
  <h1 class="h3 fw-bold mt-2 mb-4">Hesap oluştur</h1>
  <?php if (!empty($error)): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif ?>
  <form method="post" action="<?= e(app_url('/register')) ?>">
    <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
    <label class="form-label">Ad soyad</label>
    <input class="form-control mb-3" name="full_name" minlength="3" value="<?= e($old['full_name'] ?? '') ?>" required>
    <label class="form-label">E-posta</label>
    <input type="email" class="form-control mb-3" name="email" value="<?= e($old['email'] ?? '') ?>" required>
    <label class="form-label">Parola (en az 8 karakter)</label>
    <input type="password" class="form-control mb-4" name="password" minlength="8" required>
    <button class="btn btn-primary w-100">Hesap oluştur</button>
  </form>
  <p class="small text-secondary mt-3 mb-0">Zaten hesabınız var mı? <a href="<?= e(app_url('/login')) ?>">Giriş yapın</a></p>
</section>
