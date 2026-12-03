<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;

class Login extends BaseLogin
{
    protected static string $layout = 'filament.layouts.split-login';

    protected string $view = 'filament.pages.auth.login';

    public function hasLogo(): bool
    {
        return false;
    }
}
