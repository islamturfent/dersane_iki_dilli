<?php
use App\Core\Helpers;
?>
<div class="empty-state-card card">
  <h2><?= Helpers::e(Helpers::t('pwa.offline_title')) ?></h2>
  <p class="muted"><?= Helpers::e(Helpers::t('pwa.offline_desc')) ?></p>
  <button type="button" class="btn btn-primary" onclick="window.location.reload()"><?= Helpers::e(Helpers::t('pwa.retry')) ?></button>
</div>
