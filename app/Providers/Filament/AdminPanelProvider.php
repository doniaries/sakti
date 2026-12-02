<?php

namespace App\Providers\Filament;

use DutchCodingCompany\FilamentDeveloperLogins\FilamentDeveloperLoginsPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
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
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Joaopaulolndev\FilamentEditProfile\FilamentEditProfilePlugin;
use Joaopaulolndev\FilamentEditProfile\Pages\EditProfilePage;
use Swis\Filament\Backgrounds\FilamentBackgroundsPlugin;
use WatheqAlshowaiter\FilamentStickyTableHeader\StickyTableHeaderPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->defaultThemeMode(\Filament\Enums\ThemeMode::Light)
            ->breadcrumbs(false)
            ->font('MiSans', url: 'https://font.sec.miui.com/font/css?family=MiSans:400,500,600,700:Latin&display=swap')
            ->favicon(asset('favicon.png'))
            // ->topNavigation()
            ->path('admin')
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('16rem')
            ->maxContentWidth(\Filament\Support\Enums\Width::Full)
            ->login(\App\Filament\Pages\Auth\Login::class)
            ->passwordReset()
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->userMenuItems([
                'profile' => MenuItem::make()
                    ->label(function () {
                        /** @var \App\Models\User|null $user */
                        $user = \Illuminate\Support\Facades\Auth::user();
                        return $user ? $user->name : 'Profil';
                    })
                    ->url(fn(): string => EditProfilePage::getUrl())
                    ->icon('heroicon-m-user-circle'),
                'mobile' => MenuItem::make()
                    ->label('Presensi Mobile Pegawai')
                    ->url(fn(): string => route('mobile.dashboard'))
                    ->openUrlInNewTab()
                    ->icon('heroicon-m-device-phone-mobile'),
                'modul_sistem' => MenuItem::make()
                    ->label('Pengaturan Modul Sistem')
                    ->url(fn(): string => \App\Filament\Resources\PengaturanAplikasis\PengaturanAplikasiResource::getUrl('index'))
                    ->icon('heroicon-m-squares-2x2')
                    ->visible(function (): bool {
                        /** @var \App\Models\User|null $user */
                        $user = \Illuminate\Support\Facades\Auth::user();
                        return $user?->hasRole('super_admin') ?? false;
                    }),
            ])

            ->navigationItems([
                NavigationItem::make('Halaman Depan')
                    ->url(fn(): string => route('portal'), shouldOpenInNewTab: true)
                    ->icon('heroicon-o-globe-alt')
                    ->sort(2),
                NavigationItem::make('Presensi Mobile')
                    ->url(fn(): string => route('mobile.dashboard'), shouldOpenInNewTab: true)
                    ->icon('heroicon-o-device-phone-mobile')
                    ->sort(3),
            ])
            ->navigationGroups([
                'Absensi',
                'LHK',
                'Kepegawaian',
                'Laporan',
                'Aset & Inventaris',
                'Master Keuangan',
                'Keuangan',
                'Tim Kreatif',
                'Pengaturan',
            ])
            /* ->navigationGroups([
                NavigationGroup::make('Keuangan')
                    ->icon('heroicon-o-banknotes')
                    ->collapsed(),
                NavigationGroup::make('Master Keuangan')
                    ->icon('heroicon-o-archive-box')
                    ->collapsed(),
                NavigationGroup::make('Laporan')
                    ->icon('heroicon-o-document-chart-bar')
                    ->collapsed(),
                NavigationGroup::make('Kepegawaian')
                    ->icon('heroicon-o-user-group')
                    ->collapsed(),
                NavigationGroup::make('Absensi')
                    ->icon('heroicon-o-calendar-days')
                    ->collapsed(),
                NavigationGroup::make('LHK')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->collapsed(),
                NavigationGroup::make('Pengaturan')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->collapsed(),
            ]) */
            ->colors([
                'primary' => Color::Amber,
                'danger' => Color::Red,
                'warning' => Color::Orange,
                'success' => Color::Green,
                'info' => Color::Blue,
                'purple' => Color::Purple,
                'teal' => Color::Teal,
                'rose' => Color::Rose,
                'indigo' => Color::Indigo,
                'cyan' => Color::Cyan,
                'emerald' => Color::Emerald,
                'violet' => Color::Violet,
                'lime' => Color::Lime,
            ])
            ->defaultAvatarProvider(\App\Filament\AvatarProviders\SaktiAvatarProvider::class)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn(): string => view('filament.hooks.pwa-head')->render()
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn(): string => view('filament.hooks.topbar-menu')->render()
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn(): string => view('filament.hooks.google-login-button')->render()
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn(): string => view('filament.hooks.sidebar-footer')->render()
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn(): string => view('filament.hooks.sidebar-accordion')->render()
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                // FilamentInfoWidget::class,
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
            ])
            ->plugins([
                \Wallacemartinss\FilamentIconPicker\FilamentIconPickerPlugin::make(),
                FilamentBackgroundsPlugin::make(),
                StickyTableHeaderPlugin::make(),
                FilamentEditProfilePlugin::make()
                    ->shouldRegisterNavigation(false)
                    ->shouldShowDeleteAccountForm(false)
                    ->shouldShowEditPasswordForm(false)
                    ->customProfileComponents([
                        \App\Livewire\Filament\CustomEditPasswordForm::class,
                    ])
                    ->shouldShowAvatarForm(
                        value: true,
                        directory: 'avatars',
                        rules: 'mimes:jpeg,png|max:1024'
                    ),
                \BezhanSalleh\FilamentShield\FilamentShieldPlugin::make()
                    ->navigationGroup('Pengaturan')
                    ->navigationLabel('Peran & Hak Akses')
                    ->navigationIcon('heroicon-o-shield-check')
                    ->navigationSort(99),
                FilamentDeveloperLoginsPlugin::make()
                    ->enabled(function (): bool {
                        /** @var \App\Models\User|null $user */
                        $user = \Illuminate\Support\Facades\Auth::user();

                        return app()->environment('local') || ($user?->hasRole('super_admin') ?? false);
                    })
                    ->switchable(function (): bool {
                        /** @var \App\Models\User|null $user */
                        $user = \Illuminate\Support\Facades\Auth::user();

                        return app()->environment('local') || ($user?->hasRole('super_admin') ?? false);
                    })
                    ->users([
                        'Super Admin' => 'superadmin@gmail.com',
                        'Kabid/PPTK Pemasaran (Doni Aries)' => 'doniaries@gmail.com',
                        'Admin Dinas (Zulfitri)' => 'zulfitri.pit77@gmail.com',
                        'PA / Kadis (Afrineldi)' => 'afrineldi72@gmail.com',
                        'PPK (Julhardianto)' => 'jhohardman@gmail.com',
                        'PPTK Sekretariat (Desmawati)' => 'nidessijunjung@gmail.com',
                        'PPTK Destinasi (Wilda Ardes)' => 'Wildaardes@gmail.com',
                        'PPTK Dispora (Indrawadi)' => 'indrawadiakura1007@gmail.com',
                        'JF (Diki Zulfikar)' => 'dikizulfikar15@gmail.com',
                        'JF (Novrizal)' => 'novrizal@gmail.com',
                        'Staf (Andra Pebtaliyus)' => 'andrapebtaliyus@gmail.com',
                        'Staf (Maulana Ibrahim)' => 'maulanaibrahim@gmail.com',
                        'Staf (Roni Rivandra)' => 'princesikabu@gmail.com',
                    ]),
            ]);
    }
}
