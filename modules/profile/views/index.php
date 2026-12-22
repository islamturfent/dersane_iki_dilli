<?php
use App\Core\Auth;
use App\Core\Helpers;

$p = $profile;
?>
<div class="profile-grid">
  <section class="card">
    <h2 style="margin-bottom:16px"><?= Helpers::e(Helpers::t('profile.heading')) ?></h2>
    <form action="<?= Helpers::url('/profil/guncelle') ?>" method="post" enctype="multipart/form-data" class="form-stack">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">

      <div class="avatar-upload-row">
        <div class="avatar-preview-box" data-preview-box="myProfileAvatar">
          <?php if (!empty($p['avatar_path'])): ?>
            <img src="<?= Helpers::e(Helpers::avatarUrl($p['avatar_path'])) ?>" alt="" class="avatar avatar-xl">
          <?php else: ?>
            <span class="avatar avatar-xl avatar-initials" style="background:<?= Helpers::e($p['role_color']) ?>">
              <?= Helpers::e(Helpers::initials($p['first_name'], $p['last_name'])) ?>
            </span>
          <?php endif; ?>
        </div>
        <div>
          <div style="margin-bottom:6px">
            <strong><?= Helpers::e($p['first_name'] . ' ' . $p['last_name']) ?></strong>
            <span class="role-pill" style="background:<?= Helpers::e($p['role_color']) ?>;margin-left:6px"><?= Helpers::e($p['role_name']) ?></span>
          </div>
          <label for="myProfileAvatar" class="btn btn-outline btn-sm">
            <?= Helpers::icon('camera', 15) ?> <?= Helpers::e(Helpers::t('profile.upload_photo')) ?>
          </label>
          <input type="file" id="myProfileAvatar" name="avatar" accept="image/*" class="sr-only" data-avatar-input="myProfileAvatar">
          <div class="muted small" style="margin-top:4px"><?= Helpers::e(Helpers::t('students.photo_hint')) ?></div>
        </div>
      </div>

      <div class="form-grid-2">
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.first_name')) ?> *</label><input type="text" name="first_name" value="<?= Helpers::e($p['first_name']) ?>" required></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.last_name')) ?> *</label><input type="text" name="last_name" value="<?= Helpers::e($p['last_name']) ?>" required></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('profile.email_readonly')) ?></label><input type="email" value="<?= Helpers::e($p['email']) ?>" disabled></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.phone')) ?></label><input type="text" name="phone" value="<?= Helpers::e($p['phone']) ?>"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('staff.job_title')) ?></label><input type="text" name="title" value="<?= Helpers::e($p['title']) ?>"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('staff.branch')) ?></label><input type="text" name="branch" value="<?= Helpers::e($p['branch']) ?>"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.birth_date')) ?></label><input type="date" name="birth_date" value="<?= Helpers::e($p['birth_date']) ?>"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('students.national_id')) ?></label><input type="text" name="national_id" value="<?= Helpers::e($p['national_id']) ?>"></div>
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('profile.preferred_lang')) ?></label>
          <select name="preferred_lang">
            <option value="tr" <?= ($p['preferred_lang'] ?? 'tr') === 'tr' ? 'selected' : '' ?>>Türkçe (TR)</option>
            <option value="en" <?= ($p['preferred_lang'] ?? 'tr') === 'en' ? 'selected' : '' ?>>English (EN)</option>
          </select>
        </div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('staff.emergency')) ?></label><input type="text" name="emergency_contact" value="<?= Helpers::e($p['emergency_contact']) ?>"></div>
      </div>

      <div class="form-group"><label><?= Helpers::e(Helpers::t('students.address')) ?></label><textarea name="address" rows="2"><?= Helpers::e($p['address']) ?></textarea></div>
      <div class="form-group"><label><?= Helpers::e(Helpers::t('staff.bio')) ?></label><textarea name="bio" rows="3"><?= Helpers::e($p['bio']) ?></textarea></div>

      <div class="switch-group-box">
        <?= Helpers::switchHtml('notify_email', (int)$p['notify_email'] === 1, Helpers::t('profile.notify_email'), 'sw_not_email') ?>
        <?= Helpers::switchHtml('notify_board', (int)$p['notify_board'] === 1, Helpers::t('profile.notify_board'), 'sw_not_board') ?>
      </div>

      <div class="text-right">
        <button type="submit" class="btn btn-primary"><?= Helpers::e(Helpers::t('profile.save_btn')) ?></button>
      </div>
    </form>
  </section>

  <section class="card" style="align-self:start">
    <h2 style="margin-bottom:16px"><?= Helpers::e(Helpers::t('profile.change_pass')) ?></h2>
    <form action="<?= Helpers::url('/profil/sifre') ?>" method="post" class="form-stack">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
      <div class="form-group"><label><?= Helpers::e(Helpers::t('profile.curr_pass')) ?></label><input type="password" name="current_password" required></div>
      <div class="form-group"><label><?= Helpers::e(Helpers::t('profile.new_pass')) ?></label><input type="password" name="new_password" required minlength="6"></div>
      <div class="form-group"><label><?= Helpers::e(Helpers::t('profile.confirm_pass')) ?></label><input type="password" name="confirm_password" required minlength="6"></div>
      <button type="submit" class="btn btn-outline"><?= Helpers::e(Helpers::t('profile.update_pass_btn')) ?></button>
    </form>
  </section>
</div>
