<?php
declare(strict_types=1);

namespace Modules\Theme;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\Lang;
use App\Core\ModuleManager;
use App\Core\Settings;
use App\Core\Uploader;
use App\Core\View;

final class Controller
{
    public function index(): void
    {
        Auth::requireSuperAdmin();
        ModuleManager::requireActive('theme');
        View::render('module:theme/index', [
            'pageTitle' => Lang::get('theme.title'),
            'activeNav' => 'theme',
            'settings'  => Settings::all(),
        ]);
    }

    public function save(): void
    {
        Auth::requireSuperAdmin();
        ModuleManager::requireActive('theme');
        Auth::requireCsrf();

        $logoPath = Settings::get('site_logo', '');
        $faviconPath = Settings::get('site_favicon', '');

        if (!empty($_POST['remove_logo'])) {
            Uploader::deleteOld($logoPath);
            $logoPath = '';
        }
        if (!empty($_POST['remove_favicon'])) {
            Uploader::deleteOld($faviconPath);
            $faviconPath = '';
        }

        try {
            if (!empty($_FILES['site_logo']['name'])) {
                $uploadedLogo = Uploader::uploadBranding($_FILES['site_logo'], 'logo');
                if ($uploadedLogo) {
                    Uploader::deleteOld($logoPath);
                    $logoPath = $uploadedLogo;
                }
            }
            if (!empty($_FILES['site_favicon']['name'])) {
                $uploadedFavicon = Uploader::uploadBranding($_FILES['site_favicon'], 'favicon');
                if ($uploadedFavicon) {
                    Uploader::deleteOld($faviconPath);
                    $faviconPath = $uploadedFavicon;
                }
            }
        } catch (\RuntimeException $e) {
            Helpers::flash('error', $e->getMessage());
            Helpers::redirect('/ayarlar/tema');
        }

        Settings::setMany([
            'site_name'    => trim((string)($_POST['site_name'] ?? 'AkademiPlus Dersane CRM')),
            'site_tagline' => trim((string)($_POST['site_tagline'] ?? '')),
            'site_logo'    => $logoPath,
            'site_favicon' => $faviconPath,
        ], 'general');

        Settings::setMany([
            'theme_primary'   => Settings::sanitizeColor((string)($_POST['theme_primary'] ?? ''), '#0079bf'),
            'theme_accent'    => Settings::sanitizeColor((string)($_POST['theme_accent'] ?? ''), '#026aa7'),
            'theme_navbar'    => Settings::sanitizeColor((string)($_POST['theme_navbar'] ?? ''), '#0f172a'),
            'theme_bg'        => Settings::sanitizeColor((string)($_POST['theme_bg'] ?? ''), '#f1f5f9'),
            'theme_surface'   => Settings::sanitizeColor((string)($_POST['theme_surface'] ?? ''), '#ffffff'),
            'theme_text'      => Settings::sanitizeColor((string)($_POST['theme_text'] ?? ''), '#0f172a'),
            'theme_board_bg'  => Settings::sanitizeColor((string)($_POST['theme_board_bg'] ?? ''), '#0079bf'),
            'theme_dark_mode' => isset($_POST['theme_dark_mode']) ? '1' : '0',
        ], 'theme');

        Helpers::flash('success', Lang::get('theme.saved_msg'));
        Helpers::redirect('/ayarlar/tema');
    }
}
