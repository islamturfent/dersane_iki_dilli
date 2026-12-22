<?php
use App\Core\Auth;
use App\Core\Helpers;
?>
<div class="page-toolbar">
  <a href="<?= Helpers::url('/sinavlar') ?>" class="btn btn-outline btn-sm">&larr; <?= Helpers::e(Helpers::t('exams.back_list')) ?></a>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <?php if (!empty($exam['booklet_path'])): ?>
      <a href="<?= Helpers::e(Helpers::avatarUrl($exam['booklet_path'])) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
        <?= Helpers::e(Helpers::t('exams.booklet_open_tab')) ?>
      </a>
    <?php endif; ?>
    <?php if ($canDelete): ?>
      <form action="<?= Helpers::url('/sinavlar/' . (int)$exam['id'] . '/sil') ?>" method="post" onsubmit="return confirm('<?= Helpers::e(Helpers::t('common.delete')) ?>?')">
        <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
        <button type="submit" class="btn btn-danger btn-sm"><?= Helpers::icon('trash', 14) ?> <?= Helpers::e(Helpers::t('common.delete')) ?></button>
      </form>
    <?php endif; ?>
  </div>
</div>

<div class="profile-grid">
  <!-- Fast Optical Answer Key Editor (Paste/Type A-E strings per section) -->
  <section class="card">
    <h2 style="margin-bottom:6px"><?= Helpers::e(Helpers::t('exams.fast_key_h')) ?></h2>
    <p class="muted small" style="margin-bottom:16px"><?= Helpers::e(Helpers::t('exams.fast_key_desc')) ?></p>

    <form action="<?= Helpers::url('/sinavlar/' . (int)$exam['id'] . '/cevap-anahtari') ?>" method="post" class="form-stack" id="fastKeyForm">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">

      <?php foreach ($sections as $code => $meta): ?>
        <?php $val = $keyStrings[$code] ?? ''; ?>
        <div class="form-group">
          <div class="card-row-between">
            <label for="key_<?= Helpers::e($code) ?>">
              <span class="dot" style="background:<?= Helpers::e($meta['color']) ?>;margin-right:6px"></span>
              <?= Helpers::e($meta['label']) ?> <span class="muted">(<?= (int)$meta['std_count'] ?>)</span>
            </label>
            <span class="badge badge-info" data-key-count="key_<?= Helpers::e($code) ?>"><?= strlen($val) ?></span>
          </div>
          <input type="text"
                 id="key_<?= Helpers::e($code) ?>"
                 name="keys[<?= Helpers::e($code) ?>]"
                 value="<?= Helpers::e($val) ?>"
                 class="key-string-input"
                 data-key-input="key_<?= Helpers::e($code) ?>"
                 placeholder="Örn: ABBDCEDAC..."
                 autocomplete="off"
                 spellcheck="false">
        </div>
      <?php endforeach; ?>

      <div class="form-row-between" style="margin-top:4px">
        <div class="muted small"><?= Helpers::e(Helpers::t('exams.questions')) ?>: <strong id="fastKeyTotalCount"><?= count($questions) ?></strong></div>
        <button type="submit" class="btn btn-primary btn-sm"><?= Helpers::e(Helpers::t('exams.save_key_btn')) ?></button>
      </div>
    </form>

    <?php if (!empty($questions)): ?>
    <hr class="divider" style="margin:18px 0">
    <div class="key-preview-grid">
      <?php foreach ($questions as $idx => $q): ?>
        <div class="key-chip">
          <span class="muted"><?= $idx + 1 ?>.</span>
          <strong><?= Helpers::e($q['correct_option']) ?></strong>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <!-- PDF / Image Booklet Upload + Exam Settings -->
  <section class="card" style="align-self:start">
    <h2 style="margin-bottom:14px"><?= Helpers::e(Helpers::t('exams.settings_h')) ?></h2>
    <form action="<?= Helpers::url('/sinavlar/' . (int)$exam['id'] . '/guncelle') ?>" method="post" enctype="multipart/form-data" class="form-stack">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">

      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('exams.booklet_label')) ?></label>
        <?php if (!empty($exam['booklet_path'])): ?>
          <div class="exam-info-banner" style="margin-bottom:8px">
            <strong><?= $exam['booklet_type'] === 'pdf' ? Helpers::e(Helpers::t('exams.booklet_ready')) : Helpers::e(Helpers::t('exams.booklet_img_ready')) ?></strong>
            <div class="small muted"><?= Helpers::e(basename($exam['booklet_path'])) ?></div>
          </div>
          <div style="margin-bottom:8px">
            <?= Helpers::switchHtml('remove_booklet', false, Helpers::t('exams.remove_booklet'), 'sw_rm_booklet') ?>
          </div>
        <?php endif; ?>
        <input type="file" name="booklet" accept="application/pdf,image/png,image/jpeg,image/webp,.pdf">
        <span class="muted small"><?= Helpers::e(Helpers::t('exams.booklet_hint')) ?></span>
      </div>

      <div class="form-group"><label><?= Helpers::e(Helpers::t('exams.title_label')) ?></label><input type="text" name="title" value="<?= Helpers::e($exam['title']) ?>" required></div>
      <div class="form-grid-2">
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('exams.type_col')) ?></label>
          <select name="exam_type">
            <option value="TYT" <?= $exam['exam_type'] === 'TYT' ? 'selected' : '' ?>>TYT</option>
            <option value="AYT" <?= $exam['exam_type'] === 'AYT' ? 'selected' : '' ?>>AYT</option>
          </select>
        </div>
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('exams.duration')) ?> (dk)</label>
          <input type="number" name="duration_minutes" value="<?= (int)$exam['duration_minutes'] ?>" min="5" max="300">
        </div>
      </div>
      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('exams.ayt_field')) ?></label>
        <select name="ayt_field">
          <?php foreach (['GENEL', 'SAY', 'EA', 'SOZ'] as $f): ?>
            <option value="<?= $f ?>" <?= $exam['ayt_field'] === $f ? 'selected' : '' ?>><?= $f ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label><?= Helpers::e(Helpers::t('common.description')) ?></label><textarea name="description" rows="2"><?= Helpers::e($exam['description']) ?></textarea></div>
      <div class="switch-group-box">
        <?= Helpers::switchHtml('penalty_rule', (int)$exam['penalty_rule'] === 1, Helpers::t('exams.penalty_on'), 'sw_m_pen') ?>
        <?= Helpers::switchHtml('show_solutions', (int)$exam['show_solutions'] === 1, Helpers::t('exams.show_solutions'), 'sw_m_sol') ?>
        <?= Helpers::switchHtml('is_active', (int)$exam['is_active'] === 1, Helpers::t('exams.publish_switch'), 'sw_m_act') ?>
      </div>
      <button type="submit" class="btn btn-primary btn-sm"><?= Helpers::e(Helpers::t('common.update')) ?></button>
    </form>
  </section>
</div>
