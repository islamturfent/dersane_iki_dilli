<?php
use App\Core\Auth;
use App\Core\Helpers;
use App\Core\ModuleManager;
?>
<div class="page-toolbar">
  <div><p class="muted small" style="max-width:780px"><?= Helpers::e(Helpers::t('roles.info')) ?></p></div>
  <?php if ($canCreate): ?>
    <button type="button" class="btn btn-primary btn-sm" data-modal-open="newRoleModal">
      <?= Helpers::icon('plus', 15) ?> <?= Helpers::e(Helpers::t('roles.new_btn')) ?>
    </button>
  <?php endif; ?>
</div>

<div class="roles-stack">
  <?php foreach ($roles as $r): ?>
    <?php
      $rid = (int)$r['id'];
      $isSA = (int)$r['is_super_admin'] === 1;
      $isSys = (int)$r['is_system'] === 1;
      $rp = $permsByRole[$rid] ?? [];
    ?>
    <section class="card role-card">
      <div class="role-card-header">
        <div class="role-title-block">
          <span class="role-pill" style="background:<?= Helpers::e($r['color']) ?>"><?= Helpers::e($r['name']) ?></span>
          <?php if ($isSA): ?>
            <span class="badge badge-purple"><?= Helpers::e(Helpers::t('roles.badge_sa')) ?></span>
          <?php elseif ($isSys): ?>
            <span class="badge badge-info"><?= Helpers::e(Helpers::t('roles.badge_sys')) ?></span>
          <?php else: ?>
            <span class="badge badge-success"><?= Helpers::e(Helpers::t('roles.badge_custom')) ?></span>
          <?php endif; ?>
          <span class="muted small"><?= Helpers::e(Helpers::t('roles.users_count', ['count' => (int)$r['user_count']])) ?></span>
        </div>
        <div style="display:flex;gap:8px;align-items:center">
          <?php if (!$isSys && !$isSA && $canDelete): ?>
            <form action="<?= Helpers::url('/roller/' . $rid . '/sil') ?>" method="post" onsubmit="return confirm('<?= Helpers::e(Helpers::t('common.delete')) ?>?')">
              <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
              <button type="submit" class="btn btn-danger btn-xs"><?= Helpers::icon('trash', 13) ?> <?= Helpers::e(Helpers::t('common.delete')) ?></button>
            </form>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($isSA): ?>
        <p class="muted small" style="margin-top:8px"><?= Helpers::e(Helpers::t('roles.sa_desc')) ?></p>
      <?php else: ?>
        <form action="<?= Helpers::url('/roller/' . $rid . '/guncelle') ?>" method="post" class="form-stack" style="margin-top:14px">
          <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
          <div class="form-grid-3">
            <div class="form-group">
              <label><?= Helpers::e(Helpers::t('roles.name')) ?></label>
              <input type="text" name="name" value="<?= Helpers::e($r['name']) ?>" <?= $canEdit ? '' : 'disabled' ?> required>
            </div>
            <div class="form-group">
              <label><?= Helpers::e(Helpers::t('common.description')) ?></label>
              <input type="text" name="description" value="<?= Helpers::e($r['description']) ?>" <?= $canEdit ? '' : 'disabled' ?>>
            </div>
            <div class="form-group">
              <label><?= Helpers::e(Helpers::t('roles.color_status')) ?></label>
              <div class="form-row-inline">
                <input type="color" name="color" value="<?= Helpers::e($r['color']) ?>" class="color-input-sm" <?= $canEdit ? '' : 'disabled' ?>>
                <?= Helpers::switchHtml('is_active', (int)$r['is_active'] === 1, Helpers::t('common.active'), 'sw_role_act_' . $rid, $canEdit ? '' : 'disabled') ?>
              </div>
            </div>
          </div>

          <div class="table-wrap">
            <table class="data-table compact-table">
              <thead>
                <tr>
                  <th><?= Helpers::e(Helpers::t('roles.col_module')) ?></th>
                  <th><?= Helpers::e(Helpers::t('roles.col_view')) ?></th>
                  <th><?= Helpers::e(Helpers::t('roles.col_create')) ?></th>
                  <th><?= Helpers::e(Helpers::t('roles.col_edit')) ?></th>
                  <th><?= Helpers::e(Helpers::t('roles.col_delete')) ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($allModules as $slug => $mod): ?>
                  <?php $mp = $rp[$slug] ?? ['can_view' => 0, 'can_create' => 0, 'can_edit' => 0, 'can_delete' => 0]; ?>
                  <tr>
                    <td>
                      <strong><?= Helpers::e(ModuleManager::localizedName($mod)) ?></strong>
                      <?php if ((int)$mod['is_active'] !== 1): ?>
                        <span class="badge badge-muted"><?= Helpers::e(Helpers::t('roles.passive_module')) ?></span>
                      <?php endif; ?>
                    </td>
                    <td><?= Helpers::switchHtml("perms[{$slug}][view]", (int)$mp['can_view'] === 1, '', "sw_r{$rid}_{$slug}_v", $canEdit ? '' : 'disabled') ?></td>
                    <td><?= Helpers::switchHtml("perms[{$slug}][create]", (int)$mp['can_create'] === 1, '', "sw_r{$rid}_{$slug}_c", $canEdit ? '' : 'disabled') ?></td>
                    <td><?= Helpers::switchHtml("perms[{$slug}][edit]", (int)$mp['can_edit'] === 1, '', "sw_r{$rid}_{$slug}_e", $canEdit ? '' : 'disabled') ?></td>
                    <td><?= Helpers::switchHtml("perms[{$slug}][delete]", (int)$mp['can_delete'] === 1, '', "sw_r{$rid}_{$slug}_d", $canEdit ? '' : 'disabled') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <?php if ($canEdit): ?>
            <div class="text-right">
              <button type="submit" class="btn btn-primary btn-sm"><?= Helpers::e(Helpers::t('roles.save_perms')) ?></button>
            </div>
          <?php endif; ?>
        </form>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>
</div>

<?php if ($canCreate): ?>
<div class="modal-backdrop hidden" id="newRoleModal" role="dialog" aria-modal="true" aria-labelledby="newRoleTitle">
  <div class="modal-dialog modal-lg card">
    <div class="modal-header">
      <h2 id="newRoleTitle"><?= Helpers::e(Helpers::t('roles.new_btn')) ?></h2>
      <button type="button" class="icon-btn" data-modal-close>&times;</button>
    </div>
    <form action="<?= Helpers::url('/roller/kaydet') ?>" method="post" class="form-stack">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
      <div class="form-grid-3">
        <div class="form-group"><label><?= Helpers::e(Helpers::t('roles.name')) ?> *</label><input type="text" name="name" required></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('common.description')) ?></label><input type="text" name="description"></div>
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('roles.color_status')) ?></label>
          <div class="form-row-inline">
            <input type="color" name="color" value="#0ea5e9" class="color-input-sm">
            <?= Helpers::switchHtml('is_active', true, Helpers::t('common.active'), 'sw_new_role_act') ?>
          </div>
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table compact-table">
          <thead>
            <tr>
              <th><?= Helpers::e(Helpers::t('roles.col_module')) ?></th>
              <th><?= Helpers::e(Helpers::t('roles.col_view')) ?></th>
              <th><?= Helpers::e(Helpers::t('roles.col_create')) ?></th>
              <th><?= Helpers::e(Helpers::t('roles.col_edit')) ?></th>
              <th><?= Helpers::e(Helpers::t('roles.col_delete')) ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($allModules as $slug => $mod): ?>
              <tr>
                <td><strong><?= Helpers::e(ModuleManager::localizedName($mod)) ?></strong></td>
                <td><?= Helpers::switchHtml("perms[{$slug}][view]", in_array($slug, ['dashboard', 'kanban', 'students', 'profile'], true), '', "sw_new_{$slug}_v") ?></td>
                <td><?= Helpers::switchHtml("perms[{$slug}][create]", false, '', "sw_new_{$slug}_c") ?></td>
                <td><?= Helpers::switchHtml("perms[{$slug}][edit]", $slug === 'profile', '', "sw_new_{$slug}_e") ?></td>
                <td><?= Helpers::switchHtml("perms[{$slug}][delete]", false, '', "sw_new_{$slug}_d") ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close><?= Helpers::e(Helpers::t('common.discard')) ?></button>
        <button type="submit" class="btn btn-primary"><?= Helpers::e(Helpers::t('roles.create_btn')) ?></button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
