<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Helpers;
use App\Core\Lang;

final class LanguageController
{
    public function switchLang(array $params): void
    {
        $lang = strtolower((string)($params['lang'] ?? 'tr'));
        if (!in_array($lang, Lang::SUPPORTED, true)) {
            $lang = 'tr';
        }
        Lang::setLocale($lang, true);

        $redirect = (string)($_GET['redirect'] ?? $_SERVER['HTTP_REFERER'] ?? '');
        $base = Helpers::basePath();

        // Only allow safe local redirects
        if ($redirect !== '' && str_starts_with($redirect, '/')) {
            header('Location: ' . $redirect);
            exit;
        }
        if ($redirect !== '' && str_contains($redirect, $_SERVER['HTTP_HOST'] ?? 'localhost')) {
            header('Location: ' . $redirect);
            exit;
        }
        Helpers::redirect($base ? '/' : '/');
    }
}
