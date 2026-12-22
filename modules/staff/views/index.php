<?php
use App\Core\Auth;
use App\Core\Helpers;
?>
<div class="page-toolbar">
  <div class="muted"><?= Helpers::e(Helpers::t('staff.count_info', ['count' => count($staff)])) ?></div>
  <?php if ($canCreate): ?>
    <button type="button" class="btn btn-primary btn-sm" data-modal-open="newStaffModal">
      <?= Helpers::icon('plus', 15) ?> <?= Helpers::e(Helpers::t('staff.new_btn')) ?>
    </button>
  <?php endif; ?>
</div>

<div class="staff-grid">
  <?php foreach ($staff as $u): ?>
    <article class="card staff-card">
      <div class="staff-card-top">
        <?php if (!empty($u['avatar_path'])): ?>
          <img src="<?= Helpers::e(Helpers::avatarUrl($u['avatar_path'])) ?>" alt="" class="avatar avatar-lg">
        <?php else: ?>
          <span class="avatar avatar-lg avatar-initials" style="background:<?= Helpers::e($u['role_color']) ?>">
            <?= Helpers::e(Helpers::initials($u['first_name'], $u['last_name'])) ?>
          </span>
        <?php endif; ?>
        <div>
          <h3 style="margin:0"><?= Helpers::e($u['first_name'] . ' ' . $u['last_name']) ?></h3>
          <div class="muted small"><?= Helpers::e($u['title'] ?: $u['branch'] ?: '—') ?></div>
          <div style="margin-top:6px;display:flex;gap:6px;flex-wrap:wrap">
            <span class="role-pill" style="background:<?= Helpers::e($u['role_color']) ?>"><?= Helpers::e($u['role_name']) ?></span>
            <span class="badge <?= (int)$u['is_active'] === 1 ? 'badge-success' : 'badge-muted' ?>">
              <?= (int)$u['is_active'] === 1 ? Helpers::e(Helpers::t('common.active')) : Helpers::e(Helpers::t('common.passive')) ?>
            </span>
          </div>
        </div>
      </div>

      <div class="meta-stack" style="margin-top:12px">
        <div><strong><?= Helpers::e(Helpers::t('students.email')) ?>:</strong> <?= Helpers::e($u['email']) ?></div>
        <div><strong><?= Helpers::e(Helpers::t('students.phone')) ?>:</strong> <?= Helpers::e($u['phone'] ?: '—') ?></div>
        <div><strong><?= Helpers::e(Helpers::t('staff.branch')) ?>:</strong> <?= Helpers::e($u['branch'] ?: '—') ?></div>
      </div>

      <div class="meta-line" style="margin-top:12px">
        <?php if ($canEdit): ?>
          <button type="button" class="btn btn-outline btn-xs" data-modal-open="editStaffModal_<?= (int)$u['id'] ?>"><?= Helpers::e(Helpers::t('staff.edit_profile')) ?></button>
        <?php endif; ?>
        <?php if ($canDelete && (int)$u['id'] !== (int)Auth::user()['id']): ?>
          <form action="<?= Helpers::url('/personel/' . (int)$u['id'] . '/sil') ?>" method="post" onsubmit="return confirm('<?= Helpers::e(Helpers::t('common.delete')) ?>?')">
            <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
            <button type="submit" class="btn btn-danger btn-xs"><?= Helpers::e(Helpers::t('common.delete')) ?></button>
          </form>
        <?php endif; ?>
      </div>
    </article>

    <?php if ($canEdit): ?>
    <div class="modal-backdrop hidden" id="editStaffModal_<?= (int)$u['id'] ?>" role="dialog" aria-modal="true">
      <div class="modal-dialog modal-lg card">
        <div class="modal-header">
          <h2><?= Helpers::e(Helpers::t('staff.modal_edit')) ?> — <?= Helpers::e($u['first_name'] . ' ' . $u['last_name']) ?></h2>
          <button type="button" class="icon-btn" data-modal-close>&times;</button>
        </div>
        <form action="<?= Helpers::url('/personel/' . (int)$u['id'] . '/guncelle') ?>" method="post" enctype="multipart/form-data" class="form-stack">
          <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">

          <div class="avatar-upload-row">
            <div class="avatar-preview-box" data-preview-box="editStaffAv_<?= (int)$u['id'] ?>">
              <?php if (!empty($u['avatar_path'])): ?>
                <img src="<?= Helpers::e(Helpers::avatarUrl($u['avatar_path'])) ?>" alt="" class="avatar avatar-lg">
              <?php else: ?>
                <span class="avatar avatar-lg avatar-initials" style="background:<?= Helpers::e($u['role_color']) ?>"><?= Helpers::e(Helpers::initials($u['first_name'], $u['last_name'])) ?></span>
              <?php endif; ?>
            </div>
            <div>
              <label for="editStaffAv_<?= (int)$u['id'] ?>" class="btn btn-outline btn-sm"><?= Helpers::icon('camera', 15) ?> <?= Helpers::e(Helpers::t('staff.change_photo')) ?></label>
              <input type="file" id="editStaffAv_<?= (int)$u['id'] ?>" name="avatar" accept="image/*" class="sr-only" data-avatar-input="editStaffAv_<?= (int)$u['id'] ?>">
            </div>
          </div>

          <div class="form-grid-2">
            <div class="form-group"><label><?= Helpers::e(Helpers::t('students.first_name')) ?></label><input type="text" name="first_name" value="<?= Helpers::e($u['first_name']) ?>" required></div>
            <div class="form-group"><label><?= Helpers::e(Helpers::t('students.last_name')) ?></label><input type="text" name="last_name" value="<?= Helpers::e($u['last_name']) ?>" required></div>
            <div class="form-group">
              <label><?= Helpers::e(Helpers::t('staff.role')) ?></label>
              <select name="role_id">
                <?php foreach ($roles as $r): ?>
                  <?php if ((int)$r['is_super_admin'] === 1 && !Auth::isSuperAdmin()) continue; ?>
                  <option value="<?= (int)$r['id'] ?>" <?= (int)$u['role_id'] === (int)$r['id'] ? 'selected' : '' ?>><?= Helpers::e($r['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group"><label><?= Helpers::e(Helpers::t('students.phone')) ?></label><input type="text" name="phone" value="<?= Helpers::e($u['phone']) ?>"></div>
            <div class="form-group"><label><?= Helpers::e(Helpers::t('staff.job_title')) ?></label><input type="text" name="title" value="<?= Helpers::e($u['title']) ?>"></div>
            <div class="form-group"><label><?= Helpers::e(Helpers::t('staff.branch')) ?></label><input type="text" name="branch" value="<?= Helpers::e($u['branch']) ?>"></div>
            <div class="form-group"><label><?= Helpers::e(Helpers::t('students.birth_date')) ?></label><input type="date" name="birth_date" value="<?= Helpers::e($u['birth_date']) ?>"></div>
            <div class="form-group"><label><?= Helpers::e(Helpers::t('staff.new_pass_opt')) ?></label><input type="password" name="password" placeholder="<?= Helpers::e(Helpers::t('staff.new_pass_ph')) ?>"></div>
          </div>
          <div class="form-group"><label><?= Helpers::e(Helpers::t('students.address')) ?></label><input type="text" name="address" value="<?= Helpers::e($u['address']) ?>"></div>
          <div class="form-group"><label><?= Helpers::e(Helpers::t('staff.emergency')) ?></label><input type="text" name="emergency_contact" value="<?= Helpers::e($u['emergency_contact']) ?>"></div>
          <div class="form-group"><label><?= Helpers::e(Helpers::t('staff.bio')) ?></label><textarea name="bio" rows="2"><?= Helpers::e($u['bio']) ?></textarea></div>

          <div class="form-row-between">
            <?= Helpers::switchHtml('is_active', (int)$u['is_active'] === 1, Helpers::t('staff.account_active'), 'sw_st_act_' . (int)$u['id']) ?>
            <button type="submit" class="btn btn-primary btn-sm"><?= Helpers::e(Helpers::t('common.update')) ?></button>
          </div>
        </form>
      </div>
    </div>
    <?php endif; ?>
  <?php endforeach; ?>
</div>

<?php if ($canCreate): ?>
<div class="modal-backdrop hidden" id="newStaffModal" role="dialog" aria-modal="true">
  <div class="modal-dialog modal-lg card">
    <div class="modal-header">
      <h2><?= Helpers::e(Helpers::t('staff.modal_new')) ?></h2>
      <button type="button" class="icon-btn" data-modal-close>&times;</button>
    </div>
    <form action="<?= Helpers::url('/personel/kaydet') ?>" method="post" enctype="multipart/form-data" class="form-stack">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">

      <div class="avatar-upload-row">
        <div class="avatar-preview-box" data-preview-box="newStaffAv">
          <span class="avatar avatar-lg avatar-initials">ST</span>
        </div>
        <div>
          <label for="newStaffAv" class="btn btn-outline btn-sm"><?= Helpers::icon('camera', 15) ?> <?= Helpers::e(Helpers::t('staff.pick_photo')) ?></label>
          <input type="file" id="newStaffAv" name="avatar" accept="image/*" class="sr-only" data-avatar-input="newStaffAv">
        </div>
      </div>

      <div class="form-grid-2">
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.first_name')) ?> *</label><input type="text" name="first_name" required></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.last_name')) ?> *</label><input type="text" name="last_name" required></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.email')) ?> *</label><input type="email" name="email" required></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('auth.password')) ?> *</label><input type="password" name="password" required minlength="6"></div>
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('staff.role')) ?> *</label>
          <select name="role_id" required>
            <?php foreach ($roles as $r): ?>
              <?php if ((int)$r['is_super_admin'] === 1 && !Auth::isSuperAdmin()) continue; ?>
              <option value="<?= (int)$r['id'] ?>"><?= Helpers::e($r['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.phone')) ?></label><input type="text" name="phone"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('staff.job_title')) ?></label><input type="text" name="title"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('staff.branch')) ?></label><input type="text" name="branch"></div>
      </div>
      <div class="form-group"><label><?= Helpers::e(Helpers::t('students.address')) ?></label><input type="text" name="address"></div>
      <div class="form-group"><label><?= Helpers::e(Helpers::t('staff.bio')) ?></label><textarea name="bio" rows="2"></textarea></div>

      <div class="form-row-between">
        <?= Helpers::switchHtml('is_active', true, Helpers::t('staff.account_active'), 'sw_new_staff_act') ?>
        <button type="submit" class="btn btn-primary btn-sm"><?= Helpers::e(Helpers::t('staff.create_btn')) ?></button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
