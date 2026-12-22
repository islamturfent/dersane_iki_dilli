<?php
use App\Core\Helpers;
?>
<section class="section-pad">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="<?= Helpers::url('/') ?>"><?= Helpers::e(Helpers::t('nav.home')) ?></a> <span>/</span> <span><?= Helpers::e(Helpers::t('nav.programs')) ?></span>
    </nav>
    <h1 class="page-heading"><?= Helpers::e(Helpers::t('public.programs_heading')) ?></h1>
    <p class="muted" style="max-width:680px;margin-bottom:28px"><?= Helpers::e(Helpers::t('public.programs_lead')) ?></p>

    <div class="feature-grid">
      <?php foreach ($courses as $c): ?>
        <article class="card course-public-card" id="<?= Helpers::e($c['slug']) ?>">
          <div class="card-row-between">
            <span class="badge badge-primary"><?= Helpers::e($c['exam_type']) ?></span>
            <span class="muted small"><?= Helpers::e(Helpers::t('public.room')) ?>: <?= Helpers::e($c['room'] ?: '—') ?></span>
          </div>
          <h2 style="font-size:1.15rem;margin:10px 0 8px"><?= Helpers::e($c['title']) ?></h2>
          <p class="muted"><?= Helpers::e($c['description']) ?></p>
          <div class="meta-stack">
            <div><strong><?= Helpers::e(Helpers::t('public.schedule')) ?>:</strong> <?= Helpers::e($c['schedule_text']) ?></div>
            <div><strong><?= Helpers::e(Helpers::t('public.teacher')) ?>:</strong> <?= Helpers::e($c['teacher_name'] ?: '—') ?></div>
            <div><strong><?= Helpers::e(Helpers::t('public.capacity')) ?>:</strong> <?= (int)$c['enrolled_count'] ?> / <?= (int)$c['capacity'] ?> <?= Helpers::e(Helpers::t('public.students_unit')) ?></div>
          </div>
          <div class="meta-line" style="margin-top:14px">
            <strong><?= Helpers::formatMoney($c['tuition_fee']) ?></strong>
            <a href="<?= Helpers::url('/giris') ?>" class="btn btn-primary btn-sm"><?= Helpers::e(Helpers::t('public.crm_register')) ?></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
