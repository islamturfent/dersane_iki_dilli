<?php
use App\Core\Auth;
use App\Core\Helpers;
use App\Core\ModuleManager;

$recTypes = [
    'etut'          => [Helpers::t('portal.rec_etut'), 'badge-purple', 'rec-accent-purple'],
    'sinav'         => [Helpers::t('portal.rec_sinav'), 'badge-primary', 'rec-accent-primary'],
    'kaynak'        => [Helpers::t('portal.rec_kaynak'), 'badge-info', 'rec-accent-info'],
    'calisma_plani' => [Helpers::t('portal.rec_plan'), 'badge-warning', 'rec-accent-warning'],
    'duyuru'        => [Helpers::t('portal.rec_duyuru'), 'badge-success', 'rec-accent-success'],
];
$statusLabels = [
    'aday'      => Helpers::t('status.aday'),
    'gorusmede' => Helpers::t('status.gorusmede'),
    'deneme'    => Helpers::t('status.deneme'),
    'kayitli'   => Helpers::t('status.kayitli'),
    'pasif'     => Helpers::t('status.pasif'),
];

$totalRecs = count($recommendations);
$doneRecs = count(array_filter($recommendations, static fn($r) => (int)$r['is_completed'] === 1));
$pendingRecs = $totalRecs - $doneRecs;
$recProgressPct = $totalRecs > 0 ? (int)round(($doneRecs / $totalRecs) * 100) : 0;
$avgPct = max(0, min(100, (int)round($avgGrade)));

$heroAvatar = '';
if ($student) {
    if (!empty($student['avatar_path'])) {
        $heroAvatar = Helpers::avatarUrl($student['avatar_path']);
    } elseif ($isStudent && !empty(Auth::user()['avatar_path'])) {
        $heroAvatar = Helpers::avatarUrl((string)Auth::user()['avatar_path']);
    }
}
$unreadMsgCount = $isStudent ? Helpers::unreadMessageCount() : 0;
?>
<?php if (!$isStudent): ?>
<div class="page-toolbar portal-staff-bar">
  <form method="get" action="<?= Helpers::url('/ogrenci-paneli') ?>" class="filter-bar">
    <select name="student_id" onchange="this.form.submit()" class="portal-student-select">
      <?php foreach ($allStudents as $st): ?>
        <option value="<?= (int)$st['id'] ?>" <?= ($student && (int)$student['id'] === (int)$st['id']) ? 'selected' : '' ?>>
          <?= Helpers::e($st['first_name'] . ' ' . $st['last_name'] . ' — ' . $st['grade_level'] . ' (' . $st['exam_target'] . ')') ?>
        </option>
      <?php endforeach; ?>
    </select>
  </form>
  <?php if ($canManage && $student): ?>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <button type="button" class="btn btn-outline btn-sm" data-modal-open="addRecModal">
        <?= Helpers::icon('plus', 15) ?> <?= Helpers::e(Helpers::t('portal.add_rec_btn')) ?>
      </button>
      <button type="button" class="btn btn-primary btn-sm" data-modal-open="addGradeModal">
        <?= Helpers::icon('plus', 15) ?> <?= Helpers::e(Helpers::t('portal.add_grade_btn')) ?>
      </button>
    </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if (!$student): ?>
  <div class="empty-state-card card">
    <div class="portal-empty-icon"><?= Helpers::icon('user', 32) ?></div>
    <h2><?= Helpers::e(Helpers::t('portal.no_student_link')) ?></h2>
  </div>
<?php else: ?>
  <div class="portal-wrap">
    <!-- Modern Welcome / Student Identity Hero Card -->
    <section class="portal-hero">
      <div class="portal-hero-left">
        <div class="portal-hero-avatar">
          <?php if ($heroAvatar !== ''): ?>
            <img src="<?= Helpers::e($heroAvatar) ?>" alt="<?= Helpers::e($student['first_name']) ?>">
          <?php else: ?>
            <span><?= Helpers::e(Helpers::initials($student['first_name'], $student['last_name'])) ?></span>
          <?php endif; ?>
        </div>
        <div class="portal-hero-info">
          <div class="portal-hero-kicker">
            <?= $isStudent ? Helpers::e(Helpers::t('portal.welcome')) . ' 👋' : Helpers::e(Helpers::t('portal.student_status')) ?>
          </div>
          <h2 class="portal-hero-name"><?= Helpers::e($student['first_name'] . ' ' . $student['last_name']) ?></h2>
          <div class="portal-hero-chips">
            <?php if (!empty($student['grade_level'])): ?>
              <span class="portal-chip"><?= Helpers::icon('book', 13) ?> <?= Helpers::e($student['grade_level']) ?></span>
            <?php endif; ?>
            <?php if (!empty($student['exam_target'])): ?>
              <span class="portal-chip"><?= Helpers::icon('award', 13) ?> <?= Helpers::e($student['exam_target']) ?></span>
            <?php endif; ?>
            <span class="portal-chip portal-chip-status">
              <span class="portal-status-dot"></span>
              <?= Helpers::e($statusLabels[$student['status']] ?? $student['status']) ?>
            </span>
          </div>
        </div>
      </div>

      <?php if ($isStudent): ?>
      <div class="portal-hero-actions">
        <?php if (ModuleManager::isActive('exams')): ?>
          <a href="<?= Helpers::url('/sinavlar') ?>" class="portal-hero-btn portal-hero-btn-primary">
            <?= Helpers::icon('clipboard', 16) ?>
            <span><?= Helpers::e(Helpers::t('exams.title')) ?></span>
          </a>
        <?php endif; ?>
        <?php if (ModuleManager::isActive('messages')): ?>
          <a href="<?= Helpers::url('/mesajlar') ?>" class="portal-hero-btn">
            <?= Helpers::icon('message', 16) ?>
            <span><?= Helpers::e(Helpers::t('msg.title')) ?></span>
            <?php if ($unreadMsgCount > 0): ?>
              <span class="portal-btn-pill"><?= $unreadMsgCount > 99 ? '99+' : $unreadMsgCount ?></span>
            <?php endif; ?>
          </a>
        <?php endif; ?>
        <?php if (ModuleManager::isActive('guidance')): ?>
          <a href="<?= Helpers::url('/rehberlik') ?>" class="portal-hero-btn">
            <?= Helpers::icon('heart', 16) ?>
            <span><?= Helpers::e(Helpers::t('guid.book_btn')) ?></span>
          </a>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </section>

    <!-- Modern 4-Card KPI Summary Grid -->
    <section class="portal-kpi-grid">
      <!-- KPI 1: Grade Average -->
      <article class="portal-kpi-card card kpi-primary">
        <div class="portal-kpi-top">
          <span class="portal-kpi-icon kpi-icon-primary"><?= Helpers::icon('award', 20) ?></span>
          <span class="portal-kpi-pill"><?= count($grades) ?> <?= Helpers::e(Helpers::t('portal.grades_count')) ?></span>
        </div>
        <div class="portal-kpi-label"><?= Helpers::e(Helpers::t('portal.grade_avg')) ?></div>
        <div class="portal-kpi-value"><?= number_format($avgGrade, 1, ',', '.') ?><span class="portal-kpi-unit">/100</span></div>
        <div class="portal-progress">
          <div class="portal-progress-fill fill-primary" style="width:<?= $avgPct ?>%"></div>
        </div>
      </article>

      <!-- KPI 2: Completed Mock Exams -->
      <article class="portal-kpi-card card kpi-success">
        <div class="portal-kpi-top">
          <span class="portal-kpi-icon kpi-icon-success"><?= Helpers::icon('clipboard', 20) ?></span>
          <?php if (!empty($examResults)): ?>
            <span class="portal-kpi-pill pill-success"><?= Helpers::e(Helpers::t('portal.last_score')) ?>: <?= number_format((float)$examResults[0]['estimated_score'], 1, ',', '.') ?></span>
          <?php endif; ?>
        </div>
        <div class="portal-kpi-label"><?= Helpers::e(Helpers::t('portal.exams_taken')) ?></div>
        <div class="portal-kpi-value"><?= count($examResults) ?></div>
        <div class="portal-kpi-foot">
          <?php if (!empty($examResults)): ?>
            <?= Helpers::e($examResults[0]['exam_type']) ?> • <?= number_format((float)$examResults[0]['total_net'], 2, ',', '.') ?> Net
          <?php else: ?>
            <?= Helpers::e(Helpers::t('portal.no_exams_yet')) ?>
          <?php endif; ?>
        </div>
      </article>

      <!-- KPI 3: Recommendations Progress -->
      <article class="portal-kpi-card card kpi-warning">
        <div class="portal-kpi-top">
          <span class="portal-kpi-icon kpi-icon-warning"><?= Helpers::icon('check', 20) ?></span>
          <span class="portal-kpi-pill pill-warning"><span id="portalRecPendingCount"><?= $pendingRecs ?></span> <?= Helpers::e(Helpers::t('portal.pending_label')) ?></span>
        </div>
        <div class="portal-kpi-label"><?= Helpers::e(Helpers::t('portal.upcoming_recs')) ?></div>
        <div class="portal-kpi-value">
          <span id="portalRecDoneCount"><?= $doneRecs ?></span><span class="portal-kpi-unit">/<?= $totalRecs ?></span>
        </div>
        <div class="portal-progress">
          <div class="portal-progress-fill fill-warning" id="portalRecProgressFill" data-total="<?= $totalRecs ?>" style="width:<?= $recProgressPct ?>%"></div>
        </div>
      </article>

      <!-- KPI 4: Courses & Guidance -->
      <article class="portal-kpi-card card kpi-purple">
        <div class="portal-kpi-top">
          <span class="portal-kpi-icon kpi-icon-purple"><?= Helpers::icon('calendar', 20) ?></span>
          <span class="portal-kpi-pill pill-purple"><?= count($appointments) ?> <?= Helpers::e(Helpers::t('guid.title')) ?></span>
        </div>
        <div class="portal-kpi-label"><?= Helpers::e(Helpers::t('portal.courses_sub')) ?></div>
        <div class="portal-kpi-value"><?= count($enrolledCourses) ?></div>
        <div class="portal-kpi-foot"><?= count($enrolledCourses) ?> <?= Helpers::e(Helpers::t('portal.active_courses')) ?></div>
      </article>
    </section>

    <!-- Main 2-Column Modern Content Cards -->
    <div class="portal-cards-grid">
      <!-- 1. Course Grades (Ders Notları) -->
      <section class="portal-card card">
        <header class="portal-card-head">
          <div class="portal-card-title-group">
            <span class="portal-card-icon kpi-icon-primary"><?= Helpers::icon('chart', 18) ?></span>
            <div>
              <h2><?= Helpers::e(Helpers::t('portal.grades_heading')) ?></h2>
              <span class="portal-card-sub"><?= count($grades) ?> <?= Helpers::e(Helpers::t('portal.grades_count')) ?></span>
            </div>
          </div>
          <?php if ($canManage): ?>
            <button type="button" class="btn btn-outline btn-xs" data-modal-open="addGradeModal">
              <?= Helpers::icon('plus', 14) ?> <?= Helpers::e(Helpers::t('portal.add_grade_btn')) ?>
            </button>
          <?php endif; ?>
        </header>

        <div class="portal-card-body">
          <?php if (!empty($grades)): ?>
            <div class="portal-item-list">
              <?php foreach ($grades as $g): ?>
                <?php
                  $max = max(1.0, (float)$g['max_score']);
                  $pct = max(0, min(100, (int)round(((float)$g['score'] / $max) * 100)));
                  $tier = $pct >= 85 ? 'tier-high' : ($pct >= 70 ? 'tier-good' : ($pct >= 50 ? 'tier-mid' : 'tier-low'));
                ?>
                <article class="portal-grade-item">
                  <div class="portal-grade-top">
                    <div class="portal-grade-main">
                      <span class="portal-subject-tag"><?= Helpers::e($g['subject_name']) ?></span>
                      <div class="portal-item-title"><?= Helpers::e($g['assessment_title']) ?></div>
                      <div class="portal-item-meta">
                        <?php if ($g['teacher_name']): ?>
                          <span><?= Helpers::icon('user', 12) ?> <?= Helpers::e($g['teacher_name']) ?></span>
                        <?php endif; ?>
                        <span><?= Helpers::icon('calendar', 12) ?> <?= Helpers::formatDate($g['graded_at']) ?></span>
                      </div>
                      <?php if ($g['teacher_note']): ?>
                        <div class="portal-teacher-note"><?= Helpers::e($g['teacher_note']) ?></div>
                      <?php endif; ?>
                    </div>
                    <div class="portal-grade-score-col">
                      <div class="portal-score-badge <?= $tier ?>">
                        <strong><?= number_format((float)$g['score'], 0) ?></strong>
                        <span>/<?= number_format($max, 0) ?></span>
                      </div>
                      <?php if ($canManage): ?>
                        <form action="<?= Helpers::url('/ogrenci-paneli/not/' . (int)$g['id'] . '/sil') ?>" method="post">
                          <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
                          <input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>">
                          <button type="submit" class="icon-btn icon-btn-xs" title="<?= Helpers::e(Helpers::t('common.delete')) ?>">&times;</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </div>
                  <div class="portal-score-bar">
                    <div class="portal-score-bar-fill <?= $tier ?>" style="width:<?= $pct ?>%"></div>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="portal-empty">
              <div class="portal-empty-icon"><?= Helpers::icon('chart', 24) ?></div>
              <p><?= Helpers::e(Helpers::t('portal.no_grades')) ?></p>
            </div>
          <?php endif; ?>
        </div>
      </section>

      <!-- 2. Upcoming & Recommended Activities (Katılacağı / Önerilenler) -->
      <section class="portal-card card">
        <header class="portal-card-head">
          <div class="portal-card-title-group">
            <span class="portal-card-icon kpi-icon-warning"><?= Helpers::icon('check', 18) ?></span>
            <div>
              <h2><?= Helpers::e(Helpers::t('portal.recs_heading')) ?></h2>
              <span class="portal-card-sub"><?= $doneRecs ?>/<?= $totalRecs ?> <?= Helpers::e(Helpers::t('portal.completed_label')) ?></span>
            </div>
          </div>
          <?php if ($canManage): ?>
            <button type="button" class="btn btn-outline btn-xs" data-modal-open="addRecModal">
              <?= Helpers::icon('plus', 14) ?> <?= Helpers::e(Helpers::t('portal.add_rec_btn')) ?>
            </button>
          <?php endif; ?>
        </header>

        <div class="portal-card-body">
          <?php if (!empty($recommendations)): ?>
            <div class="portal-item-list">
              <?php foreach ($recommendations as $r): ?>
                <?php
                  $rt = $recTypes[$r['rec_type']] ?? ['—', 'badge-muted', 'rec-accent-primary'];
                  $isDone = (int)$r['is_completed'] === 1;
                ?>
                <article class="portal-rec-item <?= $rt[2] ?> <?= $isDone ? 'rec-done-row' : '' ?>" data-rec-row="<?= (int)$r['id'] ?>">
                  <div class="portal-rec-body">
                    <div class="portal-rec-meta-top">
                      <span class="badge <?= $rt[1] ?>"><?= Helpers::e($rt[0]) ?></span>
                      <?php if ($r['event_date']): ?>
                        <span class="portal-date-chip"><?= Helpers::icon('calendar', 12) ?> <?= Helpers::formatDate($r['event_date']) ?></span>
                      <?php endif; ?>
                    </div>
                    <div class="portal-item-title row-title"><?= Helpers::e($r['title']) ?></div>
                    <?php if ($r['description']): ?>
                      <p class="portal-rec-desc"><?= Helpers::e($r['description']) ?></p>
                    <?php endif; ?>
                    <?php if ($r['author_name']): ?>
                      <div class="portal-item-meta">
                        <span><?= Helpers::icon('user', 12) ?> <?= Helpers::e($r['author_name']) ?></span>
                      </div>
                    <?php endif; ?>
                  </div>
                  <div class="portal-rec-controls">
                    <?= Helpers::switchHtml(
                        'rec_' . (int)$r['id'],
                        $isDone,
                        '',
                        'sw_rec_' . (int)$r['id'],
                        'data-rec-toggle="' . (int)$r['id'] . '"'
                    ) ?>
                    <?php if ($canManage): ?>
                      <form action="<?= Helpers::url('/ogrenci-paneli/oneri/' . (int)$r['id'] . '/sil') ?>" method="post">
                        <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
                        <input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>">
                        <button type="submit" class="icon-btn icon-btn-xs" title="<?= Helpers::e(Helpers::t('common.delete')) ?>">&times;</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="portal-empty">
              <div class="portal-empty-icon"><?= Helpers::icon('check', 24) ?></div>
              <p><?= Helpers::e(Helpers::t('portal.no_recs')) ?></p>
            </div>
          <?php endif; ?>
        </div>
      </section>

      <!-- 3. Exam Scorecards & Active Mock Exams -->
      <?php if (ModuleManager::isActive('exams')): ?>
      <section class="portal-card card">
        <header class="portal-card-head">
          <div class="portal-card-title-group">
            <span class="portal-card-icon kpi-icon-success"><?= Helpers::icon('clipboard', 18) ?></span>
            <div>
              <h2><?= Helpers::e(Helpers::t('portal.exam_results_h')) ?></h2>
              <span class="portal-card-sub"><?= count($examResults) ?> <?= Helpers::e(Helpers::t('portal.exams_taken')) ?></span>
            </div>
          </div>
          <a href="<?= Helpers::url('/sinavlar') ?>" class="btn btn-outline btn-xs"><?= Helpers::e(Helpers::t('exams.title')) ?></a>
        </header>

        <div class="portal-card-body">
          <?php if (!empty($examResults)): ?>
            <div class="portal-item-list">
              <?php foreach ($examResults as $er): ?>
                <a href="<?= Helpers::url('/sinavlar/sonuc/' . (int)$er['id']) ?>" class="portal-exam-result-card">
                  <div class="portal-exam-result-main">
                    <div class="portal-exam-result-head">
                      <span class="badge <?= $er['exam_type'] === 'AYT' ? 'badge-purple' : 'badge-primary' ?>"><?= Helpers::e($er['exam_type']) ?></span>
                      <span class="portal-item-title"><?= Helpers::e($er['exam_title']) ?></span>
                    </div>
                    <div class="portal-exam-stats">
                      <span class="exam-stat-chip chip-correct"><?= (int)$er['correct_count'] ?>D</span>
                      <span class="exam-stat-chip chip-wrong"><?= (int)$er['wrong_count'] ?>Y</span>
                      <span class="exam-stat-chip chip-blank"><?= (int)$er['blank_count'] ?>B</span>
                      <span class="exam-stat-chip chip-net"><?= number_format((float)$er['total_net'], 2, ',', '.') ?> Net</span>
                    </div>
                  </div>
                  <div class="portal-exam-score-box">
                    <strong><?= number_format((float)$er['estimated_score'], 1, ',', '.') ?></strong>
                    <span><?= Helpers::e(Helpers::t('portal.score_unit')) ?></span>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="portal-empty portal-empty-compact">
              <div class="portal-empty-icon"><?= Helpers::icon('clipboard', 22) ?></div>
              <p><?= Helpers::e(Helpers::t('portal.no_exams_yet')) ?></p>
            </div>
          <?php endif; ?>

          <?php if (!empty($availableExams)): ?>
            <div class="portal-sub-heading"><?= Helpers::e(Helpers::t('portal.available_exams_h')) ?></div>
            <div class="portal-item-list">
              <?php foreach ($availableExams as $ae): ?>
                <article class="portal-exam-launch-card">
                  <div class="portal-exam-launch-info">
                    <div class="portal-exam-result-head">
                      <span class="badge <?= $ae['exam_type'] === 'AYT' ? 'badge-purple' : 'badge-primary' ?>"><?= Helpers::e($ae['exam_type']) ?></span>
                      <span class="portal-item-title"><?= Helpers::e($ae['title']) ?></span>
                    </div>
                    <div class="portal-item-meta">
                      <span><?= (int)$ae['q_count'] ?> <?= Helpers::e(Helpers::t('exams.questions')) ?></span>
                      <span>•</span>
                      <span><?= (int)$ae['duration_minutes'] ?> <?= Helpers::e(Helpers::t('portal.minutes_short')) ?></span>
                    </div>
                  </div>
                  <form action="<?= Helpers::url('/sinavlar/' . $ae['slug'] . '/baslat') ?>" method="post">
                    <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
                    <input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>">
                    <button type="submit" class="btn btn-primary btn-xs"><?= Helpers::e(Helpers::t('exams.start_btn')) ?></button>
                  </form>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </section>
      <?php endif; ?>

      <!-- 4. Enrolled Courses & Upcoming Guidance Sessions -->
      <section class="portal-card card">
        <header class="portal-card-head">
          <div class="portal-card-title-group">
            <span class="portal-card-icon kpi-icon-purple"><?= Helpers::icon('book', 18) ?></span>
            <div>
              <h2><?= Helpers::e(Helpers::t('portal.courses_guidance_h')) ?></h2>
              <span class="portal-card-sub"><?= count($enrolledCourses) ?> <?= Helpers::e(Helpers::t('portal.active_courses')) ?></span>
            </div>
          </div>
          <?php if (ModuleManager::isActive('guidance')): ?>
            <a href="<?= Helpers::url('/rehberlik') ?>" class="btn btn-outline btn-xs"><?= Helpers::e(Helpers::t('guid.title')) ?></a>
          <?php endif; ?>
        </header>

        <div class="portal-card-body">
          <?php if (!empty($enrolledCourses)): ?>
            <div class="portal-item-list">
              <?php foreach ($enrolledCourses as $ec): ?>
                <article class="portal-course-tile">
                  <div class="portal-course-icon"><?= Helpers::icon('book', 16) ?></div>
                  <div class="portal-course-body">
                    <div class="portal-course-top">
                      <span class="portal-item-title"><?= Helpers::e($ec['title']) ?></span>
                      <span class="badge badge-primary"><?= Helpers::e($ec['exam_type']) ?></span>
                    </div>
                    <div class="portal-item-meta">
                      <?php if (!empty($ec['schedule_text'])): ?><span><?= Helpers::icon('calendar', 12) ?> <?= Helpers::e($ec['schedule_text']) ?></span><?php endif; ?>
                      <?php if (!empty($ec['room'])): ?><span><?= Helpers::e($ec['room']) ?></span><?php endif; ?>
                      <?php if (!empty($ec['teacher_name'])): ?><span><?= Helpers::icon('user', 12) ?> <?= Helpers::e($ec['teacher_name']) ?></span><?php endif; ?>
                    </div>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="portal-empty portal-empty-compact">
              <div class="portal-empty-icon"><?= Helpers::icon('book', 22) ?></div>
              <p><?= Helpers::e(Helpers::t('portal.no_courses')) ?></p>
            </div>
          <?php endif; ?>

          <?php if (ModuleManager::isActive('guidance')): ?>
            <div class="portal-sub-heading"><?= Helpers::e(Helpers::t('guid.appointments_h')) ?></div>
            <?php if (!empty($appointments)): ?>
              <div class="portal-item-list">
                <?php foreach ($appointments as $ap): ?>
                  <?php
                    $ts = strtotime((string)$ap['appointment_date']);
                    $dayNum = $ts ? date('d', $ts) : '--';
                    $monStr = $ts ? date('M', $ts) : '';
                  ?>
                  <article class="portal-appt-tile">
                    <div class="portal-appt-cal">
                      <strong><?= Helpers::e($dayNum) ?></strong>
                      <span><?= Helpers::e($monStr) ?></span>
                    </div>
                    <div class="portal-appt-body">
                      <div class="portal-item-title"><?= Helpers::e($ap['topic']) ?></div>
                      <div class="portal-item-meta">
                        <span><?= Helpers::e($ap['time_slot']) ?></span>
                        <span>•</span>
                        <span><?= Helpers::icon('user', 12) ?> <?= Helpers::e($ap['counselor_name']) ?></span>
                      </div>
                    </div>
                    <div class="portal-appt-action">
                      <?php if ((int)$ap['is_online'] === 1 && in_array($ap['status'], ['onaylandi', 'devam_ediyor'], true)): ?>
                        <a href="<?= Helpers::url('/rehberlik/oturum/' . (int)$ap['id']) ?>" class="btn btn-primary btn-xs">
                          <?= Helpers::icon('video', 13) ?> <?= Helpers::e(Helpers::t('guid.join_room')) ?>
                        </a>
                      <?php else: ?>
                        <span class="badge badge-info"><?= Helpers::e(Helpers::t('guid.status_' . $ap['status'])) ?></span>
                      <?php endif; ?>
                    </div>
                  </article>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="portal-empty portal-empty-compact">
                <p><?= Helpers::e(Helpers::t('portal.no_appointments')) ?></p>
              </div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </section>
    </div>
  </div>
<?php endif; ?>

<?php if ($canManage && $student): ?>
<!-- Modal: Add Grade -->
<div class="modal-backdrop hidden" id="addGradeModal" role="dialog" aria-modal="true">
  <div class="modal-dialog card">
    <div class="modal-header">
      <h2><?= Helpers::e(Helpers::t('portal.add_grade_btn')) ?> — <?= Helpers::e($student['first_name'] . ' ' . $student['last_name']) ?></h2>
      <button type="button" class="icon-btn" data-modal-close>&times;</button>
    </div>
    <form action="<?= Helpers::url('/ogrenci-paneli/not-ekle') ?>" method="post" class="form-stack">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
      <input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>">
      <div class="form-grid-2">
        <div class="form-group"><label><?= Helpers::e(Helpers::t('portal.subject')) ?> *</label><input type="text" name="subject_name" required placeholder="Örn: AYT Matematik"></div>
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('courses.name_label')) ?></label>
          <select name="course_id">
            <option value=""><?= Helpers::e(Helpers::t('common.none_selected')) ?></option>
            <?php foreach ($courses as $c): ?>
              <option value="<?= (int)$c['id'] ?>"><?= Helpers::e($c['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group"><label><?= Helpers::e(Helpers::t('portal.assessment')) ?> *</label><input type="text" name="assessment_title" required placeholder="Örn: Konu Tarama Testi #2"></div>
      <div class="form-grid-3">
        <div class="form-group"><label><?= Helpers::e(Helpers::t('portal.score')) ?> *</label><input type="number" step="0.5" name="score" required min="0" max="100" value="85"></div>
        <div class="form-group"><label>Max</label><input type="number" step="1" name="max_score" value="100" min="1"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('kanban.due_date')) ?></label><input type="date" name="graded_at" value="<?= date('Y-m-d') ?>"></div>
      </div>
      <div class="form-group"><label><?= Helpers::e(Helpers::t('common.notes')) ?></label><input type="text" name="teacher_note"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close><?= Helpers::e(Helpers::t('common.cancel')) ?></button>
        <button type="submit" class="btn btn-primary"><?= Helpers::e(Helpers::t('common.save')) ?></button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Add Recommendation / Upcoming Event -->
<div class="modal-backdrop hidden" id="addRecModal" role="dialog" aria-modal="true">
  <div class="modal-dialog card">
    <div class="modal-header">
      <h2><?= Helpers::e(Helpers::t('portal.add_rec_btn')) ?> — <?= Helpers::e($student['first_name'] . ' ' . $student['last_name']) ?></h2>
      <button type="button" class="icon-btn" data-modal-close>&times;</button>
    </div>
    <form action="<?= Helpers::url('/ogrenci-paneli/oneri-ekle') ?>" method="post" class="form-stack">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
      <input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>">
      <div class="form-grid-2">
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('exams.type_col')) ?></label>
          <select name="rec_type">
            <?php foreach ($recTypes as $k => $v): ?>
              <option value="<?= $k ?>"><?= Helpers::e($v[0]) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('kanban.due_date')) ?></label><input type="date" name="event_date" value="<?= date('Y-m-d', strtotime('+3 days')) ?>"></div>
      </div>
      <div class="form-group"><label><?= Helpers::e(Helpers::t('common.title')) ?> *</label><input type="text" name="title" required placeholder="Örn: Birebir Fizik Etüdü"></div>
      <div class="form-group"><label><?= Helpers::e(Helpers::t('common.description')) ?></label><textarea name="description" rows="2"></textarea></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close><?= Helpers::e(Helpers::t('common.cancel')) ?></button>
        <button type="submit" class="btn btn-primary"><?= Helpers::e(Helpers::t('common.save')) ?></button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
