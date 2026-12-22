<?php
use App\Core\Auth;
use App\Core\Helpers;
use App\Core\Settings;
?>
<section class="auth-section">
  <div class="auth-card card">
    <div class="auth-header">
      <?php $logoUrl = Helpers::siteLogoUrl(); ?>
      <?php if ($logoUrl !== ''): ?>
        <img src="<?= Helpers::e($logoUrl) ?>" alt="<?= Helpers::e(Settings::get('site_name', 'Dersane CRM')) ?>" class="login-brand-logo">
      <?php else: ?>
        <div class="brand-mark brand-mark-lg"><?= Helpers::icon('columns', 24) ?></div>
      <?php endif; ?>
      <h1><?= Helpers::e(Settings::get('site_name', 'AkademiPlus Dersane CRM')) ?></h1>
      <p class="muted"><?= Helpers::e(Helpers::t('auth.subtitle')) ?></p>
    </div>

    <form action="<?= Helpers::url('/giris') ?>" method="post" class="form-stack">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">

      <div class="form-group">
        <label for="loginEmail"><?= Helpers::e(Helpers::t('auth.email')) ?></label>
        <input type="email" id="loginEmail" name="email" required placeholder="admin@dersanecrm.com" autocomplete="email">
      </div>

      <div class="form-group">
        <label for="loginPassword"><?= Helpers::e(Helpers::t('auth.password')) ?></label>
        <input type="password" id="loginPassword" name="password" required placeholder="••••••••" autocomplete="current-password">
      </div>

      <div class="form-row-between">
        <?= Helpers::switchHtml('remember', true, Helpers::t('auth.remember'), 'sw_remember') ?>
      </div>

      <button type="submit" class="btn btn-primary btn-block"><?= Helpers::e(Helpers::t('auth.submit')) ?></button>
    </form>

    <div class="demo-accounts">
      <div class="demo-title"><?= Helpers::e(Helpers::t('auth.demo_title')) ?></div>
      <div class="demo-grid">
        <button type="button" class="demo-pill" data-demo-email="admin@dersanecrm.com"><span class="dot" style="background:#6d28d9"></span> Süper Admin</button>
        <button type="button" class="demo-pill" data-demo-email="mudur@dersanecrm.com"><span class="dot" style="background:#0284c7"></span> Müdür</button>
        <button type="button" class="demo-pill" data-demo-email="sekreter@dersanecrm.com"><span class="dot" style="background:#059669"></span> Sekreter</button>
        <button type="button" class="demo-pill" data-demo-email="ogretmen@dersanecrm.com"><span class="dot" style="background:#d97706"></span> Öğretmen</button>
        <button type="button" class="demo-pill" data-demo-email="rehberlik@dersanecrm.com"><span class="dot" style="background:#e11d48"></span> Rehberlik</button>
        <button type="button" class="demo-pill" data-demo-email="emre.sahin@ornek.com"><span class="dot" style="background:#0ea5e9"></span> Öğrenci (Emre)</button>
      </div>
    </div>
  </div>
</section>
