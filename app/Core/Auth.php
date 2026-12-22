<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private const REMEMBER_COOKIE = 'DCRM_REMEMBER';
    private const INDEFINITE_TTL  = 315360000; // 10 years, auto-renewed on every visit

    private static ?array $currentUser = null;
    private static ?array $permissions = null;

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.gc_maxlifetime', '2592000'); // 30 days PHP session GC
            session_name('DCRM_SESS');
            session_set_cookie_params([
                'lifetime' => 2592000,
                'path'     => Helpers::basePath() ?: '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
    }

    public static function csrfToken(): string
    {
        self::startSession();
        return $_SESSION['_csrf'];
    }

    public static function verifyCsrf(?string $token = null): bool
    {
        self::startSession();
        $incoming = $token
            ?? ($_POST['_csrf'] ?? null)
            ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        return is_string($incoming) && hash_equals($_SESSION['_csrf'], $incoming);
    }

    public static function requireCsrf(bool $json = false): void
    {
        if (!self::verifyCsrf()) {
            if ($json) {
                Helpers::json(['ok' => false, 'message' => Lang::get('auth.csrf_error')], 419);
            }
            Helpers::flash('error', Lang::get('auth.csrf_error'));
            Helpers::redirect('/panel');
        }
    }

    public static function attempt(string $email, string $password, bool $remember = true): bool
    {
        $sql = 'SELECT u.*, r.slug AS role_slug, r.name AS role_name, r.color AS role_color, r.is_super_admin, r.is_active AS role_active
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id
                WHERE u.email = :email LIMIT 1';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([':email' => trim(mb_strtolower($email, 'UTF-8'))]);
        $user = $stmt->fetch();

        if (!$user || (int)$user['is_active'] !== 1 || (int)$user['role_active'] !== 1) {
            return false;
        }
        if (!password_verify($password, $user['password_hash'])) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        self::$currentUser = $user;
        self::$permissions = null;

        if ($remember) {
            self::issuePersistentToken((int)$user['id']);
        } else {
            self::clearRememberCookie();
        }

        if (!empty($user['preferred_lang']) && in_array($user['preferred_lang'], Lang::SUPPORTED, true)) {
            Lang::setLocale((string)$user['preferred_lang'], false);
        }

        Database::pdo()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')
            ->execute([':id' => $user['id']]);

        return true;
    }

    /**
     * Issue a secure, indefinite (non-expiring DB token + 10-year rolling HttpOnly cookie)
     */
    private static function issuePersistentToken(int $userId): void
    {
        $selector  = bin2hex(random_bytes(12)); // 24 hex chars
        $validator = bin2hex(random_bytes(32)); // 64 hex chars
        $hash      = hash('sha256', $validator);
        $ua        = mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250, 'UTF-8');

        Database::pdo()->prepare(
            'INSERT INTO user_remember_tokens (user_id, selector, validator_hash, user_agent, last_used_at)
             VALUES (:uid, :sel, :vh, :ua, NOW())'
        )->execute([
            ':uid' => $userId,
            ':sel' => $selector,
            ':vh'  => $hash,
            ':ua'  => $ua,
        ]);

        self::setRememberCookie($selector . ':' . $validator);
    }

    private static function setRememberCookie(string $value): void
    {
        if (headers_sent()) {
            return;
        }
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        setcookie(self::REMEMBER_COOKIE, $value, [
            'expires'  => time() + self::INDEFINITE_TTL,
            'path'     => Helpers::basePath() ?: '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::REMEMBER_COOKIE] = $value;
    }

    private static function clearRememberCookie(): void
    {
        if (!empty($_COOKIE[self::REMEMBER_COOKIE])) {
            $parts = explode(':', (string)$_COOKIE[self::REMEMBER_COOKIE], 2);
            if (!empty($parts[0])) {
                Database::pdo()->prepare('DELETE FROM user_remember_tokens WHERE selector = :sel')
                    ->execute([':sel' => $parts[0]]);
            }
        }
        if (!headers_sent()) {
            setcookie(self::REMEMBER_COOKIE, '', [
                'expires'  => time() - 3600,
                'path'     => Helpers::basePath() ?: '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        unset($_COOKIE[self::REMEMBER_COOKIE]);
    }

    /**
     * Automatically restore user session indefinitely from persistent cookie if PHP session ended.
     */
    private static function restoreFromRememberCookie(): ?int
    {
        $raw = (string)($_COOKIE[self::REMEMBER_COOKIE] ?? '');
        if ($raw === '' || !str_contains($raw, ':')) {
            return null;
        }

        [$selector, $validator] = explode(':', $raw, 2);
        if ($selector === '' || $validator === '') {
            return null;
        }

        $stmt = Database::pdo()->prepare('SELECT * FROM user_remember_tokens WHERE selector = :sel LIMIT 1');
        $stmt->execute([':sel' => $selector]);
        $row = $stmt->fetch();
        if (!$row) {
            self::clearRememberCookie();
            return null;
        }

        $calcHash = hash('sha256', $validator);
        if (!hash_equals($row['validator_hash'], $calcHash)) {
            Database::pdo()->prepare('DELETE FROM user_remember_tokens WHERE id = :id')->execute([':id' => $row['id']]);
            self::clearRememberCookie();
            return null;
        }

        // Valid persistent token: restore session & roll cookie expiry forward for another 10 years
        $userId = (int)$row['user_id'];
        $_SESSION['user_id'] = $userId;
        Database::pdo()->prepare('UPDATE user_remember_tokens SET last_used_at = NOW() WHERE id = :id')
            ->execute([':id' => $row['id']]);
        self::setRememberCookie($raw);

        return $userId;
    }

    public static function logout(): void
    {
        self::startSession();
        self::clearRememberCookie();
        $lang = $_SESSION['lang'] ?? 'tr';
        $_SESSION = ['lang' => $lang];
        session_regenerate_id(true);
        self::$currentUser = null;
        self::$permissions = null;
    }

    public static function user(): ?array
    {
        if (self::$currentUser !== null) {
            return self::$currentUser;
        }

        $userId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : self::restoreFromRememberCookie();
        if (!$userId) {
            return null;
        }

        $sql = 'SELECT u.*, r.slug AS role_slug, r.name AS role_name, r.color AS role_color, r.is_super_admin, r.is_active AS role_active
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id
                WHERE u.id = :id AND u.is_active = 1 LIMIT 1';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();
        if (!$user || (int)$user['role_active'] !== 1) {
            unset($_SESSION['user_id']);
            self::clearRememberCookie();
            return null;
        }

        self::$currentUser = $user;
        return self::$currentUser;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isSuperAdmin(): bool
    {
        $u = self::user();
        return $u !== null && (int)$u['is_super_admin'] === 1;
    }

    public static function isStudent(): bool
    {
        $u = self::user();
        return $u !== null && ($u['role_slug'] ?? '') === 'ogrenci';
    }

    public static function studentRecord(): ?array
    {
        $u = self::user();
        if (!$u) {
            return null;
        }
        $stmt = Database::pdo()->prepare('SELECT * FROM students WHERE user_id = :uid LIMIT 1');
        $stmt->execute([':uid' => (int)$u['id']]);
        $stu = $stmt->fetch();
        if ($stu) {
            return $stu;
        }
        // Fallback match by email if user_id not manually linked yet
        $stmt2 = Database::pdo()->prepare('SELECT * FROM students WHERE email = :em LIMIT 1');
        $stmt2->execute([':em' => $u['email']]);
        $stu2 = $stmt2->fetch();
        return $stu2 ?: null;
    }

    public static function requireLogin(bool $json = false): void
    {
        if (!self::check()) {
            if ($json) {
                Helpers::json(['ok' => false, 'message' => Lang::get('auth.login_required')], 401);
            }
            Helpers::redirect('/giris');
        }
    }

    public static function requireSuperAdmin(bool $json = false): void
    {
        self::requireLogin($json);
        if (!self::isSuperAdmin()) {
            if ($json) {
                Helpers::json(['ok' => false, 'message' => Lang::get('auth.super_admin_only')], 403);
            }
            Helpers::flash('error', Lang::get('auth.super_admin_only'));
            Helpers::redirect(self::firstAccessiblePath());
        }
    }

    public static function can(string $moduleSlug, string $action = 'view'): bool
    {
        $u = self::user();
        if (!$u) {
            return false;
        }
        if (!ModuleManager::isActive($moduleSlug)) {
            return false;
        }
        if ((int)$u['is_super_admin'] === 1) {
            return true;
        }

        if (self::$permissions === null) {
            $stmt = Database::pdo()->prepare('SELECT * FROM role_permissions WHERE role_id = :rid');
            $stmt->execute([':rid' => (int)$u['role_id']]);
            self::$permissions = [];
            foreach ($stmt->fetchAll() as $row) {
                self::$permissions[$row['module_slug']] = $row;
            }
        }

        $col = match ($action) {
            'create' => 'can_create',
            'edit'   => 'can_edit',
            'delete' => 'can_delete',
            default  => 'can_view',
        };

        return isset(self::$permissions[$moduleSlug]) && (int)self::$permissions[$moduleSlug][$col] === 1;
    }

    public static function requirePermission(string $moduleSlug, string $action = 'view', bool $json = false): void
    {
        self::requireLogin($json);
        ModuleManager::requireActive($moduleSlug, $json);
        if (!self::can($moduleSlug, $action)) {
            if ($json) {
                Helpers::json(['ok' => false, 'message' => Lang::get('auth.no_permission')], 403);
            }
            Helpers::flash('error', Lang::get('auth.no_permission'));
            Helpers::redirect(self::firstAccessiblePath());
        }
    }

    public static function firstAccessiblePath(): string
    {
        if (self::isStudent() && self::can('portal', 'view')) {
            return '/ogrenci-paneli';
        }
        $map = [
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
            'profile'   => '/profil',
            'seo'       => '/ayarlar/seo',
            'theme'     => '/ayarlar/tema',
        ];
        foreach ($map as $slug => $path) {
            if (self::can($slug, 'view')) {
                return $path;
            }
        }
        return self::isSuperAdmin() ? '/ayarlar/moduller' : '/';
    }
}
