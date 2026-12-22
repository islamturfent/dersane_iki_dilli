<?php
use App\Core\Helpers;
use App\Core\ModuleManager;
use App\Core\Settings;
?>
<section class="hero-section">
  <div class="container hero-grid">
    <div class="hero-copy">
      <span class="hero-badge"><?= Helpers::e(Helpers::t('public.badge')) ?></span>
      <h1><?= Helpers::e(Settings::get('site_name', 'AkademiPlus Dersane CRM')) ?></h1>
      <p class="hero-lead"><?= Helpers::e(Settings::get('seo_meta_description', '')) ?></p>
      <div class="hero-actions">
        <a href="<?= Helpers::url('/giris') ?>" class="btn btn-primary btn-lg"><?= Helpers::e(Helpers::t('public.cta_login')) ?></a>
        <?php if (ModuleManager::isActive('courses')): ?>
          <a href="<?= Helpers::url('/programlar') ?>" class="btn btn-outline btn-lg"><?= Helpers::e(Helpers::t('public.cta_programs')) ?></a>
        <?php endif; ?>
      </div>
    </div>
    <div class="hero-visual">
      <div class="mini-board-preview">
        <div class="mini-col">
          <div class="mini-col-head"><?= Helpers::e(Helpers::t('status.aday')) ?></div>
          <div class="mini-card"><span class="mini-tag" style="background:#ef4444"></span>Defne Koç — YKS</div>
          <div class="mini-card"><span class="mini-tag" style="background:#3b82f6"></span>Ali Yılmaz — LGS</div>
        </div>
        <div class="mini-col">
          <div class="mini-col-head"><?= Helpers::e(Helpers::t('status.deneme')) ?></div>
          <div class="mini-card"><span class="mini-tag" style="background:#8b5cf6"></span>Zeynep Çelik — 11:00</div>
          <div class="mini-card"><span class="mini-tag" style="background:#f59e0b"></span>Burak Yıldız — YDT</div>
        </div>
        <div class="mini-col">
          <div class="mini-col-head"><?= Helpers::e(Helpers::t('status.kayitli')) ?></div>
          <div class="mini-card"><span class="mini-tag" style="background:#10b981"></span>Emre Şahin — VIP</div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <h2 class="section-title"><?= Helpers::e(Helpers::t('public.features_title')) ?></h2>
    <div class="feature-grid">
      <article class="card">
        <h3><?= Helpers::e(Helpers::t('public.feat1_title')) ?></h3>
        <p class="muted"><?= Helpers::e(Helpers::t('public.feat1_desc')) ?></p>
      </article>
      <article class="card">
        <h3><?= Helpers::e(Helpers::t('public.feat2_title')) ?></h3>
        <p class="muted"><?= Helpers::e(Helpers::t('public.feat2_desc')) ?></p>
      </article>
      <article class="card">
        <h3><?= Helpers::e(Helpers::t('public.feat3_title')) ?></h3>
        <p class="muted"><?= Helpers::e(Helpers::t('public.feat3_desc')) ?></p>
      </article>
      <article class="card">
        <h3><?= Helpers::e(Helpers::t('public.feat4_title')) ?></h3>
        <p class="muted"><?= Helpers::e(Helpers::t('public.feat4_desc')) ?></p>
      </article>
    </div>
  </div>
</section>

<?php if (!empty($courses)): ?>
<section class="section-pad section-alt">
  <div class="container">
    <div class="section-head-row">
      <h2 class="section-title" style="margin:0"><?= Helpers::e(Helpers::t('public.programs_title')) ?></h2>
      <a href="<?= Helpers::url('/programlar') ?>" class="btn btn-outline btn-sm"><?= Helpers::e(Helpers::t('public.view_all')) ?></a>
    </div>
    <div class="feature-grid" style="margin-top:20px">
      <?php foreach ($courses as $c): ?>
        <article class="card course-public-card" id="<?= Helpers::e($c['slug']) ?>">
          <span class="badge badge-primary"><?= Helpers::e($c['exam_type']) ?></span>
          <h3><?= Helpers::e($c['title']) ?></h3>
          <p class="muted"><?= Helpers::e($c['description']) ?></p>
          <div class="meta-line">
            <span><?= Helpers::e($c['schedule_text']) ?></span>
            <strong><?= Helpers::formatMoney($c['tuition_fee']) ?></strong>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
