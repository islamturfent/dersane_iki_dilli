<?php
use App\Core\Auth;
use App\Core\Helpers;

$statusMap = [
    'aday'      => [Helpers::t('status.aday'), 'badge-info'],
    'gorusmede' => [Helpers::t('status.gorusmede'), 'badge-warning'],
    'deneme'    => [Helpers::t('status.deneme'), 'badge-purple'],
    'kayitli'   => [Helpers::t('status.kayitli'), 'badge-success'],
    'pasif'     => [Helpers::t('status.pasif'), 'badge-muted'],
];
?>
<div class="page-toolbar">
  <form method="get" action="<?= Helpers::url('/ogrenciler') ?>" class="filter-bar">
    <input type="search" name="q" value="<?= Helpers::e($q) ?>" placeholder="<?= Helpers::e(Helpers::t('students.search_ph')) ?>">
    <select name="status">
      <option value=""><?= Helpers::e(Helpers::t('students.all_statuses')) ?></option>
      <?php foreach ($statusMap as $k => $v): ?>
        <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= Helpers::e($v[0]) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-outline btn-sm"><?= Helpers::e(Helpers::t('common.filter')) ?></button>
  </form>
  <?php if ($canCreate): ?>
    <button type="button" class="btn btn-primary btn-sm" data-modal-open="newStudentModal">
      <?= Helpers::icon('plus', 15) ?> <?= Helpers::e(Helpers::t('students.new_btn')) ?>
    </button>
  <?php endif; ?>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th><?= Helpers::e(Helpers::t('students.col_student')) ?></th>
          <th><?= Helpers::e(Helpers::t('students.col_grade')) ?></th>
          <th><?= Helpers::e(Helpers::t('students.col_parent')) ?></th>
          <th><?= Helpers::e(Helpers::t('students.col_staff')) ?></th>
          <th><?= Helpers::e(Helpers::t('common.status')) ?></th>
          <th class="text-right"><?= Helpers::e(Helpers::t('common.actions')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($students as $s): ?>
          <?php $st = $statusMap[$s['status']] ?? ['—', 'badge-muted']; ?>
          <tr>
            <td>
              <div class="row-user">
                <?php if (!empty($s['avatar_path'])): ?>
                  <img src="<?= Helpers::e(Helpers::avatarUrl($s['avatar_path'])) ?>" alt="" class="avatar avatar-sm">
                <?php else: ?>
                  <span class="avatar avatar-sm avatar-initials"><?= Helpers::e(Helpers::initials($s['first_name'], $s['last_name'])) ?></span>
                <?php endif; ?>
                <div>
                  <a href="<?= Helpers::url('/ogrenciler/' . $s['slug']) ?>"><strong><?= Helpers::e($s['first_name'] . ' ' . $s['last_name']) ?></strong></a>
                  <div class="muted small"><?= Helpers::e($s['phone'] ?: $s['email']) ?></div>
                </div>
              </div>
            </td>
            <td>
              <div><?= Helpers::e($s['grade_level']) ?></div>
              <div class="muted small"><?= Helpers::e($s['exam_target']) ?></div>
            </td>
            <td>
              <div><?= Helpers::e($s['parent_name'] ?: '—') ?> <span class="muted small">(<?= Helpers::e($s['parent_relation']) ?>)</span></div>
              <div class="muted small"><?= Helpers::e($s['parent_phone']) ?></div>
            </td>
            <td><?= Helpers::e($s['staff_name'] ?: '—') ?></td>
            <td><span class="badge <?= $st[1] ?>"><?= Helpers::e($st[0]) ?></span></td>
            <td class="text-right">
              <a href="<?= Helpers::url('/ogrenciler/' . $s['slug']) ?>" class="btn btn-outline btn-xs"><?= Helpers::e(Helpers::t('students.open_profile')) ?></a>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($students)): ?>
          <tr><td colspan="6" class="text-center muted"><?= Helpers::e(Helpers::t('students.empty')) ?></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal: New Student -->
<div class="modal-backdrop hidden" id="newStudentModal" role="dialog" aria-modal="true" aria-labelledby="newStudentTitle">
  <div class="modal-dialog modal-lg card">
    <div class="modal-header">
      <h2 id="newStudentTitle"><?= Helpers::e(Helpers::t('students.modal_new')) ?></h2>
      <button type="button" class="icon-btn" data-modal-close>&times;</button>
    </div>
    <form action="<?= Helpers::url('/ogrenciler/kaydet') ?>" method="post" enctype="multipart/form-data" class="form-stack">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">

      <div class="avatar-upload-row">
        <div class="avatar-preview-box" data-preview-box="newStudentAvatar">
          <span class="avatar avatar-lg avatar-initials">ST</span>
        </div>
        <div>
          <label for="newStudentAvatar" class="btn btn-outline btn-sm">
            <?= Helpers::icon('camera', 15) ?> <?= Helpers::e(Helpers::t('students.pick_photo')) ?>
          </label>
          <input type="file" id="newStudentAvatar" name="avatar" accept="image/*" class="sr-only" data-avatar-input="newStudentAvatar">
          <div class="muted small" style="margin-top:4px"><?= Helpers::e(Helpers::t('students.photo_hint')) ?></div>
        </div>
      </div>

      <div class="form-grid-2">
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.first_name')) ?> *</label><input type="text" name="first_name" required></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.last_name')) ?> *</label><input type="text" name="last_name" required></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.phone')) ?></label><input type="text" name="phone"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.email')) ?></label><input type="email" name="email"></div>
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('students.grade_level')) ?></label>
          <select name="grade_level">
            <option value=""><?= Helpers::e(Helpers::t('common.none_selected')) ?></option>
            <?php foreach ($systemClasses as $cls): ?>
              <?php $clsLabel = $cls['title'] . (!empty($cls['room']) ? ' (' . $cls['room'] . ')' : ''); ?>
              <option value="<?= Helpers::e($clsLabel) ?>"><?= Helpers::e($clsLabel . ' — ' . $cls['exam_type']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.exam_target')) ?></label><input type="text" name="exam_target" value="YKS"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.parent_name')) ?></label><input type="text" name="parent_name"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.parent_phone')) ?></label><input type="text" name="parent_phone"></div>
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('common.status')) ?></label>
          <select name="status">
            <?php foreach ($statusMap as $k => $v): ?>
              <option value="<?= $k ?>"><?= Helpers::e($v[0]) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('students.col_staff')) ?></label>
          <select name="assigned_staff_id">
            <?php foreach ($staff as $st): ?>
              <option value="<?= (int)$st['id'] ?>"><?= Helpers::e($st['first_name'] . ' ' . $st['last_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-group"><label><?= Helpers::e(Helpers::t('students.address')) ?></label><input type="text" name="address"></div>
      <div class="form-group"><label><?= Helpers::e(Helpers::t('common.notes')) ?></label><textarea name="notes" rows="2"></textarea></div>

      <div class="switch-group-box">
        <?= Helpers::switchHtml('enable_login', false, Helpers::t('students.login_switch'), 'sw_new_stu_login', 'data-toggle-target="newStuLoginBox"') ?>
        <div id="newStuLoginBox" class="hidden" style="margin-top:4px">
          <div class="form-group">
            <label for="newStuLoginPass"><?= Helpers::e(Helpers::t('students.login_pass_lbl')) ?> *</label>
            <input type="password" id="newStuLoginPass" name="login_password" minlength="6" placeholder="••••••••" autocomplete="new-password">
          </div>
        </div>
      </div>

      <div class="form-row-between">
        <?= Helpers::switchHtml('is_active', true, Helpers::t('students.is_active'), 'sw_new_stu_active') ?>
        <div style="display:flex;gap:8px">
          <button type="button" class="btn btn-outline" data-modal-close><?= Helpers::e(Helpers::t('common.cancel')) ?></button>
          <button type="submit" class="btn btn-primary"><?= Helpers::e(Helpers::t('common.save')) ?></button>
        </div>
      </div>
    </form>
  </div>
</div>
