<?php

namespace App\Providers;

use App\Models\AuditLog;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Event::listen(Login::class, function (Login $event) {
            AuditLog::create([
                'user_id' => $event->user->getAuthIdentifier(),
                'event' => 'login',
                'auditable_type' => get_class($event->user),
                'auditable_id' => $event->user->getAuthIdentifier(),
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent() ? substr(request()->userAgent(), 0, 250) : null,
            ]);
        });

        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user) {
                AuditLog::create([
                    'user_id' => $event->user->getAuthIdentifier(),
                    'event' => 'logout',
                    'auditable_type' => get_class($event->user),
                    'auditable_id' => $event->user->getAuthIdentifier(),
                    'ip_address' => request()?->ip(),
                    'user_agent' => request()?->userAgent() ? substr(request()->userAgent(), 0, 250) : null,
                ]);
            }
        });
    }
}
