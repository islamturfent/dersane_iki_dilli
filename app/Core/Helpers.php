<?php
declare(strict_types=1);

namespace App\Core;

final class Helpers
{
    private static ?string $basePath = null;

    public static function basePath(): string
    {
        if (self::$basePath !== null) {
            return self::$basePath;
        }
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        $dir = str_replace('\\', '/', dirname($scriptName));
        self::$basePath = ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');
        return self::$basePath;
    }

    public static function url(string $path = '/'): string
    {
        $path = '/' . ltrim($path, '/');
        return self::basePath() . ($path === '/' ? '/' : $path);
    }

    public static function fullUrl(string $path = '/'): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . self::url($path);
    }

    public static function asset(string $path): string
    {
        return self::basePath() . '/assets/' . ltrim($path, '/');
    }

    public static function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function t(string $key, array $replace = []): string
    {
        return Lang::get($key, $replace);
    }

    public static function langSwitchUrl(string $lang): string
    {
        $returnTo = $_SERVER['REQUEST_URI'] ?? self::url('/');
        return self::url('/dil/' . $lang) . '?redirect=' . rawurlencode($returnTo);
    }

    public static function slugify(string $text): string
    {
        $tr = ['ç','Ç','ğ','Ğ','ı','İ','ö','Ö','ş','Ş','ü','Ü'];
        $en = ['c','c','g','g','i','i','o','o','s','s','u','u'];
        $text = str_replace($tr, $en, $text);
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        $text = trim($text, '-');
        return $text !== '' ? $text : 'kayit-' . time();
    }

    public static function initials(string $firstName, string $lastName = ''): string
    {
        $f = mb_strtoupper(mb_substr(trim($firstName), 0, 1, 'UTF-8'), 'UTF-8');
        $l = mb_strtoupper(mb_substr(trim($lastName), 0, 1, 'UTF-8'), 'UTF-8');
        return ($f . $l) ?: 'K';
    }

    public static function avatarUrl(?string $path): string
    {
        if (!$path) {
            return '';
        }
        return self::basePath() . '/' . ltrim($path, '/');
    }

    public static function faviconHref(): string
    {
        $custom = Settings::get('site_favicon', '');
        if ($custom !== '') {
            return self::avatarUrl($custom);
        }
        return self::asset('icons/icon-192.png');
    }

    public static function faviconMime(): string
    {
        $href = strtolower(self::faviconHref());
        if (str_ends_with($href, '.ico')) return 'image/x-icon';
        if (str_ends_with($href, '.svg')) return 'image/svg+xml';
        if (str_ends_with($href, '.webp')) return 'image/webp';
        if (str_ends_with($href, '.jpg') || str_ends_with($href, '.jpeg')) return 'image/jpeg';
        return 'image/png';
    }

    public static function siteLogoUrl(): string
    {
        $custom = Settings::get('site_logo', '');
        return $custom !== '' ? self::avatarUrl($custom) : '';
    }

    public static function formatMoney(float|string $amount): string
    {
        return number_format((float)$amount, 2, ',', '.') . ' ₺';
    }

    public static function formatDate(?string $date): string
    {
        if (!$date) {
            return '—';
        }
        $ts = strtotime($date);
        return $ts ? date('d.m.Y', $ts) : $date;
    }

    public static function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . self::url($path));
        exit;
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
    }

    public static function getFlash(): ?array
    {
        if (!isset($_SESSION['_flash'])) {
            return null;
        }
        $flash = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $flash;
    }

    /**
     * Render a crisp inline SVG icon (no icon library framework needed)
     */
    public static function icon(string $name, int $size = 18): string
    {
        $paths = [
            'home'      => '<path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
            'columns'   => '<rect x="3" y="3" width="5" height="18" rx="1"/><rect x="10" y="3" width="5" height="12" rx="1"/><rect x="17" y="3" width="4" height="15" rx="1"/>',
            'users'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'book'      => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
            'wallet'    => '<path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4z"/>',
            'shield'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
            'briefcase' => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
            'chart'     => '<path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
            'globe'     => '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
            'sliders'   => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
            'palette'   => '<circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.93 0 1.5-.67 1.5-1.5 0-.39-.15-.74-.39-1.01-.23-.26-.38-.61-.38-.99 0-.83.67-1.5 1.5-1.5H16c3.31 0 6-2.69 6-6 0-4.96-4.49-9-10-9z"/>',
            'user'      => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
            'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
            'plus'      => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
            'trash'     => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
            'edit'      => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
            'search'    => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
            'calendar'  => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
            'check'     => '<polyline points="20 6 9 17 4 12"/>',
            'camera'    => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
            'grid'      => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
            'clipboard' => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/><line x1="8" y1="12" x2="16" y2="12"/><line x1="8" y1="16" x2="13" y2="16"/>',
            'award'     => '<circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>',
            'message'   => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
            'heart'     => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>',
            'video'     => '<polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2"/>',
            'send'      => '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
            'bell'      => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
            'menu'      => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        ];
        $d = $paths[$name] ?? $paths['grid'];
        return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    }

    public static function unreadMessageCount(): int
    {
        $u = Auth::user();
        if (!$u || !ModuleManager::isActive('messages') || !Auth::can('messages', 'view')) {
            return 0;
        }
        $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = :id AND is_read = 0');
        $stmt->execute([':id' => (int)$u['id']]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Reusable Switch HTML Component (NO checkboxes anywhere in UI!)
     */
    public static function switchHtml(
        string $name,
        bool $checked = false,
        string $label = '',
        string $id = '',
        string $extraAttrs = '',
        string $value = '1'
    ): string {
        $idAttr = $id !== '' ? $id : 'sw_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $name) . '_' . bin2hex(random_bytes(3));
        $checkedAttr = $checked ? ' checked' : '';
        $ariaChecked = $checked ? 'true' : 'false';
        $labelSpan = $label !== '' ? '<span class="switch-label">' . self::e($label) . '</span>' : '';
        return '<label class="ui-switch" for="' . self::e($idAttr) . '">'
            . '<input type="checkbox" class="ui-switch-input" role="switch" aria-checked="' . $ariaChecked . '" id="' . self::e($idAttr) . '" name="' . self::e($name) . '" value="' . self::e($value) . '"' . $checkedAttr . ($extraAttrs ? ' ' . $extraAttrs : '') . '>'
            . '<span class="ui-switch-track" aria-hidden="true"><span class="ui-switch-thumb"></span></span>'
            . $labelSpan
            . '</label>';
    }
}
