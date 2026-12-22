<?php
declare(strict_types=1);

namespace Modules\Staff;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Helpers;
use App\Core\Lang;
use App\Core\Uploader;
use App\Core\View;

final class Controller
{
    public function index(): void
    {
        Auth::requirePermission('staff', 'view');
        $pdo = Database::pdo();

        $staff = $pdo->query(
            'SELECT u.*, r.name AS role_name, r.color AS role_color, r.is_super_admin
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             ORDER BY r.is_super_admin DESC, u.id ASC'
        )->fetchAll();

        $roles = $pdo->query('SELECT * FROM roles WHERE is_active = 1 ORDER BY is_super_admin DESC, id ASC')->fetchAll();

        View::render('module:staff/index', [
            'pageTitle' => Lang::get('staff.title'),
            'activeNav' => 'staff',
            'staff'     => $staff,
            'roles'     => $roles,
            'canCreate' => Auth::can('staff', 'create'),
            'canEdit'   => Auth::can('staff', 'edit'),
            'canDelete' => Auth::can('staff', 'delete'),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('staff', 'create');
        Auth::requireCsrf();

        $firstName = trim((string)($_POST['first_name'] ?? ''));
        $lastName  = trim((string)($_POST['last_name'] ?? ''));
        $email     = trim(mb_strtolower((string)($_POST['email'] ?? ''), 'UTF-8'));
        $password  = (string)($_POST['password'] ?? '');
        $roleId    = (int)($_POST['role_id'] ?? 0);

        if ($firstName === '' || $lastName === '' || $email === '' || strlen($password) < 6 || $roleId <= 0) {
            Helpers::flash('error', Lang::get('js.error_generic'));
            Helpers::redirect('/personel');
        }

        $pdo = Database::pdo();
        $rStmt = $pdo->prepare('SELECT is_super_admin FROM roles WHERE id = :id');
        $rStmt->execute([':id' => $roleId]);
        $r = $rStmt->fetch();
        if (!$r || ((int)$r['is_super_admin'] === 1 && !Auth::isSuperAdmin())) {
            Helpers::flash('error', Lang::get('auth.super_admin_only'));
            Helpers::redirect('/personel');
        }

        $chk = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :e');
        $chk->execute([':e' => $email]);
        if ((int)$chk->fetchColumn() > 0) {
            Helpers::flash('error', Lang::get('js.error_generic'));
            Helpers::redirect('/personel');
        }

        $avatarPath = '';
        try {
            if (!empty($_FILES['avatar']['name'])) {
                $avatarPath = Uploader::uploadAvatar($_FILES['avatar'], 'staff') ?? '';
            }
        } catch (\RuntimeException $e) {
            Helpers::flash('error', $e->getMessage());
            Helpers::redirect('/personel');
        }

        $pdo->prepare(
            'INSERT INTO users (role_id, first_name, last_name, email, password_hash, phone, title, branch, birth_date, address, bio, emergency_contact, avatar_path, preferred_lang, is_active)
             VALUES (:rid, :fn, :ln, :em, :pw, :ph, :ti, :br, :bd, :addr, :bio, :ec, :av, :pl, :act)'
        )->execute([
            ':rid'  => $roleId,
            ':fn'   => $firstName,
            ':ln'   => $lastName,
            ':em'   => $email,
            ':pw'   => password_hash($password, PASSWORD_BCRYPT),
            ':ph'   => trim((string)($_POST['phone'] ?? '')),
            ':ti'   => trim((string)($_POST['title'] ?? '')),
            ':br'   => trim((string)($_POST['branch'] ?? '')),
            ':bd'   => !empty($_POST['birth_date']) ? $_POST['birth_date'] : null,
            ':addr' => trim((string)($_POST['address'] ?? '')),
            ':bio'  => trim((string)($_POST['bio'] ?? '')),
            ':ec'   => trim((string)($_POST['emergency_contact'] ?? '')),
            ':av'   => $avatarPath,
            ':pl'   => Lang::locale(),
            ':act'  => isset($_POST['is_active']) ? 1 : 0,
        ]);

        Helpers::redirect('/personel');
    }

    public function update(array $params): void
    {
        Auth::requirePermission('staff', 'edit');
        Auth::requireCsrf();
        $id = (int)($params['id'] ?? 0);
        $pdo = Database::pdo();

        $curStmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $curStmt->execute([':id' => $id]);
        $current = $curStmt->fetch();
        if (!$current) {
            Helpers::redirect('/personel');
        }

        $roleId = (int)($_POST['role_id'] ?? $current['role_id']);
        $rStmt = $pdo->prepare('SELECT is_super_admin FROM roles WHERE id = :id');
        $rStmt->execute([':id' => $roleId]);
        $r = $rStmt->fetch();
        if ($r && (int)$r['is_super_admin'] === 1 && !Auth::isSuperAdmin()) {
            $roleId = (int)$current['role_id'];
        }

        $avatarPath = $current['avatar_path'];
        try {
            if (!empty($_FILES['avatar']['name'])) {
                $newAv = Uploader::uploadAvatar($_FILES['avatar'], 'staff');
                if ($newAv) {
                    Uploader::deleteOld($avatarPath);
                    $avatarPath = $newAv;
                }
            }
        } catch (\RuntimeException $e) {
            Helpers::flash('error', $e->getMessage());
            Helpers::redirect('/personel');
        }

        $isActive = ($id === (int)Auth::user()['id']) ? 1 : (isset($_POST['is_active']) ? 1 : 0);

        $sql = 'UPDATE users
                SET role_id = :rid, first_name = :fn, last_name = :ln, phone = :ph, title = :ti,
                    branch = :br, birth_date = :bd, address = :addr, bio = :bio,
                    emergency_contact = :ec, avatar_path = :av, is_active = :act';
        $bind = [
            ':rid'  => $roleId,
            ':fn'   => trim((string)($_POST['first_name'] ?? $current['first_name'])),
            ':ln'   => trim((string)($_POST['last_name'] ?? $current['last_name'])),
            ':ph'   => trim((string)($_POST['phone'] ?? '')),
            ':ti'   => trim((string)($_POST['title'] ?? '')),
            ':br'   => trim((string)($_POST['branch'] ?? '')),
            ':bd'   => !empty($_POST['birth_date']) ? $_POST['birth_date'] : null,
            ':addr' => trim((string)($_POST['address'] ?? '')),
            ':bio'  => trim((string)($_POST['bio'] ?? '')),
            ':ec'   => trim((string)($_POST['emergency_contact'] ?? '')),
            ':av'   => $avatarPath,
            ':act'  => $isActive,
            ':id'   => $id,
        ];

        $newPass = (string)($_POST['password'] ?? '');
        if ($newPass !== '' && strlen($newPass) >= 6) {
            $sql .= ', password_hash = :pw';
            $bind[':pw'] = password_hash($newPass, PASSWORD_BCRYPT);
        }
        $sql .= ' WHERE id = :id';

        $pdo->prepare($sql)->execute($bind);
        Helpers::redirect('/personel');
    }

    public function delete(array $params): void
    {
        Auth::requirePermission('staff', 'delete');
        Auth::requireCsrf();
        $id = (int)($params['id'] ?? 0);
        if ($id === (int)Auth::user()['id']) {
            Helpers::redirect('/personel');
        }
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT avatar_path FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if ($row) {
            Uploader::deleteOld($row['avatar_path']);
            $pdo->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $id]);
        }
        Helpers::redirect('/personel');
    }
}
