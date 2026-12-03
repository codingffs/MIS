<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Support\HtmlString;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('Phoenix Consultancy')
            ->brandLogo(asset('images/phoenix-brand.png'))
            ->brandLogoHeight('3.5rem')
            ->favicon(asset('images/phoenix-brand.png'))
            ->maxContentWidth(Width::Full)
            ->sidebarWidth('16.5rem')
            ->sidebarCollapsibleOnDesktop()
            ->darkMode(false)
            ->defaultAvatarProvider(\App\Filament\Avatars\ColorInitialsAvatarProvider::class)
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString('
                    <style>
                        .fi-fo-field-wrp-error-message {
                            color: #dc2626 !important;
                            font-size: 0.8125rem !important;
                            font-weight: 500 !important;
                            margin-top: 0.25rem !important;
                        }
                        .fi-fo-field-wrp:has(.fi-fo-field-wrp-error-message) .fi-input-wrp {
                            --tw-ring-color: #ef4444 !important;
                            border-color: #ef4444 !important;
                        }
                        .fi-sidebar-nav,
                        .vgip-kb-board {
                            scrollbar-width: thin;
                            scrollbar-color: rgba(148, 163, 184, 0.45) transparent;
                        }
                        .fi-sidebar-nav::-webkit-scrollbar,
                        .vgip-kb-board::-webkit-scrollbar {
                            width: 5px;
                            height: 6px;
                        }
                        .fi-sidebar-nav::-webkit-scrollbar-track,
                        .vgip-kb-board::-webkit-scrollbar-track {
                            background: transparent;
                        }
                        .fi-sidebar-nav::-webkit-scrollbar-thumb,
                        .vgip-kb-board::-webkit-scrollbar-thumb {
                            background: rgba(148, 163, 184, 0.45);
                            border-radius: 9999px;
                        }
                        .fi-sidebar-nav::-webkit-scrollbar-thumb:hover,
                        .vgip-kb-board::-webkit-scrollbar-thumb:hover {
                            background: rgba(100, 116, 139, 0.75);
                        }
                    </style>
                '),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): HtmlString => new HtmlString('
                    <script>
                        (function () {
                            const applyNoValidate = () => {
                                document.querySelectorAll("form").forEach((f) => {
                                    if (!f.hasAttribute("novalidate")) {
                                        f.setAttribute("novalidate", "novalidate");
                                    }
                                });
                            };
                            applyNoValidate();
                            document.addEventListener("DOMContentLoaded", applyNoValidate);
                            document.addEventListener("livewire:navigated", applyNoValidate);
                            document.addEventListener("livewire:initialized", applyNoValidate);
                            document.addEventListener("click", (e) => {
                                const btn = e.target.closest("button, [type=submit]");
                                const form = btn ? btn.closest("form") : null;
                                if (form) form.setAttribute("novalidate", "novalidate");
                                applyNoValidate();
                            }, true);
                            document.addEventListener("invalid", (e) => {
                                e.preventDefault();
                                const form = e.target.closest("form");
                                if (form) {
                                    form.setAttribute("novalidate", "novalidate");
                                    setTimeout(() => form.requestSubmit ? form.requestSubmit() : form.submit(), 0);
                                }
                            }, true);
                            new MutationObserver(applyNoValidate).observe(document.documentElement, { childList: true, subtree: true });
                        })();
                    </script>
                '),
            )
            ->login(\App\Filament\Pages\Auth\Login::class)
            ->profile(isSimple: false)
            ->passwordReset(
                \App\Filament\Pages\Auth\RequestPasswordReset::class,
                \App\Filament\Pages\Auth\ResetPassword::class,
            )
            ->colors([
                'primary' => Color::hex('#0B3B75'),
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
