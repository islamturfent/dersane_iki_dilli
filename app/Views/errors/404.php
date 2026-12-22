<?php
use App\Core\Helpers;
?>
<div class="empty-state-card card">
  <h2><?= Helpers::e(Helpers::t('err.404_title')) ?></h2>
  <p class="muted"><?= Helpers::e(Helpers::t('err.404_desc')) ?></p>
  <a href="<?= Helpers::url('/') ?>" class="btn btn-primary"><?= Helpers::e(Helpers::t('common.back_home')) ?></a>
</div>
