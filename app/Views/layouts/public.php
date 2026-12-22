<?php
use App\Core\Auth;
use App\Core\Helpers;
use App\Core\Lang;
use App\Core\ModuleManager;
use App\Core\Settings;

$locale     = Lang::locale();
$siteName   = Settings::get('site_name', 'AkademiPlus Dersane CRM');
$metaTitle  = $seo['title'] ?? ($pageTitle ?? $siteName);
$metaDesc   = $seo['description'] ?? Settings::get('seo_meta_description', '');
$metaKeys   = $seo['keywords'] ?? Settings::get('seo_meta_keywords', '');
$ogTitle    = $seo['og_title'] ?? $metaTitle;
$ogDesc     = $seo['og_description'] ?? $metaDesc;
$indexable  = $seo['indexable'] ?? (Settings::get('seo_allow_indexing', '1') === '1');
$route      = $activeRoute ?? '/';
$canonical  = Helpers::fullUrl($route);
$isDark     = Settings::get('theme_dark_mode', '0') === '1';
$themeColor = Settings::sanitizeColor(Settings::get('theme_primary', '#0079bf'), '#0079bf');
$baseUrl    = Helpers::basePath();
$isPwaLogin = ($route === '/giris') && (isset($_GET['source']) && $_GET['source'] === 'pwa');

$jsonLd = [
    '@context'    => 'https://schema.org',
    '@type'       => 'EducationalOrganization',
    'name'        => $siteName,
    'description' => $metaDesc,
    'url'         => Helpers::fullUrl('/'),
    'telephone'   => Settings::get('seo_org_phone', ''),
    'inLanguage'  => $locale,
    'address'     => [
        '@type'         => 'PostalAddress',
        'streetAddress' => Settings::get('seo_org_address', ''),
    ],
];
?>
<!DOCTYPE html>
<html lang="<?= Helpers::e($locale) ?>" data-theme="<?= $isDark ? 'dark' : 'light' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title><?= Helpers::e($metaTitle) ?></title>
  <meta name="description" content="<?= Helpers::e($metaDesc) ?>">
  <meta name="keywords" content="<?= Helpers::e($metaKeys) ?>">
  <meta name="robots" content="<?= $indexable ? 'index, follow' : 'noindex, nofollow' ?>">
  <meta name="base-url" content="<?= Helpers::e($baseUrl) ?>">
  <meta name="theme-color" content="<?= Helpers::e($themeColor) ?>">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="<?= Helpers::e($siteName) ?>">
  <link rel="manifest" href="<?= Helpers::url('/manifest.webmanifest') ?>">
  <link rel="apple-touch-icon" href="<?= Helpers::asset('icons/apple-touch-icon.png') ?>">
  <link rel="icon" type="<?= Helpers::e(Helpers::faviconMime()) ?>" href="<?= Helpers::e(Helpers::faviconHref()) ?>">
  <link rel="canonical" href="<?= Helpers::e($canonical) ?>">
  <link rel="alternate" hreflang="tr" href="<?= Helpers::e($canonical . '?lang=tr') ?>">
  <link rel="alternate" hreflang="en" href="<?= Helpers::e($canonical . '?lang=en') ?>">
  <link rel="alternate" hreflang="x-default" href="<?= Helpers::e($canonical) ?>">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="<?= $locale === 'en' ? 'en_US' : 'tr_TR' ?>">
  <meta property="og:locale:alternate" content="<?= $locale === 'en' ? 'tr_TR' : 'en_US' ?>">
  <meta property="og:site_name" content="<?= Helpers::e($siteName) ?>">
  <meta property="og:title" content="<?= Helpers::e($ogTitle) ?>">
  <meta property="og:description" content="<?= Helpers::e($ogDesc) ?>">
  <meta property="og:url" content="<?= Helpers::e($canonical) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= Helpers::e($ogTitle) ?>">
  <meta name="twitter:description" content="<?= Helpers::e($ogDesc) ?>">
  <script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
  <style><?= Settings::themeCssVariables() ?></style>
  <link rel="stylesheet" href="<?= Helpers::asset('css/app.css') ?>">
</head>
<body class="public-body <?= $isPwaLogin ? 'pwa-login-screen' : '' ?>" data-route="<?= Helpers::e($route) ?>">
  <header class="public-header">
    <div class="container public-header-inner">
      <a class="brand-logo" href="<?= Helpers::url('/') ?>">
        <?php $logoUrl = Helpers::siteLogoUrl(); ?>
        <?php if ($logoUrl !== ''): ?>
          <img src="<?= Helpers::e($logoUrl) ?>" alt="<?= Helpers::e($siteName) ?>" class="brand-logo-img">
        <?php else: ?>
          <span class="brand-mark"><?= Helpers::icon('columns', 20) ?></span>
        <?php endif; ?>
        <span class="brand-text"><?= Helpers::e($siteName) ?></span>
      </a>
      <nav class="public-nav" aria-label="Main Menu">
        <a href="<?= Helpers::url('/') ?>" class="<?= $route === '/' ? 'active' : '' ?>"><?= Helpers::e(Helpers::t('nav.home')) ?></a>
        <?php if (ModuleManager::isActive('courses')): ?>
          <a href="<?= Helpers::url('/programlar') ?>" class="<?= $route === '/programlar' ? 'active' : '' ?>"><?= Helpers::e(Helpers::t('nav.programs')) ?></a>
        <?php endif; ?>
        <a href="<?= Helpers::url('/sitemap.xml') ?>" target="_blank" rel="noopener"><?= Helpers::e(Helpers::t('nav.sitemap')) ?></a>

        <div class="lang-switcher lang-switcher-dark" role="group" aria-label="<?= Helpers::e(Helpers::t('common.language')) ?>">
          <a href="<?= Helpers::e(Helpers::langSwitchUrl('tr')) ?>" class="lang-btn <?= $locale === 'tr' ? 'active' : '' ?>">TR</a>
          <a href="<?= Helpers::e(Helpers::langSwitchUrl('en')) ?>" class="lang-btn <?= $locale === 'en' ? 'active' : '' ?>">EN</a>
        </div>

        <button type="button" class="btn btn-glass btn-sm hidden" id="pwaInstallBtn">
          <?= Helpers::icon('plus', 14) ?> <?= Helpers::e(Helpers::t('pwa.install_app')) ?>
        </button>

        <?php if (Auth::check()): ?>
          <a href="<?= Helpers::url(Auth::firstAccessiblePath()) ?>" class="btn btn-primary btn-sm"><?= Helpers::e(Helpers::t('nav.go_crm')) ?></a>
        <?php else: ?>
          <a href="<?= Helpers::url('/giris') ?>" class="btn btn-primary btn-sm"><?= Helpers::e(Helpers::t('nav.staff_login')) ?></a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <main>
    <?php if (!empty($flash)): ?>
      <div class="container" style="margin-top:16px">
        <div class="alert alert-<?= Helpers::e($flash['type']) ?>" role="alert">
          <?= Helpers::e($flash['message']) ?>
        </div>
      </div>
    <?php endif; ?>
    <?= $content ?>
  </main>

  <footer class="public-footer">
    <div class="container public-footer-inner">
      <div>
        <strong><?= Helpers::e($siteName) ?></strong>
        <p class="muted"><?= Helpers::e(Settings::get('site_tagline', '')) ?></p>
      </div>
      <div class="footer-links">
        <a href="<?= Helpers::url('/') ?>"><?= Helpers::e(Helpers::t('nav.home')) ?></a>
        <?php if (ModuleManager::isActive('courses')): ?>
          <a href="<?= Helpers::url('/programlar') ?>"><?= Helpers::e(Helpers::t('nav.programs')) ?></a>
        <?php endif; ?>
        <a href="<?= Helpers::url('/giris') ?>"><?= Helpers::e(Helpers::t('nav.staff_login')) ?></a>
        <a href="<?= Helpers::url('/robots.txt') ?>">robots.txt</a>
        <a href="<?= Helpers::url('/sitemap.xml') ?>">sitemap.xml</a>
      </div>
    </div>
  </footer>
  <div class="toast-container" id="toastContainer" aria-live="polite"></div>
  <script id="i18n-data" type="application/json"><?= json_encode(Lang::jsTranslations(), JSON_UNESCAPED_UNICODE) ?></script>
  <script type="module" src="<?= Helpers::asset('js/main.js') ?>"></script>
</body>
</html>
