<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Tenancy\EditTeamProfile;
use App\Http\Middleware\CheckNavigationVisibility;
use App\Http\Middleware\SetPermissionsTeamId;
use App\Models\Perusahaan;
use App\Settings\GeneralSettings;
use WatheqAlshowaiter\FilamentStickyTableHeader\StickyTableHeaderPlugin;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use DutchCodingCompany\FilamentDeveloperLogins\FilamentDeveloperLoginsPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Rupadana\ApiService\ApiServicePlugin;

class AdminPanelProvider extends PanelProvider
{
    /**
     * Konfigurasi widget yang aktif di Dashboard
     */
    public static array $dashboardWidgets = [
        'stats' => true,
        'daily_chart' => true,
        'monthly_chart' => false,
        'top_hutang' => false,
        'top_tonase' => false,
    ];

    public function panel(Panel $panel): Panel
    {

        return $panel
            ->default()
            ->spa()
            ->maxContentWidth('full')
            ->id('admin')
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('18rem')
            ->brandName(fn () => app(GeneralSettings::class)->app_name ?? config('app.name'))
            ->path('admin')
            ->favicon(fn () => app(GeneralSettings::class)->app_logo
                ? asset('storage/'.app(GeneralSettings::class)->app_logo)
                : asset('images/success.png'))
            ->login()
            ->globalSearch()
            ->globalSearchKeyBindings(['ctrl+k', 'ctrl+/'])
            ->font('Poppins')
            ->colors([
                'primary' => Color::Indigo,
                'secondary' => Color::Slate,
                'danger' => Color::Rose,
                'warning' => Color::Amber,
                'success' => Color::Emerald,
                'info' => Color::Sky,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->authMiddleware([
                Authenticate::class,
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
                CheckNavigationVisibility::class,
            ])
            ->tenantMiddleware([
                SetPermissionsTeamId::class,
            ], isPersistent: true)
            ->databaseNotifications()
            // ->databaseNotifications(position: DatabaseNotificationsPosition::Sidebar)
            ->databaseNotificationsPolling('30s')
            // ->searchableTenantMenu()
            ->tenant(Perusahaan::class, slugAttribute: 'slug', ownershipRelationship: 'perusahaan')
            ->tenantProfile(EditTeamProfile::class)
            ->navigationGroups([
                'Transaksi',
                'Laporan',
                'Data Master',
                'Pengaturan',
                'Filament Shield',
            ])
            ->plugins([
                StickyTableHeaderPlugin::make(),
                FilamentShieldPlugin::make()
                    ->gridColumns([
                        'default' => 1,
                        'sm' => 2,
                        'lg' => 3,
                    ])
                    ->sectionColumnSpan(1)
                    ->checkboxListColumns([
                        'default' => 1,
                        'sm' => 2,
                        'lg' => 4,
                    ])
                    ->resourceCheckboxListColumns([
                        'default' => 1,
                        'sm' => 2,
                    ])
                    ->scopeToTenant(false),
                FilamentDeveloperLoginsPlugin::make()
                    ->enabled(app()->environment('local'))
                    ->users([
                        'SuperAdmin' => 'superadmin@gmail.com',
                        'Pimpinan' => 'yondra@gmail.com',
                        'Kasir' => 'kasir1@gmail.com',
                    ]),
                ApiServicePlugin::make(),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => Blade::render("@include('pwa.head')"),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => Blade::render("@include('pwa.scripts')"),
            );
    }
}