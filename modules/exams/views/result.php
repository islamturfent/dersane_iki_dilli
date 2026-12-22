<?php
use App\Core\Helpers;

$isPaper = ($attempt['source'] ?? 'online') === 'paper';
?>
<div class="page-toolbar no-print">
  <a href="<?= Helpers::url('/sinavlar') ?>" class="btn btn-outline btn-sm">&larr; <?= Helpers::e(Helpers::t('exams.back_list')) ?></a>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <?php if (!empty($attempt['booklet_path'])): ?>
      <a href="<?= Helpers::e(Helpers::avatarUrl($attempt['booklet_path'])) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
        <?= Helpers::e(Helpers::t('exams.booklet_open_tab')) ?>
      </a>
    <?php endif; ?>
    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
      <?= Helpers::icon('clipboard', 15) ?> <?= Helpers::e(Helpers::t('exams.print_result')) ?>
    </button>
  </div>
</div>

<!-- Printable ÖSYM Scorecard Document -->
<article class="classic-result-sheet card">
  <header class="classic-result-header">
    <div>
      <div style="display:flex;gap:8px;align-items:center">
        <span class="classic-type-stamp"><?= Helpers::e($attempt['exam_type']) ?></span>
        <span class="badge <?= $isPaper ? 'badge-warning' : 'badge-info' ?>">
          <?= $isPaper ? Helpers::e(Helpers::t('exams.source_paper')) : Helpers::e(Helpers::t('exams.source_online')) ?>
        </span>
      </div>
      <div class="classic-result-doc-label"><?= Helpers::e(Helpers::t('exams.result_doc_title')) ?></div>
      <h2 style="margin-top:4px"><?= Helpers::e($attempt['exam_title']) ?></h2>
    </div>
    <div class="classic-result-student-box">
      <div><strong><?= Helpers::e(Helpers::t('exams.participant')) ?>:</strong> <?= Helpers::e($attempt['participant_name']) ?></div>
      <div><strong><?= Helpers::e(Helpers::t('exams.rank_label')) ?>:</strong> <?= (int)$rank ?> / <?= max(1, (int)$totalParticipants) ?></div>
      <div><strong><?= Helpers::e(Helpers::t('kanban.due_date')) ?>:</strong> <?= Helpers::formatDate($attempt['finished_at']) ?></div>
    </div>
  </header>

  <div class="classic-score-strip">
    <div class="classic-score-box classic-score-primary">
      <span><?= Helpers::e(Helpers::t('exams.score_col')) ?> (<?= Helpers::e($attempt['exam_type']) ?>)</span>
      <strong><?= number_format((float)$attempt['estimated_score'], 2, ',', '.') ?></strong>
    </div>
    <div class="classic-score-box">
      <span><?= Helpers::e(Helpers::t('exams.net_col')) ?></span>
      <strong><?= number_format((float)$attempt['total_net'], 2, ',', '.') ?></strong>
    </div>
    <div class="classic-score-box">
      <span><?= Helpers::e(Helpers::t('exams.correct')) ?></span>
      <strong class="text-success"><?= (int)$attempt['correct_count'] ?></strong>
    </div>
    <div class="classic-score-box">
      <span><?= Helpers::e(Helpers::t('exams.wrong')) ?></span>
      <strong style="color:#dc2626"><?= (int)$attempt['wrong_count'] ?></strong>
    </div>
    <div class="classic-score-box">
      <span><?= Helpers::e(Helpers::t('exams.blank')) ?></span>
      <strong class="muted"><?= (int)$attempt['blank_count'] ?></strong>
    </div>
  </div>

  <?php if (!empty($aytScores)): ?>
  <div class="classic-ayt-scores">
    <div><span>AYT SAY</span><strong><?= number_format($aytScores['SAY'], 2, ',', '.') ?></strong></div>
    <div><span>AYT EA</span><strong><?= number_format($aytScores['EA'], 2, ',', '.') ?></strong></div>
    <div><span>AYT SÖZ</span><strong><?= number_format($aytScores['SOZ'], 2, ',', '.') ?></strong></div>
  </div>
  <?php endif; ?>

  <h3 class="classic-sub-heading"><?= Helpers::e(Helpers::t('exams.section_analysis')) ?></h3>
  <div class="table-wrap">
    <table class="data-table classic-result-table">
      <thead>
        <tr>
          <th><?= Helpers::e(Helpers::t('exams.section_label')) ?></th>
          <th><?= Helpers::e(Helpers::t('exams.correct')) ?></th>
          <th><?= Helpers::e(Helpers::t('exams.wrong')) ?></th>
          <th><?= Helpers::e(Helpers::t('exams.blank')) ?></th>
          <th><?= Helpers::e(Helpers::t('exams.net_col')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($sections as $code => $sec): ?>
          <?php if (!isset($sectionSummary[$code])) continue; ?>
          <?php $st = $sectionSummary[$code]; ?>
          <tr>
            <td><strong><?= Helpers::e($sec['label']) ?></strong></td>
            <td class="text-success"><strong><?= (int)$st['correct'] ?></strong></td>
            <td style="color:#dc2626"><strong><?= (int)$st['wrong'] ?></strong></td>
            <td class="muted"><?= (int)$st['blank'] ?></td>
            <td><strong><?= number_format((float)$st['net'], 2, ',', '.') ?></strong></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</article>

<!-- Compact Optical Answer Key Comparison Grid (for Online Attempts) -->
<?php if (!$isPaper && (int)$attempt['show_solutions'] === 1 && !empty($questions)): ?>
<section class="card" style="margin-top:20px">
  <h2 style="margin-bottom:14px"><?= Helpers::e(Helpers::t('exams.answer_key_review')) ?></h2>
  <div class="optical-review-grid">
    <?php foreach ($questions as $idx => $q): ?>
      <?php
        $qid = (int)$q['id'];
        $sel = $answersMap[$qid] ?? null;
        $cor = $q['correct_option'];
        $state = ($sel === null || $sel === '') ? 'blank' : ($sel === $cor ? 'correct' : 'wrong');
      ?>
      <div class="optical-review-chip rev-<?= $state ?>">
        <span class="or-no"><?= $idx + 1 ?>.</span>
        <span class="or-ans">
          <?= $state === 'blank' ? '—' : Helpers::e($sel) ?>
          <small>/ <?= Helpers::e($cor) ?></small>
        </span>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
