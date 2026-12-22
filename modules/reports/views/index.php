<?php
use App\Core\Helpers;

$statusNames = [
    'aday'      => [Helpers::t('status.aday'), '#3b82f6'],
    'gorusmede' => [Helpers::t('status.gorusmede'), '#f59e0b'],
    'deneme'    => [Helpers::t('status.deneme'), '#8b5cf6'],
    'kayitli'   => [Helpers::t('status.kayitli'), '#10b981'],
    'pasif'     => [Helpers::t('status.pasif'), '#64748b'],
];
$totalStu = array_sum(array_map(static fn($r) => (int)$r['cnt'], $statusBreakdown)) ?: 1;
$paidSum = (float)($financeSummary['paid_sum'] ?? 0);
$pendingSum = (float)($financeSummary['pending_sum'] ?? 0);
$finTotal = ($paidSum + $pendingSum) ?: 1;
$finPct = round(($paidSum / $finTotal) * 100);
?>
<div class="dashboard-grid">
  <section class="card">
    <h2 style="margin-bottom:14px"><?= Helpers::e(Helpers::t('reports.funnel')) ?></h2>
    <div class="bar-list">
      <?php foreach ($statusBreakdown as $row): ?>
        <?php
          $meta = $statusNames[$row['status']] ?? [$row['status'], '#0079bf'];
          $pct = round(((int)$row['cnt'] / $totalStu) * 100);
        ?>
        <div class="bar-item">
          <div class="bar-head"><span><?= Helpers::e($meta[0]) ?></span><strong><?= (int)$row['cnt'] ?> (<?= $pct ?>%)</strong></div>
          <div class="progress-track"><div class="progress-fill" style="width:<?= $pct ?>%;background:<?= $meta[1] ?>"></div></div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="card">
    <h2 style="margin-bottom:14px"><?= Helpers::e(Helpers::t('reports.finance')) ?></h2>
    <div class="bar-item" style="margin-bottom:18px">
      <div class="bar-head"><span><?= Helpers::e(Helpers::t('reports.collection_rate')) ?></span><strong><?= $finPct ?>%</strong></div>
      <div class="progress-track"><div class="progress-fill" style="width:<?= $finPct ?>%;background:#10b981"></div></div>
    </div>
    <div class="meta-stack">
      <div><strong><?= Helpers::e(Helpers::t('finance.total_paid')) ?>:</strong> <span class="text-success"><?= Helpers::formatMoney($paidSum) ?></span></div>
      <div><strong><?= Helpers::e(Helpers::t('finance.total_pending')) ?>:</strong> <span class="text-warning"><?= Helpers::formatMoney($pendingSum) ?></span></div>
      <div><strong><?= Helpers::e(Helpers::t('common.paid')) ?>:</strong> <?= (int)($financeSummary['paid_count'] ?? 0) ?> / <?= (int)($financeSummary['total_count'] ?? 0) ?></div>
    </div>
  </section>

  <section class="card">
    <h2 style="margin-bottom:14px"><?= Helpers::e(Helpers::t('reports.board_perf')) ?></h2>
    <div class="bar-list">
      <?php foreach ($boardSummary as $b): ?>
        <?php
          $tot = max(1, (int)$b['total_cards']);
          $pct = round(((int)$b['done_cards'] / $tot) * 100);
        ?>
        <div class="bar-item">
          <div class="bar-head"><span><?= Helpers::e($b['title']) ?></span><strong><?= Helpers::e(Helpers::t('reports.done_of_total', ['done' => (int)$b['done_cards'], 'total' => (int)$b['total_cards']])) ?></strong></div>
          <div class="progress-track"><div class="progress-fill" style="width:<?= $pct ?>%;background:var(--color-primary)"></div></div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="card">
    <h2 style="margin-bottom:14px"><?= Helpers::e(Helpers::t('reports.exams_roles')) ?></h2>
    <div class="meta-stack" style="margin-bottom:14px">
      <?php foreach ($examBreakdown as $ex): ?>
        <div class="card-row-between">
          <span><?= Helpers::e($ex['exam_target']) ?></span>
          <strong><?= (int)$ex['cnt'] ?> <?= Helpers::e(Helpers::t('public.students_unit')) ?></strong>
        </div>
      <?php endforeach; ?>
    </div>
    <hr class="divider">
    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px">
      <?php foreach ($roleDistribution as $rd): ?>
        <span class="role-pill" style="background:<?= Helpers::e($rd['color']) ?>"><?= Helpers::e($rd['name']) ?>: <?= (int)$rd['user_count'] ?></span>
      <?php endforeach; ?>
    </div>
  </section>
</div>
