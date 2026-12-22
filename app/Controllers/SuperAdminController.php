<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\Lang;
use App\Core\ModuleManager;
use App\Core\View;

/**
 * Süper Admin Sistem Modül Kontrol Merkezi
 * Tüm 11 modülü tek tek veya toplu olarak Aktif/Pasif yapar.
 */
final class SuperAdminController
{
    public function modules(): void
    {
        Auth::requireSuperAdmin();
        View::render('admin/modules', [
            'pageTitle'  => Lang::get('modules.title'),
            'activeNav'  => 'admin_modules',
            'allModules' => ModuleManager::all(),
        ]);
    }

    public function toggleModule(): void
    {
        Auth::requireSuperAdmin(true);
        Auth::requireCsrf(true);
        $data = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;

        $slug = trim((string)($data['slug'] ?? ''));
        $active = !empty($data['is_active']);

        $all = ModuleManager::all();
        if (!isset($all[$slug])) {
            Helpers::json(['ok' => false, 'message' => Lang::get('js.error_generic')], 404);
        }

        ModuleManager::setActive($slug, $active);
        $modName = ModuleManager::localizedName($all[$slug]);
        $stateWord = $active ? mb_strtolower(Lang::get('common.active'), 'UTF-8') : mb_strtolower(Lang::get('common.passive'), 'UTF-8');

        Helpers::json([
            'ok'        => true,
            'slug'      => $slug,
            'is_active' => $active ? 1 : 0,
            'message'   => Lang::get('modules.toggled_msg', ['name' => $modName, 'state' => $stateWord]),
        ]);
    }

    public function toggleAllModules(): void
    {
        Auth::requireSuperAdmin(true);
        Auth::requireCsrf(true);
        $data = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;

        $active = !empty($data['is_active']);
        ModuleManager::setAllActive($active);
        $stateWord = $active ? mb_strtolower(Lang::get('common.active'), 'UTF-8') : mb_strtolower(Lang::get('common.passive'), 'UTF-8');

        Helpers::json([
            'ok'        => true,
            'is_active' => $active ? 1 : 0,
            'message'   => Lang::get('modules.bulk_done', ['state' => $stateWord]),
        ]);
    }
}
