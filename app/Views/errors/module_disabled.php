<?php
use App\Core\Auth;
use App\Core\Helpers;
?>
<div class="empty-state-card card">
  <h2><?= Helpers::e(Helpers::t('err.mod_disabled_title')) ?></h2>
  <p class="muted"><?= Helpers::e(Helpers::t('err.mod_disabled_desc', ['slug' => $moduleSlug ?? ''])) ?></p>
  <div style="display:flex;gap:10px;justify-content:center;margin-top:16px">
    <a href="<?= Helpers::url(Auth::check() ? Auth::firstAccessiblePath() : '/') ?>" class="btn btn-outline"><?= Helpers::e(Helpers::t('common.back_panel')) ?></a>
    <?php if (Auth::isSuperAdmin()): ?>
      <a href="<?= Helpers::url('/ayarlar/moduller') ?>" class="btn btn-primary"><?= Helpers::e(Helpers::t('err.go_module_manager')) ?></a>
    <?php endif; ?>
  </div>
</div>
