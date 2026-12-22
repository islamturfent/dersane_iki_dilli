<?php
use App\Core\Auth;
use App\Core\Helpers;
use App\Core\Lang;
use App\Core\ModuleManager;
use App\Core\Settings;

$locale     = Lang::locale();
$siteName   = Settings::get('site_name', 'AkademiPlus Dersane CRM');
$title      = isset($pageTitle) ? ($pageTitle . ' | ' . $siteName) : $siteName;
$isDark     = Settings::get('theme_dark_mode', '0') === '1';
$themeColor = Settings::sanitizeColor(Settings::get('theme_primary', '#0079bf'), '#0079bf');
$user       = $currentUser;
$active     = $activeNav ?? '';
$csrf       = Auth::csrfToken();
$baseUrl    = Helpers::basePath();
$allMods    = ModuleManager::all();

$crmNavRoutes = [
    'dashboard' => '/panel',
    'portal'    => '/ogrenci-paneli',
    'kanban'    => '/pano',
    'students'  => '/ogrenciler',
    'courses'   => '/dersler',
    'exams'     => '/sinavlar',
    'messages'  => '/mesajlar',
    'guidance'  => '/rehberlik',
    'finance'   => '/finans',
    'roles'     => '/roller',
    'staff'     => '/personel',
    'reports'   => '/raporlar',
];

// Build mobile bottom-nav primary tabs (max 4 quick tabs + 5th "Menu" app drawer button)
$mobileQuickTabs = [];
$preferredOrder = Auth::isStudent()
    ? ['portal', 'exams', 'messages', 'guidance', 'profile']
    : ['dashboard', 'kanban', 'students', 'finance', 'courses', 'profile'];
foreach ($preferredOrder as $slug) {
    if (count($mobileQuickTabs) >= 4) break;
    if (!isset($allMods[$slug]) || !Auth::can($slug, 'view')) continue;
    $url = $crmNavRoutes[$slug] ?? ($slug === 'profile' ? '/profil' : '/panel');
    $shortLabel = match ($slug) {
        'dashboard' => $locale === 'en' ? 'Home' : 'Panel',
        'portal'    => $locale === 'en' ? 'Portal' : 'Portalım',
        'kanban'    => $locale === 'en' ? 'Boards' : 'Pano',
        'students'  => $locale === 'en' ? 'Students' : 'Öğrenci',
        'exams'     => $locale === 'en' ? 'Exams' : 'Sınavlar',
        'messages'  => $locale === 'en' ? 'Messages' : 'Mesajlar',
        'guidance'  => $locale === 'en' ? 'Guidance' : 'Rehberlik',
        'finance'   => $locale === 'en' ? 'Finance' : 'Finans',
        'courses'   => $locale === 'en' ? 'Courses' : 'Dersler',
        'profile'   => $locale === 'en' ? 'Profile' : 'Profil',
        default     => ModuleManager::localizedName($allMods[$slug]),
    };
    $mobileQuickTabs[] = [
        'key'   => $slug,
        'url'   => $url,
        'icon'  => $allMods[$slug]['icon'],
        'label' => $shortLabel,
    ];
}
if (empty($mobileQuickTabs) && Auth::isSuperAdmin()) {
    $mobileQuickTabs[] = [
        'key'   => 'admin_modules',
        'url'   => '/ayarlar/moduller',
        'icon'  => 'sliders',
        'label' => $locale === 'en' ? 'Modules' : 'Modüller',
    ];
}
?>
<!DOCTYPE html>
<html lang="<?= Helpers::e($locale) ?>" data-theme="<?= $isDark ? 'dark' : 'light' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title><?= Helpers::e($title) ?></title>
  <meta name="description" content="<?= Helpers::e(Settings::get('seo_meta_description', '')) ?>">
  <meta name="robots" content="noindex, nofollow">
  <meta name="csrf-token" content="<?= Helpers::e($csrf) ?>">
  <meta name="base-url" content="<?= Helpers::e($baseUrl) ?>">
  <meta name="theme-color" content="<?= Helpers::e($themeColor) ?>">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="<?= Helpers::e($siteName) ?>">
  <link rel="manifest" href="<?= Helpers::url('/manifest.webmanifest') ?>">
  <link rel="apple-touch-icon" href="<?= Helpers::asset('icons/apple-touch-icon.png') ?>">
  <link rel="icon" type="<?= Helpers::e(Helpers::faviconMime()) ?>" href="<?= Helpers::e(Helpers::faviconHref()) ?>">
  <script>
    (function(){
      try {
        var q = new URLSearchParams(window.location.search).get('source') === 'pwa';
        if (q) sessionStorage.setItem('dcrm_pwa_mode', '1');
        var isPwa = q || sessionStorage.getItem('dcrm_pwa_mode') === '1'
          || window.navigator.standalone === true
          || window.matchMedia('(display-mode: standalone)').matches
          || window.matchMedia('(display-mode: minimal-ui)').matches
          || window.matchMedia('(display-mode: fullscreen)').matches
          || window.matchMedia('(display-mode: window-controls-overlay)').matches;
        if (isPwa) document.documentElement.classList.add('pwa-standalone');
      } catch(e) {}
    })();
  </script>
  <style><?= Settings::themeCssVariables() ?></style>
  <link rel="stylesheet" href="<?= Helpers::asset('css/app.css') ?>">
</head>
<body class="app-body <?= !empty($examFocusMode) ? 'exam-focus-mode' : '' ?>">
  <div class="app-shell">
    <aside class="sidebar" id="appSidebar" aria-label="<?= Helpers::e(Helpers::t('nav.crm_modules')) ?>">
      <div class="sidebar-brand">
        <a href="<?= Helpers::url(Auth::firstAccessiblePath()) ?>" class="brand-logo brand-logo-light">
          <?php $logoUrl = Helpers::siteLogoUrl(); ?>
          <?php if ($logoUrl !== ''): ?>
            <img src="<?= Helpers::e($logoUrl) ?>" alt="<?= Helpers::e($siteName) ?>" class="brand-logo-img">
          <?php else: ?>
            <span class="brand-mark"><?= Helpers::icon('columns', 18) ?></span>
          <?php endif; ?>
          <span class="brand-text"><?= Helpers::e($siteName) ?></span>
        </a>
        <button type="button" class="icon-btn sidebar-close-btn" id="sidebarCloseBtn" aria-label="<?= Helpers::e(Helpers::t('nav.close_menu')) ?>">&times;</button>
      </div>

      <nav class="sidebar-nav" id="appSidebarNav">
        <?php foreach ($crmNavRoutes as $slug => $url): ?>
          <?php if (!isset($allMods[$slug]) || !Auth::can($slug, 'view')) continue; ?>
          <a href="<?= Helpers::url($url) ?>" class="nav-link <?= $active === $slug ? 'active' : '' ?>">
            <span class="nav-icon"><?= Helpers::icon($allMods[$slug]['icon'], 18) ?></span>
            <span><?= Helpers::e(ModuleManager::localizedName($allMods[$slug])) ?></span>
          </a>
        <?php endforeach; ?>

        <?php if (Auth::isSuperAdmin() || Auth::can('seo', 'view')): ?>
          <div class="nav-section-title"><?= Helpers::e(Helpers::t('nav.system_admin')) ?></div>
          <?php if (Auth::isSuperAdmin()): ?>
            <a href="<?= Helpers::url('/ayarlar/moduller') ?>" class="nav-link <?= $active === 'admin_modules' ? 'active' : '' ?>">
              <span class="nav-icon"><?= Helpers::icon('sliders', 18) ?></span>
              <span><?= Helpers::e(Helpers::t('nav.module_manager')) ?></span>
            </a>
            <?php if (ModuleManager::isActive('theme')): ?>
              <a href="<?= Helpers::url('/ayarlar/tema') ?>" class="nav-link <?= $active === 'theme' ? 'active' : '' ?>">
                <span class="nav-icon"><?= Helpers::icon('palette', 18) ?></span>
                <span><?= Helpers::e(ModuleManager::localizedName($allMods['theme'])) ?></span>
              </a>
            <?php endif; ?>
          <?php endif; ?>
          <?php if (Auth::can('seo', 'view')): ?>
            <a href="<?= Helpers::url('/ayarlar/seo') ?>" class="nav-link <?= $active === 'seo' ? 'active' : '' ?>">
              <span class="nav-icon"><?= Helpers::icon('globe', 18) ?></span>
              <span><?= Helpers::e(ModuleManager::localizedName($allMods['seo'])) ?></span>
            </a>
          <?php endif; ?>
          <?php if (Auth::isSuperAdmin()): ?>
            <a href="<?= Helpers::url('/') ?>" class="nav-link" target="_blank" rel="noopener">
              <span class="nav-icon"><?= Helpers::icon('globe', 18) ?></span>
              <span><?= Helpers::e(Helpers::t('nav.showcase')) ?></span>
            </a>
          <?php endif; ?>
        <?php endif; ?>
      </nav>

      <?php if ($user): ?>
      <div class="sidebar-footer">
        <a href="<?= Auth::can('profile', 'view') ? Helpers::url('/profil') : '#' ?>" class="sidebar-user" title="<?= Helpers::e(Helpers::t('profile.title')) ?>">
          <?php if (!empty($user['avatar_path'])): ?>
            <img src="<?= Helpers::e(Helpers::avatarUrl($user['avatar_path'])) ?>" alt="<?= Helpers::e($user['first_name']) ?>" class="avatar avatar-sm">
          <?php else: ?>
            <span class="avatar avatar-sm avatar-initials" style="background:<?= Helpers::e($user['role_color']) ?>"><?= Helpers::e(Helpers::initials($user['first_name'], $user['last_name'])) ?></span>
          <?php endif; ?>
          <div class="sidebar-user-meta">
            <div class="sidebar-user-name"><?= Helpers::e($user['first_name'] . ' ' . $user['last_name']) ?></div>
            <div style="display:flex;align-items:center;gap:6px;margin-top:2px">
              <span class="role-pill" style="background:<?= Helpers::e($user['role_color']) ?>"><?= Helpers::e($user['role_name']) ?></span>
            </div>
          </div>
        </a>
        <form action="<?= Helpers::url('/cikis') ?>" method="post">
          <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
          <button type="submit" class="icon-btn logout-btn" title="<?= Helpers::e(Helpers::t('nav.logout')) ?>" aria-label="<?= Helpers::e(Helpers::t('nav.logout')) ?>">
            <?= Helpers::icon('logout', 18) ?>
          </button>
        </form>
      </div>
      <?php endif; ?>
    </aside>
    <script>
      (function(){
        try {
          var nav = document.getElementById('appSidebarNav');
          if (!nav) return;
          var key = 'dcrm_sidebar_scroll';
          var saved = sessionStorage.getItem(key);
          if (saved !== null) {
            var pos = parseInt(saved, 10);
            if (!isNaN(pos) && pos >= 0) nav.scrollTop = pos;
          } else {
            var active = nav.querySelector('.nav-link.active');
            if (active && active.scrollIntoView) {
              active.scrollIntoView({ block: 'nearest' });
            }
          }
          nav.addEventListener('click', function(ev) {
            if (ev.target && ev.target.closest && ev.target.closest('a[href]') && nav.clientHeight > 0) {
              try { sessionStorage.setItem(key, String(Math.round(nav.scrollTop))); } catch(e) {}
            }
          });
        } catch(e) {}
      })();
    </script>

    <div class="app-main">
      <header class="topbar">
        <div class="topbar-left">
          <button type="button" class="icon-btn mobile-menu-btn" id="sidebarOpenBtn" aria-label="<?= Helpers::e(Helpers::t('nav.open_menu')) ?>">
            <?= Helpers::icon('menu', 20) ?>
          </button>
          <h1 class="topbar-title"><?= Helpers::e($pageTitle ?? 'Panel') ?></h1>
        </div>
        <div class="topbar-right">
          <button type="button" class="btn btn-outline btn-xs hidden" id="pwaInstallBtn" title="<?= Helpers::e(Helpers::t('pwa.install_app')) ?>">
            <?= Helpers::icon('plus', 14) ?> <span><?= Helpers::e(Helpers::t('pwa.install_short')) ?></span>
          </button>

          <div class="lang-switcher" role="group" aria-label="<?= Helpers::e(Helpers::t('common.language')) ?>">
            <a href="<?= Helpers::e(Helpers::langSwitchUrl('tr')) ?>" class="lang-btn <?= $locale === 'tr' ? 'active' : '' ?>">TR</a>
            <a href="<?= Helpers::e(Helpers::langSwitchUrl('en')) ?>" class="lang-btn <?= $locale === 'en' ? 'active' : '' ?>">EN</a>
          </div>

          <?php if (ModuleManager::isActive('messages') && Auth::can('messages', 'view')): ?>
            <?php $unreadMsgCount = Helpers::unreadMessageCount(); ?>
            <a href="<?= Helpers::url('/mesajlar') ?>"
               class="icon-btn topbar-bell-btn <?= $unreadMsgCount > 0 ? 'has-unread' : '' ?>"
               id="msgBellBtn"
               data-unread="<?= $unreadMsgCount ?>"
               title="<?= Helpers::e(Helpers::t('msg.bell_title')) ?>"
               aria-label="<?= Helpers::e(Helpers::t('msg.bell_title')) ?>">
              <?= Helpers::icon('bell', 19) ?>
              <span class="bell-badge <?= $unreadMsgCount > 0 ? '' : 'hidden' ?>" id="msgBellBadge"><?= $unreadMsgCount > 99 ? '99+' : $unreadMsgCount ?></span>
            </a>
          <?php endif; ?>

          <?php if (ModuleManager::isActive('kanban') && Auth::can('kanban', 'view')): ?>
            <a href="<?= Helpers::url('/pano') ?>" class="btn btn-primary btn-sm topbar-kanban-btn">
              <?= Helpers::icon('columns', 15) ?>
              <span><?= Helpers::e(Helpers::t('nav.trello_board')) ?></span>
            </a>
          <?php endif; ?>
          <?php if ($user && Auth::can('profile', 'view')): ?>
            <a href="<?= Helpers::url('/profil') ?>" class="topbar-profile-link" title="<?= Helpers::e(Helpers::t('profile.title')) ?>">
              <?php if (!empty($user['avatar_path'])): ?>
                <img src="<?= Helpers::e(Helpers::avatarUrl($user['avatar_path'])) ?>" alt="" class="avatar avatar-sm">
              <?php else: ?>
                <span class="avatar avatar-sm avatar-initials" style="background:<?= Helpers::e($user['role_color']) ?>"><?= Helpers::e(Helpers::initials($user['first_name'], $user['last_name'])) ?></span>
              <?php endif; ?>
            </a>
          <?php endif; ?>
        </div>
      </header>

      <main class="page-content <?= $active === 'kanban' ? 'page-content-kanban' : '' ?>">
        <?php if (!empty($flash)): ?>
          <div class="alert alert-<?= Helpers::e($flash['type']) ?>" role="alert">
            <?= Helpers::e($flash['message']) ?>
          </div>
        <?php endif; ?>
        <?= $content ?>
      </main>
    </div>
  </div>

  <!-- Native Mobile-App Style Bottom Navigation Bar (Visible in PWA Standalone & Mobile Viewports) -->
  <nav class="pwa-bottom-nav" id="pwaBottomNav" aria-label="Mobile App Navigation">
    <?php foreach ($mobileQuickTabs as $tab): ?>
      <a href="<?= Helpers::url($tab['url']) ?>" class="pwa-tab <?= $active === $tab['key'] ? 'active' : '' ?>">
        <span class="pwa-tab-icon"><?= Helpers::icon($tab['icon'], 20) ?></span>
        <span class="pwa-tab-label"><?= Helpers::e($tab['label']) ?></span>
      </a>
    <?php endforeach; ?>
    <button type="button" class="pwa-tab" id="pwaMoreBtn" aria-expanded="false" aria-controls="pwaAppSheet">
      <span class="pwa-tab-icon"><?= Helpers::icon('grid', 20) ?></span>
      <span class="pwa-tab-label"><?= Helpers::e(Helpers::t('pwa.menu_more')) ?></span>
    </button>
  </nav>

  <!-- Native Mobile-App Bottom Sheet Launcher Drawer (All Active Modules + Account) -->
  <div class="pwa-sheet-backdrop hidden" id="pwaAppSheet" role="dialog" aria-modal="true" aria-labelledby="pwaSheetTitle">
    <div class="pwa-sheet">
      <div class="pwa-sheet-handle" aria-hidden="true"></div>
      <div class="pwa-sheet-head">
        <div>
          <h2 id="pwaSheetTitle"><?= Helpers::e(Helpers::t('pwa.all_modules')) ?></h2>
          <?php if ($user): ?>
            <div class="muted small"><?= Helpers::e($user['first_name'] . ' ' . $user['last_name']) ?> • <?= Helpers::e($user['role_name']) ?></div>
          <?php endif; ?>
        </div>
        <button type="button" class="icon-btn" id="pwaSheetCloseBtn" aria-label="<?= Helpers::e(Helpers::t('nav.close_menu')) ?>">&times;</button>
      </div>

      <div class="pwa-app-grid">
        <?php foreach ($crmNavRoutes as $slug => $url): ?>
          <?php if (!isset($allMods[$slug]) || !Auth::can($slug, 'view')) continue; ?>
          <a href="<?= Helpers::url($url) ?>" class="pwa-app-tile <?= $active === $slug ? 'active' : '' ?>">
            <span class="pwa-tile-icon"><?= Helpers::icon($allMods[$slug]['icon'], 22) ?></span>
            <span class="pwa-tile-label"><?= Helpers::e(ModuleManager::localizedName($allMods[$slug])) ?></span>
          </a>
        <?php endforeach; ?>

        <?php if (Auth::isSuperAdmin()): ?>
          <a href="<?= Helpers::url('/ayarlar/moduller') ?>" class="pwa-app-tile <?= $active === 'admin_modules' ? 'active' : '' ?>">
            <span class="pwa-tile-icon"><?= Helpers::icon('sliders', 22) ?></span>
            <span class="pwa-tile-label"><?= Helpers::e(Helpers::t('nav.module_manager')) ?></span>
          </a>
          <?php if (ModuleManager::isActive('theme')): ?>
            <a href="<?= Helpers::url('/ayarlar/tema') ?>" class="pwa-app-tile <?= $active === 'theme' ? 'active' : '' ?>">
              <span class="pwa-tile-icon"><?= Helpers::icon('palette', 22) ?></span>
              <span class="pwa-tile-label"><?= Helpers::e(ModuleManager::localizedName($allMods['theme'])) ?></span>
            </a>
          <?php endif; ?>
        <?php endif; ?>

        <?php if (Auth::can('seo', 'view')): ?>
          <a href="<?= Helpers::url('/ayarlar/seo') ?>" class="pwa-app-tile <?= $active === 'seo' ? 'active' : '' ?>">
            <span class="pwa-tile-icon"><?= Helpers::icon('globe', 22) ?></span>
            <span class="pwa-tile-label"><?= Helpers::e(ModuleManager::localizedName($allMods['seo'])) ?></span>
          </a>
        <?php endif; ?>

        <?php if (Auth::can('profile', 'view')): ?>
          <a href="<?= Helpers::url('/profil') ?>" class="pwa-app-tile <?= $active === 'profile' ? 'active' : '' ?>">
            <span class="pwa-tile-icon"><?= Helpers::icon('user', 22) ?></span>
            <span class="pwa-tile-label"><?= Helpers::e(ModuleManager::localizedName($allMods['profile'])) ?></span>
          </a>
        <?php endif; ?>
      </div>

      <div class="pwa-sheet-footer">
        <div class="lang-switcher" role="group">
          <a href="<?= Helpers::e(Helpers::langSwitchUrl('tr')) ?>" class="lang-btn <?= $locale === 'tr' ? 'active' : '' ?>">TR</a>
          <a href="<?= Helpers::e(Helpers::langSwitchUrl('en')) ?>" class="lang-btn <?= $locale === 'en' ? 'active' : '' ?>">EN</a>
        </div>
        <form action="<?= Helpers::url('/cikis') ?>" method="post">
          <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
          <button type="submit" class="btn btn-danger btn-sm">
            <?= Helpers::icon('logout', 15) ?> <?= Helpers::e(Helpers::t('nav.logout')) ?>
          </button>
        </form>
      </div>
    </div>
  </div>

  <div class="toast-container" id="toastContainer" aria-live="polite"></div>
  <script id="i18n-data" type="application/json"><?= json_encode(Lang::jsTranslations(), JSON_UNESCAPED_UNICODE) ?></script>
  <script type="module" src="<?= Helpers::asset('js/main.js') ?>"></script>
</body>
</html>
