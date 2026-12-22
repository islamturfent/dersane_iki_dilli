<?php
use App\Core\Helpers;
use App\Core\ModuleManager;

$catLabels = [
    'crm'     => Helpers::t('modules.cat_crm'),
    'account' => Helpers::t('modules.cat_account'),
    'system'  => Helpers::t('modules.cat_system'),
];
?>
<div class="card" style="margin-bottom:20px">
  <div class="card-row-between" style="flex-wrap:wrap">
    <div>
      <h2><?= Helpers::e(Helpers::t('modules.heading')) ?></h2>
      <p class="muted small" style="margin-top:6px;max-width:760px"><?= Helpers::e(Helpers::t('modules.lead')) ?></p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <button type="button" class="btn btn-primary btn-sm" data-bulk-modules="1"><?= Helpers::e(Helpers::t('modules.enable_all')) ?></button>
      <button type="button" class="btn btn-outline btn-sm" data-bulk-modules="0"><?= Helpers::e(Helpers::t('modules.disable_all')) ?></button>
    </div>
  </div>
</div>

<div class="module-grid">
  <?php foreach ($allModules as $slug => $mod): ?>
    <?php $active = (int)$mod['is_active'] === 1; ?>
    <article class="card module-card <?= $active ? 'module-active' : 'module-inactive' ?>" data-module-card="<?= Helpers::e($slug) ?>">
      <div class="module-card-head">
        <div class="module-icon-box"><?= Helpers::icon($mod['icon'], 22) ?></div>
        <?= Helpers::switchHtml(
            'mod_' . $slug,
            $active,
            $active ? Helpers::t('common.active') : Helpers::t('common.passive'),
            'sw_mod_' . $slug,
            'data-module-toggle="' . Helpers::e($slug) . '"'
        ) ?>
      </div>
      <div style="margin-top:12px;display:flex;align-items:center;justify-content:space-between;gap:8px">
        <h3 style="margin:0"><?= Helpers::e(ModuleManager::localizedName($mod)) ?></h3>
        <span class="badge badge-info"><?= Helpers::e($catLabels[$mod['category'] ?? 'crm'] ?? 'CRM') ?></span>
      </div>
      <p class="muted small" style="margin-top:6px"><?= Helpers::e(ModuleManager::localizedDescription($mod)) ?></p>
      <div class="module-slug-tag"><?= Helpers::e(Helpers::t('modules.code_label')) ?>: <code>modules/<?= Helpers::e($slug) ?>/</code></div>
    </article>
  <?php endforeach; ?>
</div>
