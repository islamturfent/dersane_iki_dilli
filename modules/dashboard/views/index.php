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
<section class="stats-grid">
  <article class="stat-card card stat-accent-primary">
    <div class="stat-card-top">
      <div class="stat-label"><?= Helpers::e(Helpers::t('dash.total_students')) ?></div>
      <span class="stat-icon-badge kpi-icon-primary"><?= Helpers::icon('users', 18) ?></span>
    </div>
    <div class="stat-value"><?= (int)$stats['total_students'] ?></div>
    <div class="stat-sub"><?= Helpers::e(Helpers::t('dash.registered_leads', ['reg' => $stats['active_students'], 'leads' => $stats['lead_students']])) ?></div>
  </article>
  <article class="stat-card card stat-accent-purple">
    <div class="stat-card-top">
      <div class="stat-label"><?= Helpers::e(Helpers::t('dash.open_cards')) ?></div>
      <span class="stat-icon-badge kpi-icon-purple"><?= Helpers::icon('columns', 18) ?></span>
    </div>
    <div class="stat-value"><?= (int)$stats['open_cards'] ?></div>
    <div class="stat-sub"><?= Helpers::e(Helpers::t('dash.trello_tasks')) ?></div>
  </article>
  <article class="stat-card card stat-accent-success">
    <div class="stat-card-top">
      <div class="stat-label"><?= Helpers::e(Helpers::t('dash.collected')) ?></div>
      <span class="stat-icon-badge kpi-icon-success"><?= Helpers::icon('wallet', 18) ?></span>
    </div>
    <div class="stat-value text-success"><?= Helpers::formatMoney($stats['paid_total']) ?></div>
    <div class="stat-sub"><?= Helpers::e(Helpers::t('dash.pending_amount', ['amount' => Helpers::formatMoney($stats['pending_total'])])) ?></div>
  </article>
  <article class="stat-card card stat-accent-warning">
    <div class="stat-card-top">
      <div class="stat-label"><?= Helpers::e(Helpers::t('dash.active_courses_mod')) ?></div>
      <span class="stat-icon-badge kpi-icon-warning"><?= Helpers::icon('book', 18) ?></span>
    </div>
    <div class="stat-value"><?= Helpers::e(Helpers::t('dash.courses_unit', ['count' => $stats['total_courses']])) ?></div>
    <div class="stat-sub"><?= Helpers::e(Helpers::t('dash.modules_staff_sub', ['act' => $stats['active_modules'], 'tot' => $stats['total_modules'], 'staff' => $stats['staff_count']])) ?></div>
  </article>
</section>

<div class="dashboard-grid">
  <section class="card">
    <div class="card-header">
      <h2><?= Helpers::e(Helpers::t('dash.recent_cards')) ?></h2>
      <?php if (Auth::can('kanban', 'view')): ?>
        <a href="<?= Helpers::url('/pano') ?>" class="btn btn-outline btn-sm"><?= Helpers::e(Helpers::t('dash.open_board')) ?></a>
      <?php endif; ?>
    </div>
    <div class="list-stack">
      <?php foreach ($recentCards as $c): ?>
        <a href="<?= Auth::can('kanban', 'view') ? Helpers::url('/pano/' . $c['board_slug']) : '#' ?>" class="mini-row-item">
          <div>
            <div class="row-title"><?= Helpers::e($c['title']) ?></div>
            <div class="muted small">
              <?= Helpers::e($c['board_title']) ?> &rsaquo; <?= Helpers::e($c['list_title']) ?>
              <?php if ($c['assignee_name']): ?> • <?= Helpers::e($c['assignee_name']) ?><?php endif; ?>
            </div>
          </div>
          <?php if ($c['label_text']): ?>
            <span class="badge" style="background:<?= Helpers::e($c['label_color']) ?>;color:#fff"><?= Helpers::e($c['label_text']) ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="card">
    <div class="card-header">
      <h2><?= Helpers::e(Helpers::t('dash.recent_students')) ?></h2>
      <?php if (Auth::can('students', 'view')): ?>
        <a href="<?= Helpers::url('/ogrenciler') ?>" class="btn btn-outline btn-sm"><?= Helpers::e(Helpers::t('dash.all_students')) ?></a>
      <?php endif; ?>
    </div>
    <div class="list-stack">
      <?php foreach ($recentStudents as $s): ?>
        <?php $st = $statusMap[$s['status']] ?? ['—', 'badge-muted']; ?>
        <a href="<?= Auth::can('students', 'view') ? Helpers::url('/ogrenciler/' . $s['slug']) : '#' ?>" class="mini-row-item">
          <div class="row-user">
            <?php if (!empty($s['avatar_path'])): ?>
              <img src="<?= Helpers::e(Helpers::avatarUrl($s['avatar_path'])) ?>" alt="" class="avatar avatar-sm">
            <?php else: ?>
              <span class="avatar avatar-sm avatar-initials"><?= Helpers::e(Helpers::initials($s['first_name'], $s['last_name'])) ?></span>
            <?php endif; ?>
            <div>
              <div class="row-title"><?= Helpers::e($s['first_name'] . ' ' . $s['last_name']) ?></div>
              <div class="muted small"><?= Helpers::e($s['grade_level']) ?> • <?= Helpers::e($s['exam_target']) ?></div>
            </div>
          </div>
          <span class="badge <?= $st[1] ?>"><?= Helpers::e($st[0]) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<?php if (Auth::can('finance', 'view') && !empty($upcomingPayments)): ?>
<section class="card" style="margin-top:20px">
  <div class="card-header">
    <h2><?= Helpers::e(Helpers::t('dash.upcoming_payments')) ?></h2>
    <a href="<?= Helpers::url('/finans') ?>" class="btn btn-outline btn-sm"><?= Helpers::e(Helpers::t('dash.finance_module')) ?></a>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th><?= Helpers::e(Helpers::t('students.col_student')) ?></th>
          <th><?= Helpers::e(Helpers::t('common.description')) ?></th>
          <th><?= Helpers::e(Helpers::t('finance.col_due')) ?></th>
          <th><?= Helpers::e(Helpers::t('finance.col_amount')) ?></th>
          <th><?= Helpers::e(Helpers::t('finance.col_method')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($upcomingPayments as $p): ?>
          <tr>
            <td><a href="<?= Helpers::url('/ogrenciler/' . $p['student_slug']) ?>"><strong><?= Helpers::e($p['student_name']) ?></strong></a></td>
            <td><?= Helpers::e($p['title']) ?></td>
            <td><?= Helpers::formatDate($p['due_date']) ?></td>
            <td><strong><?= Helpers::formatMoney($p['amount']) ?></strong></td>
            <td><?= Helpers::e($p['payment_method']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif; ?>
