<?php
declare(strict_types=1);

$config = require __DIR__ . '/app/Config/config.php';
date_default_timezone_set($config['app']['timezone']);

if ($config['app']['debug']) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

// Framework-free PSR-4 style autoloader for App\* and Modules\*
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $relative = substr($class, 4);
        $file = __DIR__ . '/app/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require $file;
        }
        return;
    }

    if (str_starts_with($class, 'Modules\\')) {
        $relative = substr($class, 8);
        $parts = explode('\\', $relative);
        if (count($parts) >= 2) {
            $slug = strtolower($parts[0]);
            $rest = implode('/', array_slice($parts, 1));
            $file = __DIR__ . '/modules/' . $slug . '/' . $rest . '.php';
            if (is_file($file)) {
                require $file;
            }
        }
    }
});

use App\Core\Auth;
use App\Core\Database;
use App\Core\Lang;
use App\Core\ModuleManager;
use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\LanguageController;
use App\Controllers\PublicController;
use App\Controllers\SuperAdminController;

Database::connect($config['db']);
Auth::startSession();
Lang::boot();

$router = new Router();

// Core Bilingual Language Switcher (TR / EN)
$router->get('/dil/{lang}', [LanguageController::class, 'switchLang']);

// Core Public, SEO & PWA Routes
$router->get('/', [PublicController::class, 'home']);
$router->get('/programlar', [PublicController::class, 'programs']);
$router->get('/sitemap.xml', [PublicController::class, 'sitemap']);
$router->get('/robots.txt', [PublicController::class, 'robots']);
$router->get('/manifest.webmanifest', [PublicController::class, 'manifest']);
$router->get('/sw.js', [PublicController::class, 'serviceWorker']);
$router->get('/offline', [PublicController::class, 'offline']);

// Core Authentication Routes
$router->get('/giris', [AuthController::class, 'loginForm']);
$router->post('/giris', [AuthController::class, 'login']);
$router->post('/cikis', [AuthController::class, 'logout']);
$router->get('/cikis', [AuthController::class, 'logout']);

// Core Super Admin Module Control Center (can toggle ALL 11 modules Active/Inactive)
$router->get('/ayarlar/moduller', [SuperAdminController::class, 'modules']);
$router->post('/api/admin/modules/toggle', [SuperAdminController::class, 'toggleModule']);
$router->post('/api/admin/modules/toggle-all', [SuperAdminController::class, 'toggleAllModules']);

// Dynamically Discover & Register ALL Self-Contained Modules from /modules/*/module.json
ModuleManager::registerRoutes($router);

$router->dispatch();
