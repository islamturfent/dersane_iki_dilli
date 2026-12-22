<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\Lang;
use App\Core\Settings;
use App\Core\View;

final class AuthController
{
    public function loginForm(): void
    {
        if (Auth::check()) {
            Helpers::redirect(Auth::firstAccessiblePath());
        }
        $seo = Settings::seoForRoute('/giris');
        View::render('auth/login', [
            'seo'         => $seo,
            'activeRoute' => '/giris',
        ], 'public');
    }

    public function login(): void
    {
        Auth::requireCsrf();
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            Helpers::flash('error', Lang::get('auth.required_fields'));
            Helpers::redirect('/giris');
        }

        $remember = isset($_POST['remember']) && $_POST['remember'] !== '0';

        if (Auth::attempt($email, $password, $remember)) {
            $user = Auth::user();
            Helpers::flash('success', Lang::get('auth.welcome', ['name' => $user['first_name'] . ' ' . $user['last_name']]));
            Helpers::redirect(Auth::firstAccessiblePath());
        }

        Helpers::flash('error', Lang::get('auth.invalid'));
        Helpers::redirect('/giris');
    }

    public function logout(): void
    {
        Auth::logout();
        Helpers::redirect('/giris');
    }
}
