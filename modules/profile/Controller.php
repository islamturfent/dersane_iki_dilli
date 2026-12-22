<?php
declare(strict_types=1);

namespace Modules\Profile;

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
        Auth::requirePermission('profile', 'view');
        $user = Auth::user();
        View::render('module:profile/index', [
            'pageTitle' => Lang::get('profile.title'),
            'activeNav' => 'profile',
            'profile'   => $user,
        ]);
    }

    public function update(): void
    {
        Auth::requirePermission('profile', 'edit');
        Auth::requireCsrf();
        $user = Auth::user();
        $id = (int)$user['id'];

        $firstName = trim((string)($_POST['first_name'] ?? ''));
        $lastName  = trim((string)($_POST['last_name'] ?? ''));
        if ($firstName === '' || $lastName === '') {
            Helpers::flash('error', Lang::get('js.error_generic'));
            Helpers::redirect('/profil');
        }

        $avatarPath = $user['avatar_path'] ?? '';

        try {
            if (!empty($_FILES['avatar']['name'])) {
                $uploaded = Uploader::uploadAvatar($_FILES['avatar'], 'user_' . $id);
                if ($uploaded) {
                    Uploader::deleteOld($avatarPath);
                    $avatarPath = $uploaded;
                }
            }
        } catch (\RuntimeException $e) {
            Helpers::flash('error', $e->getMessage());
            Helpers::redirect('/profil');
        }

        $prefLang = in_array($_POST['preferred_lang'] ?? 'tr', Lang::SUPPORTED, true) ? (string)$_POST['preferred_lang'] : 'tr';

        Database::pdo()->prepare(
            'UPDATE users
             SET first_name = :fn, last_name = :ln, phone = :ph, title = :ti, branch = :br,
                 birth_date = :bd, national_id = :nid, address = :addr, bio = :bio,
                 emergency_contact = :ec, avatar_path = :av, preferred_lang = :pl, notify_email = :ne, notify_board = :nb
             WHERE id = :id'
        )->execute([
            ':fn'   => $firstName,
            ':ln'   => $lastName,
            ':ph'   => trim((string)($_POST['phone'] ?? '')),
            ':ti'   => trim((string)($_POST['title'] ?? '')),
            ':br'   => trim((string)($_POST['branch'] ?? '')),
            ':bd'   => !empty($_POST['birth_date']) ? $_POST['birth_date'] : null,
            ':nid'  => trim((string)($_POST['national_id'] ?? '')),
            ':addr' => trim((string)($_POST['address'] ?? '')),
            ':bio'  => trim((string)($_POST['bio'] ?? '')),
            ':ec'   => trim((string)($_POST['emergency_contact'] ?? '')),
            ':av'   => $avatarPath,
            ':pl'   => $prefLang,
            ':ne'   => isset($_POST['notify_email']) ? 1 : 0,
            ':nb'   => isset($_POST['notify_board']) ? 1 : 0,
            ':id'   => $id,
        ]);

        Lang::setLocale($prefLang, false);
        Helpers::flash('success', Lang::get('profile.save_btn'));
        Helpers::redirect('/profil');
    }

    public function updatePassword(): void
    {
        Auth::requirePermission('profile', 'edit');
        Auth::requireCsrf();
        $user = Auth::user();

        $current = (string)($_POST['current_password'] ?? '');
        $next    = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if (!password_verify($current, $user['password_hash']) || strlen($next) < 6 || $next !== $confirm) {
            Helpers::flash('error', Lang::get('js.error_generic'));
            Helpers::redirect('/profil');
        }

        Database::pdo()->prepare('UPDATE users SET password_hash = :pw WHERE id = :id')->execute([
            ':pw' => password_hash($next, PASSWORD_BCRYPT),
            ':id' => (int)$user['id'],
        ]);

        Helpers::flash('success', Lang::get('profile.update_pass_btn'));
        Helpers::redirect('/profil');
    }
}
