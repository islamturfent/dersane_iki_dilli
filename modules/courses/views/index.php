<?php
use App\Core\Auth;
use App\Core\Helpers;
?>
<div class="page-toolbar">
  <div class="muted"><?= Helpers::e(Helpers::t('courses.count_info', ['count' => count($courses)])) ?></div>
  <?php if ($canCreate): ?>
    <button type="button" class="btn btn-primary btn-sm" data-modal-open="newCourseModal">
      <?= Helpers::icon('plus', 15) ?> <?= Helpers::e(Helpers::t('courses.new_btn')) ?>
    </button>
  <?php endif; ?>
</div>

<div class="feature-grid">
  <?php foreach ($courses as $c): ?>
    <article class="card course-card">
      <div class="card-row-between">
        <span class="badge badge-primary"><?= Helpers::e($c['exam_type']) ?></span>
        <span class="badge <?= (int)$c['is_active'] === 1 ? 'badge-success' : 'badge-muted' ?>">
          <?= (int)$c['is_active'] === 1 ? Helpers::e(Helpers::t('common.active')) : Helpers::e(Helpers::t('common.passive')) ?>
        </span>
      </div>
      <h2 style="font-size:1.1rem;margin:10px 0 6px"><?= Helpers::e($c['title']) ?></h2>
      <p class="muted small"><?= Helpers::e($c['description'] ?: Helpers::t('courses.no_desc')) ?></p>
      <div class="meta-stack">
        <div><strong><?= Helpers::e(Helpers::t('courses.teacher')) ?>:</strong> <?= Helpers::e($c['teacher_name'] ?: Helpers::t('common.unassigned')) ?></div>
        <div><strong><?= Helpers::e(Helpers::t('courses.schedule')) ?>:</strong> <?= Helpers::e($c['schedule_text'] ?: '—') ?></div>
        <div><strong><?= Helpers::e(Helpers::t('courses.room')) ?>:</strong> <?= Helpers::e($c['room'] ?: '—') ?> • <strong><?= Helpers::e(Helpers::t('courses.capacity')) ?>:</strong> <?= (int)$c['enrolled_count'] ?>/<?= (int)$c['capacity'] ?></div>
      </div>
      <div class="meta-line" style="margin-top:12px">
        <strong><?= Helpers::formatMoney($c['tuition_fee']) ?></strong>
        <div style="display:flex;gap:6px">
          <?php if ($canEdit): ?>
            <button type="button" class="btn btn-outline btn-xs" data-modal-open="editCourseModal_<?= (int)$c['id'] ?>"><?= Helpers::e(Helpers::t('common.edit')) ?></button>
          <?php endif; ?>
          <?php if ($canDelete): ?>
            <form action="<?= Helpers::url('/dersler/' . (int)$c['id'] . '/sil') ?>" method="post" onsubmit="return confirm('<?= Helpers::e(Helpers::t('common.delete')) ?>?')">
              <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
              <button type="submit" class="btn btn-danger btn-xs"><?= Helpers::e(Helpers::t('common.delete')) ?></button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </article>

    <?php if ($canEdit): ?>
    <div class="modal-backdrop hidden" id="editCourseModal_<?= (int)$c['id'] ?>" role="dialog" aria-modal="true">
      <div class="modal-dialog card">
        <div class="modal-header">
          <h2><?= Helpers::e(Helpers::t('courses.modal_edit')) ?></h2>
          <button type="button" class="icon-btn" data-modal-close>&times;</button>
        </div>
        <form action="<?= Helpers::url('/dersler/' . (int)$c['id'] . '/guncelle') ?>" method="post" class="form-stack">
          <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
          <div class="form-group"><label><?= Helpers::e(Helpers::t('courses.name_label')) ?></label><input type="text" name="title" value="<?= Helpers::e($c['title']) ?>" required></div>
          <div class="form-grid-2">
            <div class="form-group"><label><?= Helpers::e(Helpers::t('courses.exam_type')) ?></label><input type="text" name="exam_type" value="<?= Helpers::e($c['exam_type']) ?>"></div>
            <div class="form-group">
              <label><?= Helpers::e(Helpers::t('courses.teacher')) ?></label>
              <select name="teacher_id">
                <option value=""><?= Helpers::e(Helpers::t('common.none_selected')) ?></option>
                <?php foreach ($teachers as $t): ?>
                  <option value="<?= (int)$t['id'] ?>" <?= (int)$c['teacher_id'] === (int)$t['id'] ? 'selected' : '' ?>><?= Helpers::e($t['first_name'] . ' ' . $t['last_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group"><label><?= Helpers::e(Helpers::t('courses.room')) ?></label><input type="text" name="room" value="<?= Helpers::e($c['room']) ?>"></div>
            <div class="form-group"><label><?= Helpers::e(Helpers::t('courses.capacity')) ?></label><input type="number" name="capacity" value="<?= (int)$c['capacity'] ?>" min="1"></div>
          </div>
          <div class="form-grid-2">
            <div class="form-group"><label><?= Helpers::e(Helpers::t('courses.schedule')) ?></label><input type="text" name="schedule_text" value="<?= Helpers::e($c['schedule_text']) ?>"></div>
            <div class="form-group"><label><?= Helpers::e(Helpers::t('courses.fee')) ?></label><input type="number" step="0.01" name="tuition_fee" value="<?= Helpers::e((string)$c['tuition_fee']) ?>"></div>
          </div>
          <div class="form-group"><label><?= Helpers::e(Helpers::t('common.description')) ?></label><textarea name="description" rows="2"><?= Helpers::e($c['description']) ?></textarea></div>
          <div class="form-row-between">
            <?= Helpers::switchHtml('is_active', (int)$c['is_active'] === 1, Helpers::t('courses.active_switch'), 'sw_crs_act_' . (int)$c['id']) ?>
            <button type="submit" class="btn btn-primary btn-sm"><?= Helpers::e(Helpers::t('common.update')) ?></button>
          </div>
        </form>
      </div>
    </div>
    <?php endif; ?>
  <?php endforeach; ?>
</div>

<?php if ($canCreate): ?>
<div class="modal-backdrop hidden" id="newCourseModal" role="dialog" aria-modal="true">
  <div class="modal-dialog card">
    <div class="modal-header">
      <h2><?= Helpers::e(Helpers::t('courses.modal_new')) ?></h2>
      <button type="button" class="icon-btn" data-modal-close>&times;</button>
    </div>
    <form action="<?= Helpers::url('/dersler/kaydet') ?>" method="post" class="form-stack">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
      <div class="form-group"><label><?= Helpers::e(Helpers::t('courses.name_label')) ?> *</label><input type="text" name="title" required></div>
      <div class="form-grid-2">
        <div class="form-group"><label><?= Helpers::e(Helpers::t('courses.exam_type')) ?></label><input type="text" name="exam_type" value="YKS"></div>
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('courses.teacher')) ?></label>
          <select name="teacher_id">
            <option value=""><?= Helpers::e(Helpers::t('common.none_selected')) ?></option>
            <?php foreach ($teachers as $t): ?>
              <option value="<?= (int)$t['id'] ?>"><?= Helpers::e($t['first_name'] . ' ' . $t['last_name'] . ' (' . $t['role_name'] . ')') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('courses.room')) ?></label><input type="text" name="room"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('courses.capacity')) ?></label><input type="number" name="capacity" value="16" min="1"></div>
      </div>
      <div class="form-grid-2">
        <div class="form-group"><label><?= Helpers::e(Helpers::t('courses.schedule')) ?></label><input type="text" name="schedule_text"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('courses.fee')) ?></label><input type="number" step="0.01" name="tuition_fee" value="32000"></div>
      </div>
      <div class="form-group"><label><?= Helpers::e(Helpers::t('common.description')) ?></label><textarea name="description" rows="2"></textarea></div>
      <div class="form-row-between">
        <?= Helpers::switchHtml('is_active', true, Helpers::t('courses.active_switch'), 'sw_new_crs_act') ?>
        <button type="submit" class="btn btn-primary btn-sm"><?= Helpers::e(Helpers::t('common.create')) ?></button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
