<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\PasswordReset\ResetPassword as BaseResetPassword;

class ResetPassword extends BaseResetPassword
{
    protected static string $layout = 'filament.layouts.split-login';

    protected string $view = 'filament.pages.auth.reset-password';

    public function hasLogo(): bool
    {
        return false;
    }
}
