<?php
declare(strict_types=1);

namespace Modules\Roles;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Helpers;
use App\Core\Lang;
use App\Core\ModuleManager;
use App\Core\View;

final class Controller
{
    public function index(): void
    {
        Auth::requirePermission('roles', 'view');
        $pdo = Database::pdo();

        $roles = $pdo->query(
            'SELECT r.*, (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) AS user_count
             FROM roles r
             ORDER BY r.is_super_admin DESC, r.is_system DESC, r.id ASC'
        )->fetchAll();

        $permRows = $pdo->query('SELECT * FROM role_permissions')->fetchAll();
        $permsByRole = [];
        foreach ($permRows as $pr) {
            $permsByRole[(int)$pr['role_id']][$pr['module_slug']] = $pr;
        }

        View::render('module:roles/index', [
            'pageTitle'   => Lang::get('roles.title'),
            'activeNav'   => 'roles',
            'roles'       => $roles,
            'allModules'  => ModuleManager::all(),
            'permsByRole' => $permsByRole,
            'canCreate'   => Auth::can('roles', 'create'),
            'canEdit'     => Auth::can('roles', 'edit'),
            'canDelete'   => Auth::can('roles', 'delete'),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('roles', 'create');
        Auth::requireCsrf();

        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '') {
            Helpers::redirect('/roller');
        }

        $slug = Helpers::slugify($name);
        $pdo = Database::pdo();
        $exists = $pdo->prepare('SELECT COUNT(*) FROM roles WHERE slug = :s');
        $exists->execute([':s' => $slug]);
        if ((int)$exists->fetchColumn() > 0) {
            $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        }

        $color = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($_POST['color'] ?? '')) ? $_POST['color'] : '#0284c7';
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $pdo->prepare(
            'INSERT INTO roles (slug, name, description, color, is_system, is_super_admin, is_active)
             VALUES (:slug, :name, :desc, :color, 0, 0, :act)'
        )->execute([
            ':slug'  => $slug,
            ':name'  => $name,
            ':desc'  => trim((string)($_POST['description'] ?? '')),
            ':color' => $color,
            ':act'   => $isActive,
        ]);
        $roleId = (int)$pdo->lastInsertId();
        $this->saveRolePermissions($roleId, $_POST['perms'] ?? []);

        Helpers::flash('success', $name . ' — ' . Lang::get('roles.create_btn'));
        Helpers::redirect('/roller');
    }

    public function update(array $params): void
    {
        Auth::requirePermission('roles', 'edit');
        Auth::requireCsrf();
        $id = (int)($params['id'] ?? 0);
        $pdo = Database::pdo();

        $curStmt = $pdo->prepare('SELECT * FROM roles WHERE id = :id LIMIT 1');
        $curStmt->execute([':id' => $id]);
        $role = $curStmt->fetch();
        if (!$role || (int)$role['is_super_admin'] === 1) {
            Helpers::redirect('/roller');
        }

        $color = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($_POST['color'] ?? '')) ? $_POST['color'] : $role['color'];
        $pdo->prepare('UPDATE roles SET name = :n, description = :d, color = :c, is_active = :a WHERE id = :id')->execute([
            ':n'  => trim((string)($_POST['name'] ?? $role['name'])),
            ':d'  => trim((string)($_POST['description'] ?? '')),
            ':c'  => $color,
            ':a'  => isset($_POST['is_active']) ? 1 : 0,
            ':id' => $id,
        ]);

        $this->saveRolePermissions($id, $_POST['perms'] ?? []);
        Helpers::flash('success', Lang::get('roles.save_perms'));
        Helpers::redirect('/roller');
    }

    public function delete(array $params): void
    {
        Auth::requirePermission('roles', 'delete');
        Auth::requireCsrf();
        $id = (int)($params['id'] ?? 0);
        $pdo = Database::pdo();

        $stmt = $pdo->prepare('SELECT * FROM roles WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $role = $stmt->fetch();
        if (!$role || (int)$role['is_system'] === 1 || (int)$role['is_super_admin'] === 1) {
            Helpers::redirect('/roller');
        }

        $cnt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE role_id = :id');
        $cnt->execute([':id' => $id]);
        if ((int)$cnt->fetchColumn() > 0) {
            Helpers::flash('error', Lang::get('js.error_generic'));
            Helpers::redirect('/roller');
        }

        $pdo->prepare('DELETE FROM roles WHERE id = :id')->execute([':id' => $id]);
        Helpers::redirect('/roller');
    }

    private function saveRolePermissions(int $roleId, array $perms): void
    {
        $pdo = Database::pdo();
        $modules = ModuleManager::all();
        $sql = 'INSERT INTO role_permissions (role_id, module_slug, can_view, can_create, can_edit, can_delete)
                VALUES (:rid, :ms, :v, :c, :e, :d)
                ON DUPLICATE KEY UPDATE
                  can_view = VALUES(can_view),
                  can_create = VALUES(can_create),
                  can_edit = VALUES(can_edit),
                  can_delete = VALUES(can_delete)';
        $stmt = $pdo->prepare($sql);

        foreach ($modules as $slug => $mod) {
            $mp = is_array($perms[$slug] ?? null) ? $perms[$slug] : [];
            $stmt->execute([
                ':rid' => $roleId,
                ':ms'  => $slug,
                ':v'   => !empty($mp['view']) ? 1 : 0,
                ':c'   => !empty($mp['create']) ? 1 : 0,
                ':e'   => !empty($mp['edit']) ? 1 : 0,
                ':d'   => !empty($mp['delete']) ? 1 : 0,
            ]);
        }
    }
}
