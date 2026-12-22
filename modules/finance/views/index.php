<?php
use App\Core\Auth;
use App\Core\Helpers;
?>
<section class="stats-grid" style="margin-bottom:20px">
  <article class="stat-card card stat-accent-success">
    <div class="stat-card-top">
      <div class="stat-label"><?= Helpers::e(Helpers::t('finance.total_paid')) ?></div>
      <span class="stat-icon-badge kpi-icon-success"><?= Helpers::icon('check', 18) ?></span>
    </div>
    <div class="stat-value text-success"><?= Helpers::formatMoney($totalPaid) ?></div>
    <div class="stat-sub"><?= Helpers::e(Helpers::t('finance.total_paid_sub')) ?></div>
  </article>
  <article class="stat-card card stat-accent-warning">
    <div class="stat-card-top">
      <div class="stat-label"><?= Helpers::e(Helpers::t('finance.total_pending')) ?></div>
      <span class="stat-icon-badge kpi-icon-warning"><?= Helpers::icon('calendar', 18) ?></span>
    </div>
    <div class="stat-value text-warning"><?= Helpers::formatMoney($totalPending) ?></div>
    <div class="stat-sub"><?= Helpers::e(Helpers::t('finance.total_pend_sub')) ?></div>
  </article>
  <article class="stat-card card stat-accent-primary">
    <div class="stat-card-top">
      <div class="stat-label"><?= Helpers::e(Helpers::t('finance.total_planned')) ?></div>
      <span class="stat-icon-badge kpi-icon-primary"><?= Helpers::icon('wallet', 18) ?></span>
    </div>
    <div class="stat-value"><?= Helpers::formatMoney($totalPaid + $totalPending) ?></div>
    <div class="stat-sub"><?= Helpers::e(Helpers::t('finance.records_count', ['count' => count($payments)])) ?></div>
  </article>
</section>

<div class="page-toolbar">
  <div class="muted small"><?= Helpers::e(Helpers::t('finance.switch_hint')) ?></div>
  <?php if ($canCreate): ?>
    <button type="button" class="btn btn-primary btn-sm" data-modal-open="newPaymentModal">
      <?= Helpers::icon('plus', 15) ?> <?= Helpers::e(Helpers::t('finance.new_btn')) ?>
    </button>
  <?php endif; ?>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th><?= Helpers::e(Helpers::t('students.col_student')) ?></th>
          <th><?= Helpers::e(Helpers::t('common.description')) ?></th>
          <th><?= Helpers::e(Helpers::t('finance.col_due')) ?></th>
          <th><?= Helpers::e(Helpers::t('finance.col_method')) ?></th>
          <th><?= Helpers::e(Helpers::t('finance.col_amount')) ?></th>
          <th><?= Helpers::e(Helpers::t('finance.col_switch')) ?></th>
          <?php if ($canDelete): ?><th class="text-right"><?= Helpers::e(Helpers::t('common.delete')) ?></th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($payments as $p): ?>
          <tr>
            <td><a href="<?= Helpers::url('/ogrenciler/' . $p['student_slug']) ?>"><strong><?= Helpers::e($p['student_name']) ?></strong></a></td>
            <td>
              <div><?= Helpers::e($p['title']) ?></div>
              <?php if ($p['notes']): ?><div class="muted small"><?= Helpers::e($p['notes']) ?></div><?php endif; ?>
            </td>
            <td><?= Helpers::formatDate($p['due_date']) ?></td>
            <td><?= Helpers::e($p['payment_method']) ?></td>
            <td><strong><?= Helpers::formatMoney($p['amount']) ?></strong></td>
            <td>
              <?php if ($canEdit): ?>
                <?= Helpers::switchHtml(
                    'pay_' . (int)$p['id'],
                    (int)$p['is_paid'] === 1,
                    (int)$p['is_paid'] === 1 ? Helpers::t('common.paid') : Helpers::t('common.pending'),
                    'sw_pay_' . (int)$p['id'],
                    'data-payment-toggle="' . (int)$p['id'] . '"'
                ) ?>
              <?php else: ?>
                <span class="badge <?= (int)$p['is_paid'] === 1 ? 'badge-success' : 'badge-warning' ?>">
                  <?= (int)$p['is_paid'] === 1 ? Helpers::e(Helpers::t('common.paid')) : Helpers::e(Helpers::t('common.pending')) ?>
                </span>
              <?php endif; ?>
            </td>
            <?php if ($canDelete): ?>
              <td class="text-right">
                <form action="<?= Helpers::url('/finans/' . (int)$p['id'] . '/sil') ?>" method="post" onsubmit="return confirm('<?= Helpers::e(Helpers::t('common.delete')) ?>?')">
                  <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
                  <button type="submit" class="btn btn-danger btn-xs"><?= Helpers::e(Helpers::t('common.delete')) ?></button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($canCreate): ?>
<div class="modal-backdrop hidden" id="newPaymentModal" role="dialog" aria-modal="true">
  <div class="modal-dialog card">
    <div class="modal-header">
      <h2><?= Helpers::e(Helpers::t('finance.modal_new')) ?></h2>
      <button type="button" class="icon-btn" data-modal-close>&times;</button>
    </div>
    <form action="<?= Helpers::url('/finans/kaydet') ?>" method="post" class="form-stack">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('students.col_student')) ?> *</label>
        <select name="student_id" required>
          <option value=""><?= Helpers::e(Helpers::t('finance.select_student')) ?></option>
          <?php foreach ($students as $s): ?>
            <option value="<?= (int)$s['id'] ?>"><?= Helpers::e($s['first_name'] . ' ' . $s['last_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label><?= Helpers::e(Helpers::t('common.description')) ?> *</label><input type="text" name="title" required></div>
      <div class="form-grid-2">
        <div class="form-group"><label><?= Helpers::e(Helpers::t('finance.col_amount')) ?> *</label><input type="number" step="0.01" name="amount" required min="1"></div>
        <div class="form-group"><label><?= Helpers::e(Helpers::t('finance.col_due')) ?> *</label><input type="date" name="due_date" value="<?= date('Y-m-d') ?>" required></div>
      </div>
      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('finance.col_method')) ?></label>
        <select name="payment_method">
          <option value="Nakit">Nakit / Cash</option>
          <option value="Kredi Kartı">Kredi Kartı / Credit Card</option>
          <option value="Havale / EFT">Havale / EFT / Wire</option>
        </select>
      </div>
      <div class="form-group"><label><?= Helpers::e(Helpers::t('common.notes')) ?></label><input type="text" name="notes"></div>
      <div class="form-row-between">
        <?= Helpers::switchHtml('is_paid', false, Helpers::t('finance.mark_paid'), 'sw_new_pay_paid') ?>
        <button type="submit" class="btn btn-primary btn-sm"><?= Helpers::e(Helpers::t('common.save')) ?></button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
