<?php
declare(strict_types=1);

namespace App\Core;

final class ModuleManager
{
    private static ?array $modules = null;
    private static bool $synced = false;

    public static function modulesDir(): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'modules';
    }

    /**
     * Discover all self-contained modules under /modules/<slug>/module.json
     * and synchronize them with the `modules` DB table.
     */
    public static function discoverAndSync(): void
    {
        if (self::$synced) {
            return;
        }
        self::$synced = true;

        $dir = self::modulesDir();
        if (!is_dir($dir)) {
            return;
        }

        $pdo = Database::pdo();
        $existing = [];
        foreach ($pdo->query('SELECT slug FROM modules')->fetchAll() as $r) {
            $existing[$r['slug']] = true;
        }

        $insert = $pdo->prepare(
            'INSERT INTO modules (slug, name, name_tr, name_en, description, description_tr, description_en, icon, category, is_active, is_core, sort_order)
             VALUES (:slug, :name, :ntr, :nen, :desc, :dtr, :den, :icon, :cat, :act, 0, :ord)'
        );

        foreach (glob($dir . DIRECTORY_SEPARATOR . '*' . DIRECTORY_SEPARATOR . 'module.json') ?: [] as $manifestPath) {
            $json = json_decode((string)file_get_contents($manifestPath), true);
            if (!is_array($json) || empty($json['slug'])) {
                continue;
            }
            $slug = (string)$json['slug'];
            if (!isset($existing[$slug])) {
                $insert->execute([
                    ':slug' => $slug,
                    ':name' => (string)($json['name']['tr'] ?? $slug),
                    ':ntr'  => (string)($json['name']['tr'] ?? $slug),
                    ':nen'  => (string)($json['name']['en'] ?? $slug),
                    ':desc' => (string)($json['description']['tr'] ?? ''),
                    ':dtr'  => (string)($json['description']['tr'] ?? ''),
                    ':den'  => (string)($json['description']['en'] ?? ''),
                    ':icon' => (string)($json['icon'] ?? 'grid'),
                    ':cat'  => (string)($json['category'] ?? 'crm'),
                    ':act'  => isset($json['default_active']) ? ((int)(bool)$json['default_active']) : 1,
                    ':ord'  => (int)($json['sort_order'] ?? 50),
                ]);
                self::$modules = null;
            }
        }
    }

    /**
     * Load module manifests and register their routes cleanly onto Router.
     */
    public static function registerRoutes(Router $router): void
    {
        self::discoverAndSync();
        $dir = self::modulesDir();
        if (!is_dir($dir)) {
            return;
        }

        foreach (glob($dir . DIRECTORY_SEPARATOR . '*' . DIRECTORY_SEPARATOR . 'module.json') ?: [] as $manifestPath) {
            $manifest = json_decode((string)file_get_contents($manifestPath), true);
            if (!is_array($manifest) || empty($manifest['slug']) || empty($manifest['routes'])) {
                continue;
            }
            $slug = (string)$manifest['slug'];
            $controllerClass = 'Modules\\' . ucfirst($slug) . '\\Controller';
            foreach ($manifest['routes'] as $route) {
                $method = strtoupper((string)($route['method'] ?? 'GET'));
                $path   = (string)($route['path'] ?? '');
                $action = (string)($route['action'] ?? 'index');
                if ($path === '') {
                    continue;
                }
                if ($method === 'POST') {
                    $router->post($path, [$controllerClass, $action]);
                } else {
                    $router->get($path, [$controllerClass, $action]);
                }
            }
        }
    }

    public static function all(): array
    {
        self::discoverAndSync();
        if (self::$modules !== null) {
            return self::$modules;
        }
        $stmt = Database::pdo()->query('SELECT * FROM modules ORDER BY sort_order ASC, id ASC');
        $rows = $stmt->fetchAll();
        self::$modules = [];
        foreach ($rows as $row) {
            self::$modules[$row['slug']] = $row;
        }
        return self::$modules;
    }

    public static function localizedName(array $module): string
    {
        $lang = Lang::locale();
        if ($lang === 'en' && !empty($module['name_en'])) {
            return $module['name_en'];
        }
        return !empty($module['name_tr']) ? $module['name_tr'] : ($module['name'] ?? $module['slug']);
    }

    public static function localizedDescription(array $module): string
    {
        $lang = Lang::locale();
        if ($lang === 'en' && !empty($module['description_en'])) {
            return $module['description_en'];
        }
        return !empty($module['description_tr']) ? $module['description_tr'] : ($module['description'] ?? '');
    }

    public static function isActive(string $slug): bool
    {
        $all = self::all();
        return isset($all[$slug]) && (int)$all[$slug]['is_active'] === 1;
    }

    public static function setActive(string $slug, bool $active): bool
    {
        $stmt = Database::pdo()->prepare('UPDATE modules SET is_active = :a WHERE slug = :s');
        $ok = $stmt->execute([':a' => $active ? 1 : 0, ':s' => $slug]);
        self::$modules = null;
        return $ok;
    }

    public static function setAllActive(bool $active): bool
    {
        $stmt = Database::pdo()->prepare('UPDATE modules SET is_active = :a');
        $ok = $stmt->execute([':a' => $active ? 1 : 0]);
        self::$modules = null;
        return $ok;
    }

    public static function requireActive(string $slug, bool $json = false): void
    {
        if (!self::isActive($slug)) {
            if ($json) {
                Helpers::json(['ok' => false, 'message' => Lang::get('err.mod_disabled_desc', ['slug' => $slug])], 403);
            }
            http_response_code(403);
            View::render('errors/module_disabled', [
                'moduleSlug' => $slug,
                'pageTitle'  => Lang::get('err.mod_disabled_title'),
            ], Auth::check() ? 'app' : 'public');
            exit;
        }
    }
}
