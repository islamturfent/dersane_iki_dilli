<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Helpers;
use App\Core\ModuleManager;
use App\Core\Settings;
use App\Core\View;

final class PublicController
{
    public function home(): void
    {
        $courses = [];
        if (ModuleManager::isActive('courses')) {
            $courses = Database::pdo()->query(
                'SELECT c.*, CONCAT(u.first_name, " ", u.last_name) AS teacher_name
                 FROM courses c
                 LEFT JOIN users u ON u.id = c.teacher_id
                 WHERE c.is_active = 1
                 ORDER BY c.id ASC LIMIT 6'
            )->fetchAll();
        }

        $seo = Settings::seoForRoute('/');
        View::render('public/home', [
            'seo'         => $seo,
            'courses'     => $courses,
            'activeRoute' => '/',
        ], 'public');
    }

    public function programs(): void
    {
        ModuleManager::requireActive('courses');
        $courses = Database::pdo()->query(
            'SELECT c.*, CONCAT(u.first_name, " ", u.last_name) AS teacher_name,
                    (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = "aktif") AS enrolled_count
             FROM courses c
             LEFT JOIN users u ON u.id = c.teacher_id
             WHERE c.is_active = 1
             ORDER BY c.exam_type ASC, c.id ASC'
        )->fetchAll();

        $seo = Settings::seoForRoute('/programlar');
        View::render('public/programs', [
            'seo'         => $seo,
            'courses'     => $courses,
            'activeRoute' => '/programlar',
        ], 'public');
    }

    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $urls = [
            ['loc' => Helpers::fullUrl('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => Helpers::fullUrl('/programlar'), 'priority' => '0.9', 'changefreq' => 'weekly'],
        ];

        $courses = Database::pdo()->query('SELECT slug, created_at FROM courses WHERE is_active = 1')->fetchAll();
        foreach ($courses as $c) {
            $urls[] = [
                'loc'        => Helpers::fullUrl('/programlar#' . $c['slug']),
                'priority'   => '0.7',
                'changefreq' => 'monthly',
                'lastmod'    => date('Y-m-d', strtotime($c['created_at'])),
            ];
        }

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach ($urls as $u) {
            echo "  <url>\n";
            echo "    <loc>" . Helpers::e($u['loc']) . "</loc>\n";
            echo "    <xhtml:link rel=\"alternate\" hreflang=\"tr\" href=\"" . Helpers::e($u['loc'] . (str_contains($u['loc'], '?') ? '&' : '?') . 'lang=tr') . "\"/>\n";
            echo "    <xhtml:link rel=\"alternate\" hreflang=\"en\" href=\"" . Helpers::e($u['loc'] . (str_contains($u['loc'], '?') ? '&' : '?') . 'lang=en') . "\"/>\n";
            if (!empty($u['lastmod'])) {
                echo "    <lastmod>" . $u['lastmod'] . "</lastmod>\n";
            }
            echo "    <changefreq>" . $u['changefreq'] . "</changefreq>\n";
            echo "    <priority>" . $u['priority'] . "</priority>\n";
            echo "  </url>\n";
        }
        echo '</urlset>';
        exit;
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        $allow = Settings::get('seo_allow_indexing', '1') === '1';
        echo "User-agent: *\n";
        if ($allow) {
            echo "Allow: /\n";
            echo "Allow: /programlar\n";
            echo "Disallow: /panel\n";
            echo "Disallow: /api/\n";
            echo "Disallow: /ayarlar/\n";
            echo "Sitemap: " . Helpers::fullUrl('/sitemap.xml') . "\n";
        } else {
            echo "Disallow: /\n";
        }
        exit;
    }

    /**
     * Dynamic PWA Web App Manifest
     * Starts installed PWA directly on /giris?source=pwa (auto-enters CRM if persistent session exists)
     */
    public function manifest(): void
    {
        header('Content-Type: application/manifest+json; charset=utf-8');
        header('Cache-Control: no-cache');

        $siteName = Settings::get('site_name', 'AkademiPlus Dersane CRM');
        $shortName = mb_substr($siteName, 0, 18, 'UTF-8');
        $themeColor = Settings::sanitizeColor(Settings::get('theme_primary', '#0079bf'), '#0079bf');
        $bgColor = Settings::sanitizeColor(Settings::get('theme_navbar', '#0f172a'), '#0f172a');
        $scope = Helpers::url('/');

        $manifest = [
            'id'               => Helpers::url('/giris?source=pwa'),
            'name'             => $siteName,
            'short_name'       => $shortName,
            'description'      => Settings::get('seo_meta_description', 'Dersane CRM'),
            'start_url'        => Helpers::url('/giris?source=pwa'),
            'scope'            => $scope,
            'display'          => 'standalone',
            'display_override' => ['standalone', 'minimal-ui'],
            'orientation'      => 'portrait-primary',
            'theme_color'      => $themeColor,
            'background_color' => $bgColor,
            'lang'             => \App\Core\Lang::locale(),
            'icons'            => [
                [
                    'src'     => Helpers::asset('icons/icon-192.png'),
                    'sizes'   => '192x192',
                    'type'    => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src'     => Helpers::asset('icons/icon-512.png'),
                    'sizes'   => '512x512',
                    'type'    => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src'     => Helpers::asset('icons/icon-maskable-512.png'),
                    'sizes'   => '512x512',
                    'type'    => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
            'shortcuts' => [
                [
                    'name'       => 'Kanban',
                    'short_name' => 'Kanban',
                    'url'        => Helpers::url('/pano'),
                    'icons'      => [['src' => Helpers::asset('icons/icon-192.png'), 'sizes' => '192x192']],
                ],
                [
                    'name'       => 'Panel',
                    'short_name' => 'Panel',
                    'url'        => Helpers::url('/panel'),
                    'icons'      => [['src' => Helpers::asset('icons/icon-192.png'), 'sizes' => '192x192']],
                ],
            ],
        ];

        echo json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Dynamic Vanilla Service Worker scoped to the app base path
     */
    public function serviceWorker(): void
    {
        header('Content-Type: application/javascript; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Service-Worker-Allowed: ' . Helpers::url('/'));

        $offlineUrl = Helpers::url('/offline');
        $precache = json_encode([
            $offlineUrl,
            Helpers::asset('css/app.css'),
            Helpers::asset('js/main.js'),
            Helpers::asset('js/exams.js'),
            Helpers::asset('js/portal_chat_guidance.js'),
            Helpers::asset('js/pwa.js'),
            Helpers::asset('js/ui.js'),
            Helpers::asset('js/api.js'),
            Helpers::asset('js/i18n.js'),
            Helpers::asset('icons/icon-192.png'),
            Helpers::asset('icons/icon-512.png'),
        ], JSON_UNESCAPED_SLASHES);

        echo <<<JS
const CACHE_NAME = 'dcrm-pwa-v13';
const OFFLINE_URL = '{$offlineUrl}';
const PRECACHE_ASSETS = {$precache};

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE_ASSETS)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;
  if (url.pathname.includes('/api/')) return;

  // Navigation requests: network-first, fallback to offline screen
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() => caches.match(OFFLINE_URL))
    );
    return;
  }

  // Static assets: stale-while-revalidate
  if (url.pathname.includes('/assets/')) {
    event.respondWith(
      caches.match(req).then((cached) => {
        const fetched = fetch(req).then((res) => {
          if (res && res.status === 200) {
            const copy = res.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(req, copy));
          }
          return res;
        }).catch(() => cached);
        return cached || fetched;
      })
    );
  }
});
JS;
        exit;
    }

    public function offline(): void
    {
        View::render('errors/offline', [
            'pageTitle' => \App\Core\Lang::get('pwa.offline_title'),
        ], 'public');
    }
}
