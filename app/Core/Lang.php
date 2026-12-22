<?php
declare(strict_types=1);

namespace App\Core;

final class Lang
{
    public const SUPPORTED = ['tr', 'en'];

    private static string $locale = 'tr';
    /** @var array<string, array<string, string>> */
    private static array $dict = [];

    public static function boot(): void
    {
        // 1) Explicit query param ?lang=tr|en
        if (isset($_GET['lang']) && in_array($_GET['lang'], self::SUPPORTED, true)) {
            self::setLocale((string)$_GET['lang'], true);
            return;
        }

        // 2) Session
        if (!empty($_SESSION['lang']) && in_array($_SESSION['lang'], self::SUPPORTED, true)) {
            self::$locale = (string)$_SESSION['lang'];
            return;
        }

        // 3) Cookie
        if (!empty($_COOKIE['dcrm_lang']) && in_array($_COOKIE['dcrm_lang'], self::SUPPORTED, true)) {
            self::$locale = (string)$_COOKIE['dcrm_lang'];
            $_SESSION['lang'] = self::$locale;
            return;
        }

        // 4) Logged-in user preference
        $user = Auth::user();
        if ($user && !empty($user['preferred_lang']) && in_array($user['preferred_lang'], self::SUPPORTED, true)) {
            self::$locale = (string)$user['preferred_lang'];
            $_SESSION['lang'] = self::$locale;
            return;
        }

        // 5) Default system setting
        $def = Settings::get('default_lang', 'tr');
        self::$locale = in_array($def, self::SUPPORTED, true) ? $def : 'tr';
        $_SESSION['lang'] = self::$locale;
    }

    public static function locale(): string
    {
        return self::$locale;
    }

    public static function setLocale(string $lang, bool $persistUser = true): void
    {
        if (!in_array($lang, self::SUPPORTED, true)) {
            $lang = 'tr';
        }
        self::$locale = $lang;
        $_SESSION['lang'] = $lang;
        if (!headers_sent()) {
            setcookie('dcrm_lang', $lang, [
                'expires'  => time() + 60 * 60 * 24 * 365,
                'path'     => Helpers::basePath() ?: '/',
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
        }
        if ($persistUser && Auth::check()) {
            $u = Auth::user();
            if ($u) {
                $stmt = Database::pdo()->prepare('UPDATE users SET preferred_lang = :l WHERE id = :id');
                $stmt->execute([':l' => $lang, ':id' => (int)$u['id']]);
            }
        }
    }

    public static function get(string $key, array $replace = []): string
    {
        $dict = self::dictionary(self::$locale);
        $text = $dict[$key] ?? self::dictionary('tr')[$key] ?? $key;
        foreach ($replace as $k => $v) {
            $text = str_replace(':' . $k, (string)$v, $text);
        }
        return $text;
    }

    public static function jsTranslations(): array
    {
        $keys = [
            'js.error_generic', 'js.module_updated', 'js.modules_bulk_updated',
            'js.payment_paid_toast', 'js.payment_pending_toast', 'js.preset_previewed',
            'js.card_moved', 'js.card_added', 'js.card_updated', 'js.card_deleted',
            'js.list_deleted', 'js.comment_added', 'js.confirm_delete_list',
            'js.confirm_delete_card', 'js.no_checklists', 'js.no_comments',
            'common.active', 'common.passive', 'common.paid', 'common.pending',
            'common.delete', 'priority.normal', 'pwa.installed_toast', 'exams.confirm_finish', 'msg.new_toast',
        ];
        $out = [];
        foreach ($keys as $k) {
            $out[$k] = self::get($k);
        }
        return $out;
    }

    private static function dictionary(string $locale): array
    {
        if (!isset(self::$dict[$locale])) {
            $path = dirname(__DIR__) . '/Lang/' . $locale . '.php';
            self::$dict[$locale] = is_file($path) ? (array)(require $path) : [];
        }
        return self::$dict[$locale];
    }
}
