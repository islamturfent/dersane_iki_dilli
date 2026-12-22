<?php
use App\Core\Auth;
use App\Core\Helpers;

$s = $settings;
?>
<div class="dashboard-grid">
  <section class="card">
    <h2 style="margin-bottom:14px"><?= Helpers::e(Helpers::t('seo.general_heading')) ?></h2>
    <form action="<?= Helpers::url('/ayarlar/seo') ?>" method="post" class="form-stack">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">

      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('seo.site_title')) ?></label>
        <input type="text" name="seo_site_title" value="<?= Helpers::e($s['seo_site_title'] ?? '') ?>" <?= $canEdit ? '' : 'disabled' ?>>
      </div>
      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('seo.meta_desc')) ?></label>
        <textarea name="seo_meta_description" rows="3" <?= $canEdit ? '' : 'disabled' ?>><?= Helpers::e($s['seo_meta_description'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('seo.meta_keywords')) ?></label>
        <input type="text" name="seo_meta_keywords" value="<?= Helpers::e($s['seo_meta_keywords'] ?? '') ?>" <?= $canEdit ? '' : 'disabled' ?>>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('seo.org_phone')) ?></label>
          <input type="text" name="seo_org_phone" value="<?= Helpers::e($s['seo_org_phone'] ?? '') ?>" <?= $canEdit ? '' : 'disabled' ?>>
        </div>
        <div class="form-group">
          <label><?= Helpers::e(Helpers::t('seo.org_address')) ?></label>
          <input type="text" name="seo_org_address" value="<?= Helpers::e($s['seo_org_address'] ?? '') ?>" <?= $canEdit ? '' : 'disabled' ?>>
        </div>
      </div>

      <div class="form-row-between">
        <?= Helpers::switchHtml('seo_allow_indexing', ($s['seo_allow_indexing'] ?? '1') === '1', Helpers::t('seo.allow_indexing'), 'sw_seo_index', $canEdit ? '' : 'disabled') ?>
        <?php if ($canEdit): ?>
          <button type="submit" class="btn btn-primary btn-sm"><?= Helpers::e(Helpers::t('seo.save_general')) ?></button>
        <?php endif; ?>
      </div>
    </form>

    <div class="seo-links-box">
      <a href="<?= Helpers::url('/sitemap.xml') ?>" target="_blank" rel="noopener" class="btn btn-outline btn-xs"><?= Helpers::e(Helpers::t('seo.view_sitemap')) ?></a>
      <a href="<?= Helpers::url('/robots.txt') ?>" target="_blank" rel="noopener" class="btn btn-outline btn-xs"><?= Helpers::e(Helpers::t('seo.view_robots')) ?></a>
    </div>
  </section>

  <section class="card">
    <h2 style="margin-bottom:14px"><?= Helpers::e(Helpers::t('seo.page_heading')) ?></h2>
    <form action="<?= Helpers::url('/ayarlar/seo/sayfa') ?>" method="post" class="form-stack">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('seo.route_path')) ?></label>
        <input type="text" name="route_path" placeholder="/ or /programlar" required <?= $canEdit ? '' : 'disabled' ?>>
      </div>
      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('seo.page_title')) ?></label>
        <input type="text" name="title" required <?= $canEdit ? '' : 'disabled' ?>>
      </div>
      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('seo.meta_desc')) ?></label>
        <textarea name="meta_description" rows="2" <?= $canEdit ? '' : 'disabled' ?>></textarea>
      </div>
      <div class="form-group">
        <label><?= Helpers::e(Helpers::t('seo.meta_keywords')) ?></label>
        <input type="text" name="meta_keywords" <?= $canEdit ? '' : 'disabled' ?>>
      </div>
      <div class="form-grid-2">
        <div class="form-group"><label>OG Title</label><input type="text" name="og_title" <?= $canEdit ? '' : 'disabled' ?>></div>
        <div class="form-group"><label>OG Description</label><input type="text" name="og_description" <?= $canEdit ? '' : 'disabled' ?>></div>
      </div>
      <div class="form-row-between">
        <?= Helpers::switchHtml('is_indexable', true, Helpers::t('seo.page_indexable'), 'sw_seo_pg_idx', $canEdit ? '' : 'disabled') ?>
        <?php if ($canEdit): ?>
          <button type="submit" class="btn btn-primary btn-sm"><?= Helpers::e(Helpers::t('seo.save_page')) ?></button>
        <?php endif; ?>
      </div>
    </form>
  </section>
</div>

<section class="card" style="margin-top:20px">
  <h2 style="margin-bottom:12px"><?= Helpers::e(Helpers::t('seo.pages_list')) ?></h2>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Route</th>
          <th>Title</th>
          <th>Meta Description</th>
          <th>Index</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($seoPages as $sp): ?>
          <tr>
            <td><code><?= Helpers::e($sp['route_path']) ?></code></td>
            <td><strong><?= Helpers::e($sp['title']) ?></strong></td>
            <td class="muted small"><?= Helpers::e($sp['meta_description']) ?></td>
            <td>
              <span class="badge <?= (int)$sp['is_indexable'] === 1 ? 'badge-success' : 'badge-muted' ?>">
                <?= (int)$sp['is_indexable'] === 1 ? 'index, follow' : 'noindex' ?>
              </span>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
