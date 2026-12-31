<section class="narrow card-surface">
  <div class="eyebrow">Hesabınıza erişin</div>
  <h1 class="h3 fw-bold mt-2 mb-4">Giriş yap</h1>
  <?php if (!empty($error)): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif ?>
  <form method="post" action="<?= e(app_url('/login')) ?>">
    <input type="hidden" name="_csrf" value="<?= e(App\Core\Csrf::token()) ?>">
    <label class="form-label">E-posta</label>
    <input type="email" class="form-control mb-3" name="email" value="<?= e($old['email'] ?? '') ?>" required>
    <label class="form-label">Parola</label>
    <input type="password" class="form-control mb-4" name="password" required>
    <button class="btn btn-primary w-100">Giriş yap</button>
  </form>
  <p class="small text-secondary mt-3 mb-0">Hesabınız yok mu? <a href="<?= e(app_url('/register')) ?>">Kayıt olun</a></p>
</section>
