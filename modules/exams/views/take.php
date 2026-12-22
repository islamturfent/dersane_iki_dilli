<?php
use App\Core\Auth;
use App\Core\Helpers;

$attemptId = (int)$attempt['id'];
$totalQ = count($questions);
$bookletUrl = !empty($attempt['booklet_path']) ? Helpers::avatarUrl($attempt['booklet_path']) : '';
$bookletType = $attempt['booklet_type'] ?? 'none';

$grouped = [];
$globalNo = 0;
foreach ($questions as $q) {
    $globalNo++;
    $q['_num'] = $globalNo;
    $grouped[$q['section_code']][] = $q;
}
?>
<div class="pdf-exam-workspace" id="examRunner"
     data-attempt-id="<?= $attemptId ?>"
     data-remaining-sec="<?= (int)$remainingSec ?>">

  <!-- Ultra-Slim Top Exam Bar: Back + Timer + Coded Count + Finish -->
  <div class="pdf-exam-bar">
    <div class="classic-topbar-left">
      <a href="<?= Helpers::url('/sinavlar') ?>" class="btn btn-outline btn-xs" title="<?= Helpers::e(Helpers::t('exams.back_list')) ?>">&larr;</a>
      <span class="classic-type-stamp"><?= Helpers::e($attempt['exam_type']) ?></span>
      <div class="classic-topbar-info">
        <strong><?= Helpers::e($attempt['exam_title']) ?></strong>
        <span class="muted small">
          <?= Helpers::e($attempt['participant_name']) ?> •
          <?= Helpers::e(Helpers::t('exams.coded_count')) ?>: <strong id="examProgressText">0 / <?= $totalQ ?></strong>
        </span>
      </div>
    </div>

    <div class="classic-topbar-right">
      <?php if ($bookletUrl !== ''): ?>
        <a href="<?= Helpers::e($bookletUrl) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-xs">
          <?= Helpers::e(Helpers::t('exams.booklet_open_tab')) ?>
        </a>
      <?php endif; ?>
      <div class="exam-timer-pill" id="examTimerDisplay" aria-live="polite">--:--</div>
      <form action="<?= Helpers::url('/sinavlar/oturum/' . $attemptId . '/bitir') ?>" method="post" id="examFinishForm">
        <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
        <button type="submit" class="btn btn-primary btn-sm" id="examFinishBtn"><?= Helpers::e(Helpers::t('exams.finish_btn')) ?></button>
      </form>
    </div>
  </div>

  <!-- Mobile View Switcher: Booklet (PDF) | Optical Sheet -->
  <div class="pdf-mobile-tabs" id="pdfMobileTabs">
    <button type="button" class="pdf-mob-tab active" data-pdf-pane="booklet"><?= Helpers::e(Helpers::t('exams.tab_booklet')) ?></button>
    <button type="button" class="pdf-mob-tab" data-pdf-pane="optical">
      <?= Helpers::e(Helpers::t('exams.tab_optical')) ?> (<span id="examProgressMobile">0/<?= $totalQ ?></span>)
    </button>
  </div>

  <!-- Split View: Left = PDF / Image Booklet Viewer, Right = Classic Optical Answer Sheet -->
  <div class="pdf-exam-split">
    <section class="pdf-booklet-pane active" id="paneBooklet">
      <?php if ($bookletUrl !== '' && $bookletType === 'pdf'): ?>
        <iframe src="<?= Helpers::e($bookletUrl) ?>#view=FitH&toolbar=1&navpanes=0"
                class="pdf-booklet-frame"
                title="<?= Helpers::e($attempt['exam_title']) ?>"></iframe>
      <?php elseif ($bookletUrl !== '' && $bookletType === 'image'): ?>
        <div class="image-booklet-scroll">
          <img src="<?= Helpers::e($bookletUrl) ?>" alt="<?= Helpers::e($attempt['exam_title']) ?>" class="image-booklet-img">
        </div>
      <?php else: ?>
        <div class="empty-state-card card" style="margin:24px auto">
          <h3><?= Helpers::e(Helpers::t('exams.booklet_missing')) ?></h3>
          <p class="muted small"><?= Helpers::e(Helpers::t('exams.instructions')) ?></p>
        </div>
      <?php endif; ?>
    </section>

    <aside class="pdf-optical-pane" id="paneOptical" aria-label="<?= Helpers::e(Helpers::t('exams.optical_form_h')) ?>">
      <div class="classic-optical-card">
        <div class="classic-optical-head">
          <div>
            <div class="classic-optical-title"><?= Helpers::e(Helpers::t('exams.optical_form_h')) ?></div>
            <div class="classic-optical-sub"><?= Helpers::e($attempt['participant_name']) ?> • <?= Helpers::e($attempt['exam_type']) ?></div>
          </div>
          <span class="badge badge-info" id="examProgressBadge">0 / <?= $totalQ ?></span>
        </div>

        <div class="classic-optical-cols-head">
          <span>#</span>
          <span>A</span><span>B</span><span>C</span><span>D</span><span>E</span>
        </div>

        <div class="pdf-optical-rows" id="opticalGrid">
          <?php foreach ($grouped as $secCode => $secQuestions): ?>
            <?php $secMeta = $sections[$secCode] ?? ['label' => $secCode, 'color' => '#0f172a']; ?>
            <div class="classic-optical-sec-label">
              <span class="dot" style="background:<?= Helpers::e($secMeta['color']) ?>;margin-right:5px"></span>
              <?= Helpers::e($secMeta['label']) ?>
            </div>
            <?php foreach ($secQuestions as $q): ?>
              <?php
                $qid = (int)$q['id'];
                $num = (int)$q['_num'];
                $sel = $answersMap[$qid]['selected_option'] ?? '';
              ?>
              <div class="classic-optical-row <?= $sel ? 'answered' : '' ?>" data-optical-row="<?= $qid ?>">
                <span class="classic-optical-qno-static"><?= $num ?>.</span>
                <?php foreach (['A', 'B', 'C', 'D', 'E'] as $letter): ?>
                  <button type="button"
                          class="classic-bubble <?= $sel === $letter ? 'filled' : '' ?>"
                          data-choose-opt="<?= $letter ?>"
                          data-question-id="<?= $qid ?>"
                          aria-label="<?= $num ?> <?= $letter ?>"
                          aria-pressed="<?= $sel === $letter ? 'true' : 'false' ?>">
                    <?= $letter ?>
                  </button>
                <?php endforeach; ?>
              </div>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </div>

        <div class="pdf-optical-footer">
          <button type="button" class="btn btn-primary btn-block btn-sm" id="examFinishBottomBtn">
            <?= Helpers::e(Helpers::t('exams.finish_submit')) ?>
          </button>
        </div>
      </div>
    </aside>
  </div>
</div>
