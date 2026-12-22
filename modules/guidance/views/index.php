<?php
use App\Core\Auth;
use App\Core\Helpers;

$statusBadges = [
    'beklemede'    => 'badge-warning',
    'onaylandi'    => 'badge-info',
    'devam_ediyor' => 'badge-purple',
    'tamamlandi'   => 'badge-success',
    'iptal'        => 'badge-muted',
];
?>
<div class="page-toolbar">
  <div class="muted small"><?= Helpers::e(Helpers::t('guid.subtitle')) ?></div>
  <?php if ($canBook): ?>
    <button type="button" class="btn btn-primary btn-sm" data-modal-open="bookGuidanceModal">
      <?= Helpers::icon('plus', 15) ?> <?= Helpers::e(Helpers::t('guid.book_btn')) ?>
    </button>
  <?php endif; ?>
</div>

<div class="feature-grid">
  <?php foreach ($appointments as $ap): ?>
    <?php
      $aid = (int)$ap['id'];
      $badgeCls = $statusBadges[$ap['status']] ?? 'badge-muted';
      $canJoin = (int)$ap['is_online'] === 1 && in_array($ap['status'], ['onaylandi', 'devam_ediyor', 'beklemede'], true);
    ?>
    <article class="card guidance-card">
      <div class="card-row-between">
        <span class="badge <?= (int)$ap['is_online'] === 1 ? 'badge-primary' : 'badge-muted' ?>">
          <?= (int)$ap['is_online'] === 1 ? Helpers::e(Helpers::t('guid.mode_online')) : Helpers::e(Helpers::t('guid.mode_inperson')) ?>
        </span>
        <span class="badge <?= $badgeCls ?>"><?= Helpers::e(Helpers::t('guid.status_' . $ap['status'])) ?></span>
      </div>

      <h2 style="font-size:1.05rem;margin:10px 0 6px"><?= Helpers::e($ap['topic']) ?></h2>
      <div class="meta-stack">
        <div><strong><?= Helpers::e(Helpers::t('students.col_student')) ?>:</strong> <?= Helpers::e($ap['student_name']) ?> <span class="muted small">(<?= Helpers::e($ap['exam_target']) ?>)</span></div>
        <div><strong><?= Helpers::e(Helpers::t('guid.counselor')) ?>:</strong> <?= Helpers::e($ap['counselor_name']) ?></div>
        <div><strong><?= Helpers::e(Helpers::t('guid.date_time')) ?>:</strong> <?= Helpers::formatDate($ap['appointment_date']) ?> • <?= Helpers::e($ap['time_slot']) ?></div>
      </div>

      <?php if (!empty($ap['student_notes'])): ?>
        <div class="muted small" style="margin-top:8px"><em>"<?= Helpers::e($ap['student_notes']) ?>"</em></div>
      <?php endif; ?>
      <?php if (!empty($ap['counselor_notes'])): ?>
        <div class="exam-solution-box" style="margin-top:8px">
          <strong><?= Helpers::e(Helpers::t('guid.counselor_notes')) ?>:</strong> <?= Helpers::e($ap['counselor_notes']) ?>
        </div>
      <?php endif; ?>

      <div class="meta-line" style="margin-top:12px;flex-wrap:wrap">
        <?php if ($canJoin): ?>
          <a href="<?= Helpers::url('/rehberlik/oturum/' . $aid) ?>" class="btn btn-primary btn-xs">
            <?= Helpers::icon('video', 14) ?> <?= Helpers::e(Helpers::t('guid.join_room')) ?>
          </a>
        <?php endif; ?>

        <?php if ($canManage): ?>
          <div style="display:flex;gap:6px;flex-wrap:wrap">
            <?php if ($ap['status'] === 'beklemede'): ?>
              <form action="<?= Helpers::url('/rehberlik/randevu/' . $aid . '/durum') ?>" method="post">
                <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
                <input type="hidden" name="status" value="onaylandi">
                <button type="submit" class="btn btn-outline btn-xs"><?= Helpers::e(Helpers::t('guid.approve_btn')) ?></button>
              </form>
            <?php endif; ?>
            <?php if ($ap['status'] !== 'tamamlandi'): ?>
              <form action="<?= Helpers::url('/rehberlik/randevu/' . $aid . '/durum') ?>" method="post">
                <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
                <input type="hidden" name="status" value="tamamlandi">
                <button type="submit" class="btn btn-outline btn-xs"><?= Helpers::e(Helpers::t('guid.complete_btn')) ?></button>
              </form>
            <?php endif; ?>
            <?php if ($canDelete): ?>
              <form action="<?= Helpers::url('/rehberlik/randevu/' . $aid . '/sil') ?>" method="post" onsubmit="return confirm('<?= Helpers::e(Helpers::t('common.delete')) ?>?')">
                <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
                <button type="submit" class="btn btn-danger btn-xs"><?= Helpers::e(Helpers::t('common.delete')) ?></button>
              </form>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>

  <?php if (empty($appointments)): ?>
    <div class="empty-state-card card" style="grid-column:1/-1;margin:10px auto">
      <p class="muted"><?= Helpers::e(Helpers::t('guid.empty')) ?></p>
    </div>
  <?php endif; ?>
</div>

<!-- Modal: Book Guidance Appointment (Online or In-Person Switch) -->
<?php if ($canBook): ?>
<div class="modal-backdrop hidden" id="bookGuidanceModal" role="dialog" aria-modal="true">
  <div class="modal-dialog card">
    <div class="modal-header">
      <h2><?= Helpers::e(Helpers::t('guid.book_modal_h')) ?></h2>
      <button type="button" class="icon-btn" data-modal-close>&times;</button>
    </div>
    <form action="<?= Helpers::url('/rehberlik/randevu-al') ?>" method="post" class="form-stack">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">

      <?php if (!$isStudent): ?>
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('students.col_student')) ?> *</label>
          <select name="student_id" required>
            <?php foreach ($students as $st): ?>
              <option value="<?= (int)$st['id'] ?>"><?= Helpers::e($st['first_name'] . ' ' . $st['last_name'] . ' (' . $st['exam_target'] . ')') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php endif; ?>

      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('guid.counselor')) ?> *</label>
        <select name="counselor_id" required>
          <?php foreach ($counselors as $c): ?>
            <option value="<?= (int)$c['id'] ?>"><?= Helpers::e($c['first_name'] . ' ' . $c['last_name'] . ' — ' . ($c['title'] ?: $c['role_name'])) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('guid.topic')) ?> *</label>
        <input type="text" name="topic" required placeholder="<?= Helpers::e(Helpers::t('guid.topic_ph')) ?>">
      </div>

      <div class="form-grid-2">
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('kanban.due_date')) ?> *</label>
          <input type="date" name="appointment_date" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
        </div>
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('guid.time_slot')) ?> *</label>
          <select name="time_slot">
            <option value="10:00">10:00</option>
            <option value="11:30">11:30</option>
            <option value="14:00" selected>14:00</option>
            <option value="15:30">15:30</option>
            <option value="17:00">17:00</option>
            <option value="18:30">18:30</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('guid.student_notes')) ?></label>
        <textarea name="student_notes" rows="2"></textarea>
      </div>

      <div class="form-row-between">
        <?= Helpers::switchHtml('is_online', true, Helpers::t('guid.online_switch'), 'sw_guid_online') ?>
        <button type="submit" class="btn btn-primary btn-sm"><?= Helpers::e(Helpers::t('guid.book_submit')) ?></button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
