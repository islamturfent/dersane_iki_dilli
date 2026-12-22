<?php
use App\Core\Auth;
use App\Core\Helpers;

$s = $settings;
$presets = [
    ['name' => 'Trello Classic Blue', 'primary' => '#0079bf', 'accent' => '#026aa7', 'navbar' => '#0f172a', 'bg' => '#f1f5f9', 'surface' => '#ffffff', 'text' => '#0f172a', 'board' => '#0079bf'],
    ['name' => 'Emerald Academy',     'primary' => '#059669', 'accent' => '#047857', 'navbar' => '#064e3b', 'bg' => '#ecfdf5', 'surface' => '#ffffff', 'text' => '#064e3b', 'board' => '#0f766e'],
    ['name' => 'Royal Indigo',        'primary' => '#4f46e5', 'accent' => '#4338ca', 'navbar' => '#1e1b4b', 'bg' => '#eef2ff', 'surface' => '#ffffff', 'text' => '#1e1b4b', 'board' => '#4338ca'],
    ['name' => 'Warm Sunset',         'primary' => '#ea580c', 'accent' => '#c2410c', 'navbar' => '#292524', 'bg' => '#fff7ed', 'surface' => '#ffffff', 'text' => '#1c1917', 'board' => '#c2410c'],
    ['name' => 'Crimson Prestige',    'primary' => '#be123c', 'accent' => '#9f1239', 'navbar' => '#1f2937', 'bg' => '#fff1f2', 'surface' => '#ffffff', 'text' => '#111827', 'board' => '#9f1239'],
];
?>
<div class="card" style="margin-bottom:20px">
  <h2><?= Helpers::e(Helpers::t('theme.presets_heading')) ?></h2>
  <p class="muted small" style="margin:6px 0 14px"><?= Helpers::e(Helpers::t('theme.presets_lead')) ?></p>
  <div class="preset-grid">
    <?php foreach ($presets as $pr): ?>
      <button type="button" class="preset-btn"
              data-preset-primary="<?= $pr['primary'] ?>"
              data-preset-accent="<?= $pr['accent'] ?>"
              data-preset-navbar="<?= $pr['navbar'] ?>"
              data-preset-bg="<?= $pr['bg'] ?>"
              data-preset-surface="<?= $pr['surface'] ?>"
              data-preset-text="<?= $pr['text'] ?>"
              data-preset-board="<?= $pr['board'] ?>">
        <span class="preset-swatches">
          <i style="background:<?= $pr['navbar'] ?>"></i>
          <i style="background:<?= $pr['primary'] ?>"></i>
          <i style="background:<?= $pr['board'] ?>"></i>
          <i style="background:<?= $pr['bg'] ?>"></i>
        </span>
        <span><?= Helpers::e($pr['name']) ?></span>
      </button>
    <?php endforeach; ?>
  </div>
</div>

<section class="card">
  <h2 style="margin-bottom:16px"><?= Helpers::e(Helpers::t('theme.custom_heading')) ?></h2>
  <form action="<?= Helpers::url('/ayarlar/tema') ?>" method="post" enctype="multipart/form-data" class="form-stack" id="themeSettingsForm">
    <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">

    <?php
      $currentLogo = $s['site_logo'] ?? '';
      $currentFav  = $s['site_favicon'] ?? '';
    ?>
    <div class="branding-upload-grid">
      <div class="branding-card">
        <div class="branding-card-title"><?= Helpers::e(Helpers::t('theme.logo_label')) ?></div>
        <div class="branding-upload-row">
          <div class="branding-preview-box branding-preview-logo" data-branding-preview="siteLogoInput">
            <?php if ($currentLogo !== ''): ?>
              <img src="<?= Helpers::e(Helpers::avatarUrl($currentLogo)) ?>" alt="Logo" class="branding-img-logo">
            <?php else: ?>
              <span class="brand-mark"><?= Helpers::icon('columns', 20) ?></span>
            <?php endif; ?>
          </div>
          <div>
            <label for="siteLogoInput" class="btn btn-outline btn-sm">
              <?= Helpers::icon('camera', 15) ?> <?= Helpers::e(Helpers::t('theme.logo_pick')) ?>
            </label>
            <input type="file" id="siteLogoInput" name="site_logo" accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml" class="sr-only" data-branding-input="siteLogoInput">
            <div class="muted small" style="margin-top:4px"><?= Helpers::e(Helpers::t('theme.logo_hint')) ?></div>
            <?php if ($currentLogo !== ''): ?>
              <div style="margin-top:8px">
                <?= Helpers::switchHtml('remove_logo', false, Helpers::t('theme.logo_remove'), 'sw_rm_logo') ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="branding-card">
        <div class="branding-card-title"><?= Helpers::e(Helpers::t('theme.favicon_label')) ?></div>
        <div class="branding-upload-row">
          <div class="branding-preview-box branding-preview-fav" data-branding-preview="siteFaviconInput">
            <img src="<?= Helpers::e(Helpers::faviconHref()) ?>" alt="Favicon" class="branding-img-fav">
          </div>
          <div>
            <label for="siteFaviconInput" class="btn btn-outline btn-sm">
              <?= Helpers::icon('camera', 15) ?> <?= Helpers::e(Helpers::t('theme.favicon_pick')) ?>
            </label>
            <input type="file" id="siteFaviconInput" name="site_favicon" accept="image/png,image/x-icon,image/vnd.microsoft.icon,image/svg+xml,image/webp,image/jpeg,.ico" class="sr-only" data-branding-input="siteFaviconInput">
            <div class="muted small" style="margin-top:4px"><?= Helpers::e(Helpers::t('theme.favicon_hint')) ?></div>
            <?php if ($currentFav !== ''): ?>
              <div style="margin-top:8px">
                <?= Helpers::switchHtml('remove_favicon', false, Helpers::t('theme.favicon_remove'), 'sw_rm_fav') ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="form-grid-2">
      <div class="form-group">
        <label for="siteNameInput"><?= Helpers::e(Helpers::t('theme.site_name')) ?></label>
        <input type="text" id="siteNameInput" name="site_name" value="<?= Helpers::e($s['site_name'] ?? 'AkademiPlus Dersane CRM') ?>" required>
      </div>
      <div class="form-group">
        <label for="siteTaglineInput"><?= Helpers::e(Helpers::t('theme.tagline')) ?></label>
        <input type="text" id="siteTaglineInput" name="site_tagline" value="<?= Helpers::e($s['site_tagline'] ?? '') ?>">
      </div>
    </div>

    <div class="color-picker-grid">
      <div class="color-card">
        <label for="tp_primary"><?= Helpers::e(Helpers::t('theme.primary')) ?></label>
        <input type="color" id="tp_primary" name="theme_primary" value="<?= Helpers::e($s['theme_primary'] ?? '#0079bf') ?>" data-live-css="--color-primary">
      </div>
      <div class="color-card">
        <label for="tp_accent"><?= Helpers::e(Helpers::t('theme.accent')) ?></label>
        <input type="color" id="tp_accent" name="theme_accent" value="<?= Helpers::e($s['theme_accent'] ?? '#026aa7') ?>" data-live-css="--color-accent">
      </div>
      <div class="color-card">
        <label for="tp_navbar"><?= Helpers::e(Helpers::t('theme.navbar')) ?></label>
        <input type="color" id="tp_navbar" name="theme_navbar" value="<?= Helpers::e($s['theme_navbar'] ?? '#0f172a') ?>" data-live-css="--color-navbar">
      </div>
      <div class="color-card">
        <label for="tp_board"><?= Helpers::e(Helpers::t('theme.board_bg')) ?></label>
        <input type="color" id="tp_board" name="theme_board_bg" value="<?= Helpers::e($s['theme_board_bg'] ?? '#0079bf') ?>" data-live-css="--color-board-bg">
      </div>
      <div class="color-card">
        <label for="tp_bg"><?= Helpers::e(Helpers::t('theme.bg')) ?></label>
        <input type="color" id="tp_bg" name="theme_bg" value="<?= Helpers::e($s['theme_bg'] ?? '#f1f5f9') ?>" data-live-css="--color-bg">
      </div>
      <div class="color-card">
        <label for="tp_surface"><?= Helpers::e(Helpers::t('theme.surface')) ?></label>
        <input type="color" id="tp_surface" name="theme_surface" value="<?= Helpers::e($s['theme_surface'] ?? '#ffffff') ?>" data-live-css="--color-surface">
      </div>
      <div class="color-card">
        <label for="tp_text"><?= Helpers::e(Helpers::t('theme.text')) ?></label>
        <input type="color" id="tp_text" name="theme_text" value="<?= Helpers::e($s['theme_text'] ?? '#0f172a') ?>" data-live-css="--color-text">
      </div>
    </div>

    <div class="form-row-between" style="margin-top:8px">
      <?= Helpers::switchHtml('theme_dark_mode', ($s['theme_dark_mode'] ?? '0') === '1', Helpers::t('theme.dark_mode'), 'sw_theme_dark') ?>
      <button type="submit" class="btn btn-primary"><?= Helpers::e(Helpers::t('theme.save_btn')) ?></button>
    </div>
  </form>
</section>
