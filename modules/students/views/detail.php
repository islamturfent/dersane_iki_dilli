<?php
use App\Core\Auth;
use App\Core\Helpers;

$s = $student;
$statusMap = [
    'aday'      => Helpers::t('status.aday'),
    'gorusmede' => Helpers::t('status.gorusmede'),
    'deneme'    => Helpers::t('status.deneme'),
    'kayitli'   => Helpers::t('status.kayitli'),
    'pasif'     => Helpers::t('status.pasif'),
];
?>
<div class="page-toolbar">
  <a href="<?= Helpers::url('/ogrenciler') ?>" class="btn btn-outline btn-sm">&larr; <?= Helpers::e(Helpers::t('students.back_list')) ?></a>
  <?php if ($canDelete): ?>
    <form action="<?= Helpers::url('/ogrenciler/' . (int)$s['id'] . '/sil') ?>" method="post" onsubmit="return confirm('<?= Helpers::e(Helpers::t('common.delete')) ?>?')">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
      <button type="submit" class="btn btn-danger btn-sm"><?= Helpers::icon('trash', 14) ?> <?= Helpers::e(Helpers::t('students.delete_record')) ?></button>
    </form>
  <?php endif; ?>
</div>

<div class="profile-grid">
  <section class="card">
    <h2 style="margin-bottom:16px"><?= Helpers::e(Helpers::t('students.profile_head')) ?></h2>
    <form action="<?= Helpers::url('/ogrenciler/' . (int)$s['id'] . '/guncelle') ?>" method="post" enctype="multipart/form-data" class="form-stack">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">

      <div class="avatar-upload-row">
        <div class="avatar-preview-box" data-preview-box="stuDetailAvatar">
          <?php if (!empty($s['avatar_path'])): ?>
            <img src="<?= Helpers::e(Helpers::avatarUrl($s['avatar_path'])) ?>" alt="" class="avatar avatar-xl">
          <?php else: ?>
            <span class="avatar avatar-xl avatar-initials"><?= Helpers::e(Helpers::initials($s['first_name'], $s['last_name'])) ?></span>
          <?php endif; ?>
        </div>
        <div>
          <?php if ($canEdit): ?>
            <label for="stuDetailAvatar" class="btn btn-outline btn-sm"><?= Helpers::icon('camera', 15) ?> <?= Helpers::e(Helpers::t('students.change_photo')) ?></label>
            <input type="file" id="stuDetailAvatar" name="avatar" accept="image/*" class="sr-only" data-avatar-input="stuDetailAvatar">
            <?php if (!empty($s['avatar_path'])): ?>
              <div style="margin-top:8px">
                <?= Helpers::switchHtml('remove_avatar', false, Helpers::t('students.remove_photo'), 'sw_rm_stu_av') ?>
              </div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>

      <div class="form-grid-2">
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.first_name')) ?></label><input type="text" name="first_name" value="<?= Helpers::e($s['first_name']) ?>" required></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.last_name')) ?></label><input type="text" name="last_name" value="<?= Helpers::e($s['last_name']) ?>" required></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.phone')) ?></label><input type="text" name="phone" value="<?= Helpers::e($s['phone']) ?>"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.email')) ?></label><input type="email" name="email" value="<?= Helpers::e($s['email']) ?>"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.birth_date')) ?></label><input type="date" name="birth_date" value="<?= Helpers::e($s['birth_date']) ?>"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.national_id')) ?></label><input type="text" name="national_id" value="<?= Helpers::e($s['national_id']) ?>"></div>
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('students.grade_level')) ?></label>
          <select name="grade_level">
            <option value=""><?= Helpers::e(Helpers::t('common.none_selected')) ?></option>
            <?php
              $currentGrade = (string)($s['grade_level'] ?? '');
              $matchedClass = false;
              foreach ($systemClasses as $cls):
                $clsLabel = $cls['title'] . (!empty($cls['room']) ? ' (' . $cls['room'] . ')' : '');
                $isSel = ($currentGrade === $clsLabel || $currentGrade === $cls['title']);
                if ($isSel) $matchedClass = true;
            ?>
              <option value="<?= Helpers::e($clsLabel) ?>" <?= $isSel ? 'selected' : '' ?>>
                <?= Helpers::e($clsLabel . ' — ' . $cls['exam_type']) ?>
              </option>
            <?php endforeach; ?>
            <?php if ($currentGrade !== '' && !$matchedClass): ?>
              <option value="<?= Helpers::e($currentGrade) ?>" selected><?= Helpers::e($currentGrade) ?></option>
            <?php endif; ?>
          </select>
        </div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.exam_target')) ?></label><input type="text" name="exam_target" value="<?= Helpers::e($s['exam_target']) ?>"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.parent_name')) ?></label><input type="text" name="parent_name" value="<?= Helpers::e($s['parent_name']) ?>"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.parent_phone')) ?></label><input type="text" name="parent_phone" value="<?= Helpers::e($s['parent_phone']) ?>"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.parent_rel')) ?></label><input type="text" name="parent_relation" value="<?= Helpers::e($s['parent_relation']) ?>"></div>
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('common.status')) ?></label>
          <select name="status">
            <?php foreach ($statusMap as $k => $lbl): ?>
              <option value="<?= $k ?>" <?= $s['status'] === $k ? 'selected' : '' ?>><?= Helpers::e($lbl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('students.col_staff')) ?></label>
        <select name="assigned_staff_id">
          <option value=""><?= Helpers::e(Helpers::t('common.none_selected')) ?></option>
          <?php foreach ($staff as $st): ?>
            <option value="<?= (int)$st['id'] ?>" <?= (int)$s['assigned_staff_id'] === (int)$st['id'] ? 'selected' : '' ?>>
              <?= Helpers::e($st['first_name'] . ' ' . $st['last_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label><?= Helpers::e(Helpers::t('students.address')) ?></label><textarea name="address" rows="2"><?= Helpers::e($s['address']) ?></textarea></div>
      <div class="form-group"><label><?= Helpers::e(Helpers::t('common.notes')) ?></label><textarea name="notes" rows="3"><?= Helpers::e($s['notes']) ?></textarea></div>

      <?php $hasLoginActive = !empty($linkedUser) && (int)$linkedUser['is_active'] === 1; ?>
      <div class="switch-group-box">
        <?= Helpers::switchHtml(
            'enable_login',
            $hasLoginActive,
            !empty($linkedUser) ? Helpers::t('students.login_active_sw') : Helpers::t('students.login_switch'),
            'sw_det_stu_login',
            'data-toggle-target="detStuLoginBox"'
        ) ?>
        <?php if ($hasLoginActive): ?>
          <div class="muted small"><?= Helpers::e(Helpers::t('students.login_ready', ['email' => $linkedUser['email']])) ?></div>
        <?php endif; ?>
        <div id="detStuLoginBox" class="<?= $hasLoginActive ? '' : 'hidden' ?>" style="margin-top:4px">
          <div class="form-group">
            <label for="detStuLoginPass">
              <?= !empty($linkedUser) ? Helpers::e(Helpers::t('students.login_pass_opt')) : Helpers::e(Helpers::t('students.login_pass_lbl')) ?>
            </label>
            <input type="password" id="detStuLoginPass" name="login_password" minlength="6" placeholder="••••••••" autocomplete="new-password">
          </div>
        </div>
      </div>

      <div class="form-row-between">
        <?= Helpers::switchHtml('is_active', (int)$s['is_active'] === 1, Helpers::t('students.is_active'), 'sw_stu_active') ?>
        <?php if ($canEdit): ?>
          <button type="submit" class="btn btn-primary"><?= Helpers::e(Helpers::t('students.update_btn')) ?></button>
        <?php endif; ?>
      </div>
    </form>
  </section>

  <div class="form-stack">
    <section class="card">
      <h2 style="margin-bottom:12px"><?= Helpers::e(Helpers::t('students.enrolled_crs')) ?></h2>
      <?php if (!empty($enrolledCourses)): ?>
        <div class="list-stack">
          <?php foreach ($enrolledCourses as $c): ?>
            <div class="mini-row-item">
              <div>
                <strong><?= Helpers::e($c['title']) ?></strong>
                <div class="muted small"><?= Helpers::e($c['schedule_text']) ?> • <?= Helpers::e($c['room']) ?></div>
              </div>
              <span class="badge badge-success"><?= Helpers::e($c['enroll_status']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="muted small"><?= Helpers::e(Helpers::t('students.no_courses')) ?></p>
      <?php endif; ?>
    </section>

    <section class="card">
      <h2 style="margin-bottom:12px"><?= Helpers::e(Helpers::t('students.payment_hist')) ?></h2>
      <?php if (!empty($payments)): ?>
        <div class="list-stack">
          <?php foreach ($payments as $p): ?>
            <div class="mini-row-item">
              <div>
                <strong><?= Helpers::e($p['title']) ?></strong>
                <div class="muted small"><?= Helpers::e(Helpers::t('students.due')) ?>: <?= Helpers::formatDate($p['due_date']) ?> • <?= Helpers::e($p['payment_method']) ?></div>
              </div>
              <div class="text-right">
                <div><strong><?= Helpers::formatMoney($p['amount']) ?></strong></div>
                <span class="badge <?= (int)$p['is_paid'] === 1 ? 'badge-success' : 'badge-warning' ?>">
                  <?= (int)$p['is_paid'] === 1 ? Helpers::e(Helpers::t('common.paid')) : Helpers::e(Helpers::t('common.pending')) ?>
                </span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="muted small"><?= Helpers::e(Helpers::t('students.no_payments')) ?></p>
      <?php endif; ?>
    </section>
  </div>
</div>
