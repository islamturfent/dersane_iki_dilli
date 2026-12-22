<?php
use App\Core\Auth;
use App\Core\Helpers;

$examsJson = array_map(static fn($e) => [
    'id'           => (int)$e['id'],
    'exam_type'    => $e['exam_type'],
    'penalty_rule' => (int)$e['penalty_rule'],
], $exams);
?>
<div class="page-toolbar">
  <div class="exam-filter-tabs">
    <a href="<?= Helpers::url('/sinavlar') ?>" class="btn btn-sm <?= $typeFilter === '' ? 'btn-primary' : 'btn-outline' ?>"><?= Helpers::e(Helpers::t('common.all')) ?></a>
    <a href="<?= Helpers::url('/sinavlar?type=TYT') ?>" class="btn btn-sm <?= $typeFilter === 'TYT' ? 'btn-primary' : 'btn-outline' ?>">TYT (165 dk)</a>
    <a href="<?= Helpers::url('/sinavlar?type=AYT') ?>" class="btn btn-sm <?= $typeFilter === 'AYT' ? 'btn-primary' : 'btn-outline' ?>">AYT (180 dk)</a>
  </div>

  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <?php if ($canCreate && !empty($exams)): ?>
      <button type="button" class="btn btn-outline btn-sm" data-modal-open="paperResultModal">
        <?= Helpers::icon('edit', 15) ?> <?= Helpers::e(Helpers::t('exams.paper_entry_btn')) ?>
      </button>
    <?php endif; ?>
    <?php if ($canCreate): ?>
      <button type="button" class="btn btn-primary btn-sm" data-modal-open="newExamModal">
        <?= Helpers::icon('plus', 15) ?> <?= Helpers::e(Helpers::t('exams.new_btn')) ?>
      </button>
    <?php endif; ?>
  </div>
</div>

<div class="feature-grid">
  <?php foreach ($exams as $ex): ?>
    <?php
      $isAyt = $ex['exam_type'] === 'AYT';
      $hasBooklet = !empty($ex['booklet_path']);
    ?>
    <article class="card exam-card">
      <div class="card-row-between">
        <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
          <span class="badge <?= $isAyt ? 'badge-purple' : 'badge-primary' ?>"><?= Helpers::e($ex['exam_type']) ?></span>
          <?php if ($hasBooklet): ?>
            <span class="badge badge-success">
              <?= $ex['booklet_type'] === 'pdf' ? Helpers::e(Helpers::t('exams.booklet_ready')) : Helpers::e(Helpers::t('exams.booklet_img_ready')) ?>
            </span>
          <?php else: ?>
            <span class="badge badge-muted"><?= Helpers::e(Helpers::t('exams.booklet_missing')) ?></span>
          <?php endif; ?>
        </div>
        <span class="badge <?= (int)$ex['is_active'] === 1 ? 'badge-info' : 'badge-muted' ?>">
          <?= (int)$ex['is_active'] === 1 ? Helpers::e(Helpers::t('common.active')) : Helpers::e(Helpers::t('common.passive')) ?>
        </span>
      </div>

      <h2 style="font-size:1.06rem;margin:10px 0 6px"><?= Helpers::e($ex['title']) ?></h2>
      <p class="muted small" style="margin-bottom:12px"><?= Helpers::e($ex['description'] ?: '—') ?></p>

      <div class="meta-stack">
        <div><strong><?= Helpers::e(Helpers::t('exams.duration')) ?>:</strong> <?= (int)$ex['duration_minutes'] ?> <?= Helpers::e(Helpers::t('exams.minutes_unit')) ?> • <strong><?= Helpers::e(Helpers::t('exams.questions')) ?>:</strong> <?= (int)$ex['question_count'] ?></div>
        <div><strong><?= Helpers::e(Helpers::t('exams.attempts')) ?>:</strong> <?= (int)$ex['attempt_count'] ?> • <strong><?= Helpers::e(Helpers::t('exams.penalty_label')) ?>:</strong> <?= (int)$ex['penalty_rule'] === 1 ? '4Y = 1D' : '0' ?></div>
      </div>

      <div class="meta-line" style="margin-top:14px">
        <?php if ((int)$ex['is_active'] === 1 && (int)$ex['question_count'] > 0): ?>
          <button type="button" class="btn btn-primary btn-sm" data-modal-open="startExamModal_<?= (int)$ex['id'] ?>">
            <?= Helpers::e(Helpers::t('exams.start_btn')) ?>
          </button>
        <?php else: ?>
          <span class="muted small"><?= Helpers::e(Helpers::t('exams.no_questions')) ?></span>
        <?php endif; ?>

        <?php if ($canEdit): ?>
          <a href="<?= Helpers::url('/sinavlar/' . $ex['slug'] . '/yonet') ?>" class="btn btn-outline btn-xs"><?= Helpers::e(Helpers::t('exams.manage_btn')) ?></a>
        <?php endif; ?>
      </div>
    </article>

    <!-- Start Online PDF + Optical Exam Modal -->
    <div class="modal-backdrop hidden" id="startExamModal_<?= (int)$ex['id'] ?>" role="dialog" aria-modal="true">
      <div class="modal-dialog card">
        <div class="modal-header">
          <h2><?= Helpers::e($ex['title']) ?></h2>
          <button type="button" class="icon-btn" data-modal-close>&times;</button>
        </div>
        <form action="<?= Helpers::url('/sinavlar/' . $ex['slug'] . '/baslat') ?>" method="post" class="form-stack">
          <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
          <div class="exam-info-banner">
            <div><strong><?= Helpers::e($ex['exam_type']) ?></strong> • <?= (int)$ex['question_count'] ?> <?= Helpers::e(Helpers::t('exams.questions')) ?> • <?= (int)$ex['duration_minutes'] ?> <?= Helpers::e(Helpers::t('exams.minutes_unit')) ?></div>
            <div class="muted small"><?= (int)$ex['penalty_rule'] === 1 ? Helpers::e(Helpers::t('exams.penalty_on')) : Helpers::e(Helpers::t('exams.penalty_off')) ?></div>
            <?php if (!empty($isStudent)): ?>
              <div style="margin-top:8px;padding-top:8px;border-top:1px solid rgba(0,121,191,0.18)">
                <strong><?= Helpers::e(Helpers::t('exams.participant')) ?>:</strong> <?= Helpers::e($studentDisplayName) ?>
              </div>
            <?php endif; ?>
          </div>
          <?php if (empty($isStudent)): ?>
            <div class="form-group">
              <label><?= Helpers::e(Helpers::t('exams.select_student')) ?></label>
              <select name="student_id">
                <option value=""><?= Helpers::e(Helpers::t('exams.self_attempt')) ?></option>
                <?php foreach ($students as $stu): ?>
                  <option value="<?= (int)$stu['id'] ?>"><?= Helpers::e($stu['first_name'] . ' ' . $stu['last_name'] . ' (' . $stu['exam_target'] . ')') ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label><?= Helpers::e(Helpers::t('exams.participant_opt')) ?></label>
              <input type="text" name="participant_name" placeholder="<?= Helpers::e(Helpers::t('exams.participant_ph')) ?>">
            </div>
          <?php endif; ?>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline" data-modal-close><?= Helpers::e(Helpers::t('common.cancel')) ?></button>
            <button type="submit" class="btn btn-primary"><?= Helpers::e(Helpers::t('exams.begin_now')) ?></button>
          </div>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php if (!empty($recentAttempts)): ?>
<section class="card" style="margin-top:24px">
  <div class="card-header">
    <h2><?= Helpers::e(Helpers::t('exams.recent_results')) ?></h2>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th><?= Helpers::e(Helpers::t('exams.participant')) ?></th>
          <th><?= Helpers::e(Helpers::t('exams.exam_col')) ?></th>
          <th><?= Helpers::e(Helpers::t('exams.source_col')) ?></th>
          <th><?= Helpers::e(Helpers::t('exams.d_y_b')) ?></th>
          <th><?= Helpers::e(Helpers::t('exams.net_col')) ?></th>
          <th><?= Helpers::e(Helpers::t('exams.score_col')) ?></th>
          <th class="text-right"><?= Helpers::e(Helpers::t('common.actions')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recentAttempts as $att): ?>
          <?php $isPaper = ($att['source'] ?? 'online') === 'paper'; ?>
          <tr>
            <td><strong><?= Helpers::e($att['participant_name']) ?></strong></td>
            <td>
              <span class="badge <?= $att['exam_type'] === 'AYT' ? 'badge-purple' : 'badge-primary' ?>" style="margin-right:4px"><?= Helpers::e($att['exam_type']) ?></span>
              <?= Helpers::e($att['exam_title']) ?>
            </td>
            <td>
              <span class="badge <?= $isPaper ? 'badge-warning' : 'badge-info' ?>">
                <?= $isPaper ? Helpers::e(Helpers::t('exams.source_paper')) : Helpers::e(Helpers::t('exams.source_online')) ?>
              </span>
            </td>
            <td>
              <span class="text-success"><?= (int)$att['correct_count'] ?>D</span> /
              <span style="color:#dc2626"><?= (int)$att['wrong_count'] ?>Y</span> /
              <span class="muted"><?= (int)$att['blank_count'] ?>B</span>
            </td>
            <td><strong><?= number_format((float)$att['total_net'], 2, ',', '.') ?></strong></td>
            <td><span class="badge badge-success"><?= number_format((float)$att['estimated_score'], 2, ',', '.') ?></span></td>
            <td class="text-right">
              <a href="<?= Helpers::url('/sinavlar/sonuc/' . (int)$att['id']) ?>" class="btn btn-outline btn-xs"><?= Helpers::e(Helpers::t('exams.view_scorecard')) ?></a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif; ?>

<!-- Modal: Create New Exam + Upload PDF/Image Booklet -->
<?php if ($canCreate): ?>
<div class="modal-backdrop hidden" id="newExamModal" role="dialog" aria-modal="true">
  <div class="modal-dialog card">
    <div class="modal-header">
      <h2><?= Helpers::e(Helpers::t('exams.modal_new')) ?></h2>
      <button type="button" class="icon-btn" data-modal-close>&times;</button>
    </div>
    <form action="<?= Helpers::url('/sinavlar/kaydet') ?>" method="post" enctype="multipart/form-data" class="form-stack">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('exams.title_label')) ?> *</label>
        <input type="text" name="title" required placeholder="Örn: TYT Kurumsal Deneme #2">
      </div>
      <div class="form-grid-3">
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('exams.type_col')) ?></label>
          <select name="exam_type" id="newExamTypeSelect">
            <option value="TYT">TYT</option>
            <option value="AYT">AYT</option>
          </select>
        </div>
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('exams.ayt_field')) ?></label>
          <select name="ayt_field">
            <option value="GENEL">GENEL</option>
            <option value="SAY">SAY</option>
            <option value="EA">EA</option>
            <option value="SOZ">SÖZ</option>
          </select>
        </div>
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('exams.duration')) ?> (dk)</label>
          <input type="number" name="duration_minutes" id="newExamDurationInput" value="165" min="5" max="300" required>
        </div>
      </div>
      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('exams.booklet_label')) ?></label>
        <input type="file" name="booklet" accept="application/pdf,image/png,image/jpeg,image/webp,.pdf">
        <span class="muted small"><?= Helpers::e(Helpers::t('exams.booklet_hint')) ?></span>
      </div>
      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('common.description')) ?></label>
        <textarea name="description" rows="2"></textarea>
      </div>
      <div class="switch-group-box">
        <?= Helpers::switchHtml('penalty_rule', true, Helpers::t('exams.penalty_on'), 'sw_ex_pen') ?>
        <?= Helpers::switchHtml('show_solutions', true, Helpers::t('exams.show_solutions'), 'sw_ex_sol') ?>
        <?= Helpers::switchHtml('is_active', true, Helpers::t('exams.publish_switch'), 'sw_ex_act') ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close><?= Helpers::e(Helpers::t('common.cancel')) ?></button>
        <button type="submit" class="btn btn-primary"><?= Helpers::e(Helpers::t('common.create')) ?></button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Enter Printed (Paper) Exam Results (D/Y/Net -> Instant Scorecard) -->
<div class="modal-backdrop hidden" id="paperResultModal" role="dialog" aria-modal="true">
  <div class="modal-dialog modal-lg card">
    <div class="modal-header">
      <h2><?= Helpers::e(Helpers::t('exams.paper_modal_h')) ?></h2>
      <button type="button" class="icon-btn" data-modal-close>&times;</button>
    </div>
    <form action="<?= Helpers::url('/sinavlar/basili-sonuc') ?>" method="post" class="form-stack" id="paperResultForm"
          data-exams='<?= Helpers::e(json_encode($examsJson)) ?>'>
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">

      <div class="form-grid-2">
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('exams.exam_col')) ?> *</label>
          <select name="exam_id" id="paperExamSelect" required>
            <?php foreach ($exams as $ex): ?>
              <option value="<?= (int)$ex['id'] ?>" data-type="<?= Helpers::e($ex['exam_type']) ?>" data-penalty="<?= (int)$ex['penalty_rule'] ?>">
                [<?= Helpers::e($ex['exam_type']) ?>] <?= Helpers::e($ex['title']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('students.col_student')) ?></label>
          <select name="student_id">
            <option value=""><?= Helpers::e(Helpers::t('common.none_selected')) ?></option>
            <?php foreach ($students as $stu): ?>
              <option value="<?= (int)$stu['id'] ?>"><?= Helpers::e($stu['first_name'] . ' ' . $stu['last_name'] . ' (' . $stu['exam_target'] . ')') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('exams.participant_opt')) ?></label>
        <input type="text" name="participant_name" placeholder="<?= Helpers::e(Helpers::t('exams.participant_ph')) ?>">
      </div>

      <!-- TYT Section Inputs -->
      <div class="paper-sec-group" id="paperSecTYT">
        <div class="table-wrap">
          <table class="data-table compact-table">
            <thead>
              <tr>
                <th>TYT <?= Helpers::e(Helpers::t('exams.section_label')) ?></th>
                <th style="width:95px"><?= Helpers::e(Helpers::t('exams.correct')) ?></th>
                <th style="width:95px"><?= Helpers::e(Helpers::t('exams.wrong')) ?></th>
                <th style="width:80px"><?= Helpers::e(Helpers::t('exams.blank')) ?></th>
                <th style="width:90px"><?= Helpers::e(Helpers::t('exams.net_col')) ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($tytSections as $code => $meta): ?>
                <tr class="paper-calc-row" data-max="<?= (int)$meta['std_count'] ?>">
                  <td><strong><?= Helpers::e($meta['label']) ?></strong> <span class="muted small">(<?= (int)$meta['std_count'] ?>)</span></td>
                  <td><input type="number" name="sec_correct[<?= $code ?>]" class="paper-in-c" min="0" max="<?= (int)$meta['std_count'] ?>" value="0"></td>
                  <td><input type="number" name="sec_wrong[<?= $code ?>]" class="paper-in-w" min="0" max="<?= (int)$meta['std_count'] ?>" value="0"></td>
                  <td class="paper-out-b muted"><?= (int)$meta['std_count'] ?></td>
                  <td class="paper-out-n"><strong>0,00</strong></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- AYT Section Inputs -->
      <div class="paper-sec-group hidden" id="paperSecAYT">
        <div class="table-wrap">
          <table class="data-table compact-table">
            <thead>
              <tr>
                <th>AYT <?= Helpers::e(Helpers::t('exams.section_label')) ?></th>
                <th style="width:95px"><?= Helpers::e(Helpers::t('exams.correct')) ?></th>
                <th style="width:95px"><?= Helpers::e(Helpers::t('exams.wrong')) ?></th>
                <th style="width:80px"><?= Helpers::e(Helpers::t('exams.blank')) ?></th>
                <th style="width:90px"><?= Helpers::e(Helpers::t('exams.net_col')) ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($aytSections as $code => $meta): ?>
                <tr class="paper-calc-row" data-max="<?= (int)$meta['std_count'] ?>">
                  <td><strong><?= Helpers::e($meta['label']) ?></strong> <span class="muted small">(<?= (int)$meta['std_count'] ?>)</span></td>
                  <td><input type="number" name="sec_correct[<?= $code ?>]" class="paper-in-c" min="0" max="<?= (int)$meta['std_count'] ?>" value="0" disabled></td>
                  <td><input type="number" name="sec_wrong[<?= $code ?>]" class="paper-in-w" min="0" max="<?= (int)$meta['std_count'] ?>" value="0" disabled></td>
                  <td class="paper-out-b muted"><?= (int)$meta['std_count'] ?></td>
                  <td class="paper-out-n"><strong>0,00</strong></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="exam-info-banner card-row-between">
        <span><?= Helpers::e(Helpers::t('exams.live_net_preview')) ?></span>
        <strong id="paperLiveSummary">0,00 Net • 100,00 Puan</strong>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close><?= Helpers::e(Helpers::t('common.cancel')) ?></button>
        <button type="submit" class="btn btn-primary"><?= Helpers::e(Helpers::t('common.save')) ?></button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
