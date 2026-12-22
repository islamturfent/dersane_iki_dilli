<?php
declare(strict_types=1);

namespace App\Core;

final class Settings
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $stmt = Database::pdo()->query('SELECT setting_key, setting_value FROM settings');
        $rows = $stmt->fetchAll();
        self::$cache = [];
        foreach ($rows as $row) {
            self::$cache[$row['setting_key']] = $row['setting_value'];
        }
        return self::$cache;
    }

    public static function get(string $key, string $default = ''): string
    {
        $all = self::all();
        return $all[$key] ?? $default;
    }

    public static function set(string $key, string $value, string $group = 'general'): void
    {
        $sql = 'INSERT INTO settings (setting_key, setting_value, setting_group)
                VALUES (:k, :v, :g)
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group)';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([':k' => $key, ':v' => $value, ':g' => $group]);
        if (self::$cache !== null) {
            self::$cache[$key] = $value;
        }
    }

    public static function setMany(array $pairs, string $group = 'general'): void
    {
        foreach ($pairs as $k => $v) {
            self::set((string)$k, (string)$v, $group);
        }
    }

    public static function themeCssVariables(): string
    {
        $dark = self::get('theme_dark_mode', '0') === '1';
        $primary = self::sanitizeColor(self::get('theme_primary', '#0079bf'), '#0079bf');
        $accent  = self::sanitizeColor(self::get('theme_accent', '#026aa7'), '#026aa7');
        $navbar  = self::sanitizeColor(self::get('theme_navbar', '#0f172a'), '#0f172a');
        $boardBg = self::sanitizeColor(self::get('theme_board_bg', '#0079bf'), '#0079bf');

        if ($dark) {
            $bg      = '#0b1120';
            $surface = '#162033';
            $text    = '#f1f5f9';
            $muted   = '#94a3b8';
            $border  = '#263449';
        } else {
            $bg      = self::sanitizeColor(self::get('theme_bg', '#f1f5f9'), '#f1f5f9');
            $surface = self::sanitizeColor(self::get('theme_surface', '#ffffff'), '#ffffff');
            $text    = self::sanitizeColor(self::get('theme_text', '#0f172a'), '#0f172a');
            $muted   = '#64748b';
            $border  = '#e2e8f0';
        }

        return ":root{"
            . "--color-primary:{$primary};"
            . "--color-accent:{$accent};"
            . "--color-navbar:{$navbar};"
            . "--color-bg:{$bg};"
            . "--color-surface:{$surface};"
            . "--color-text:{$text};"
            . "--color-muted:{$muted};"
            . "--color-border:{$border};"
            . "--color-board-bg:{$boardBg};"
            . "}";
    }

    public static function sanitizeColor(string $hex, string $fallback): string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', $hex) ? $hex : $fallback;
    }

    public static function seoForRoute(string $routePath): array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM seo_pages WHERE route_path = :r LIMIT 1');
        $stmt->execute([':r' => $routePath]);
        $page = $stmt->fetch();

        return [
            'title'       => ($page && $page['title']) ? $page['title'] : self::get('seo_site_title', 'AkademiPlus Dersane CRM'),
            'description' => ($page && $page['meta_description']) ? $page['meta_description'] : self::get('seo_meta_description', ''),
            'keywords'    => ($page && $page['meta_keywords']) ? $page['meta_keywords'] : self::get('seo_meta_keywords', ''),
            'og_title'    => ($page && $page['og_title']) ? $page['og_title'] : self::get('seo_site_title', 'AkademiPlus Dersane CRM'),
            'og_description' => ($page && $page['og_description']) ? $page['og_description'] : self::get('seo_meta_description', ''),
            'indexable'   => (self::get('seo_allow_indexing', '1') === '1') && (!$page || (int)$page['is_indexable'] === 1),
        ];
    }
}
