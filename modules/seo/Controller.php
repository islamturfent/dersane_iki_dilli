<?php
declare(strict_types=1);

namespace Modules\Seo;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Helpers;
use App\Core\Lang;
use App\Core\Settings;
use App\Core\View;

final class Controller
{
    public function index(): void
    {
        Auth::requirePermission('seo', 'view');
        $pages = Database::pdo()->query('SELECT * FROM seo_pages ORDER BY id ASC')->fetchAll();

        View::render('module:seo/index', [
            'pageTitle' => Lang::get('seo.title'),
            'activeNav' => 'seo',
            'settings'  => Settings::all(),
            'seoPages'  => $pages,
            'canEdit'   => Auth::can('seo', 'edit'),
        ]);
    }

    public function saveGeneral(): void
    {
        Auth::requirePermission('seo', 'edit');
        Auth::requireCsrf();

        Settings::setMany([
            'seo_site_title'       => trim((string)($_POST['seo_site_title'] ?? '')),
            'seo_meta_description' => trim((string)($_POST['seo_meta_description'] ?? '')),
            'seo_meta_keywords'    => trim((string)($_POST['seo_meta_keywords'] ?? '')),
            'seo_allow_indexing'   => isset($_POST['seo_allow_indexing']) ? '1' : '0',
            'seo_org_phone'        => trim((string)($_POST['seo_org_phone'] ?? '')),
            'seo_org_address'      => trim((string)($_POST['seo_org_address'] ?? '')),
        ], 'seo');

        Helpers::flash('success', Lang::get('seo.save_general'));
        Helpers::redirect('/ayarlar/seo');
    }

    public function savePage(): void
    {
        Auth::requirePermission('seo', 'edit');
        Auth::requireCsrf();

        $routePath = '/' . ltrim(trim((string)($_POST['route_path'] ?? '/')), '/');
        if ($routePath !== '/') {
            $routePath = rtrim($routePath, '/');
        }

        $sql = 'INSERT INTO seo_pages (route_path, title, meta_description, meta_keywords, og_title, og_description, is_indexable)
                VALUES (:rp, :t, :md, :mk, :ot, :od, :idx)
                ON DUPLICATE KEY UPDATE
                  title = VALUES(title),
                  meta_description = VALUES(meta_description),
                  meta_keywords = VALUES(meta_keywords),
                  og_title = VALUES(og_title),
                  og_description = VALUES(og_description),
                  is_indexable = VALUES(is_indexable)';
        Database::pdo()->prepare($sql)->execute([
            ':rp'  => $routePath,
            ':t'   => trim((string)($_POST['title'] ?? '')),
            ':md'  => trim((string)($_POST['meta_description'] ?? '')),
            ':mk'  => trim((string)($_POST['meta_keywords'] ?? '')),
            ':ot'  => trim((string)($_POST['og_title'] ?? '')),
            ':od'  => trim((string)($_POST['og_description'] ?? '')),
            ':idx' => isset($_POST['is_indexable']) ? 1 : 0,
        ]);

        Helpers::flash('success', $routePath . ' — ' . Lang::get('seo.save_page'));
        Helpers::redirect('/ayarlar/seo');
    }
}
