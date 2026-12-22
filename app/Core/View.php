<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $template, array $data = [], string $layout = 'app'): void
    {
        // Support modular templates: "module:kanban/index" -> /modules/kanban/views/index.php
        if (str_starts_with($template, 'module:')) {
            $rest = substr($template, 7);
            [$modSlug, $subView] = array_pad(explode('/', $rest, 2), 2, 'index');
            $viewPath = dirname(__DIR__, 2) . '/modules/' . $modSlug . '/views/' . $subView . '.php';
        } else {
            $viewPath = dirname(__DIR__) . '/Views/' . $template . '.php';
        }

        if (!is_file($viewPath)) {
            http_response_code(500);
            exit('View not found: ' . Helpers::e($template));
        }

        $currentUser = Auth::user();
        $modules = ModuleManager::all();
        $settings = Settings::all();
        $flash = Helpers::getFlash();

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        if ($layout === 'none') {
            echo $content;
            return;
        }

        $layoutPath = dirname(__DIR__) . '/Views/layouts/' . $layout . '.php';
        if (!is_file($layoutPath)) {
            echo $content;
            return;
        }

        require $layoutPath;
    }
}
