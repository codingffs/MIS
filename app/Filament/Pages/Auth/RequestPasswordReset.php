<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as BaseRequestPasswordReset;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;

class RequestPasswordReset extends BaseRequestPasswordReset
{
    protected static string $layout = 'filament.layouts.split-login';

    protected string $view = 'filament.pages.auth.request-password-reset';

    public function hasLogo(): bool
    {
        return false;
    }

    protected function getEmailFormComponent(): Component
    {
        return parent::getEmailFormComponent()
            ->exists('users', 'email')
            ->validationMessages([
                'exists' => 'No account found with this email address.',
            ]);
    }

    protected function getSentNotification(string $status): ?Notification
    {
        return Notification::make()
            ->title('Password reset link has been sent to your email.')
            ->success();
    }
}
