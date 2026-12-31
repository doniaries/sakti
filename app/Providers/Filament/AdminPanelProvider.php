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
                    ->icon('heroicon-m-device-phone-mobile')
                    ->visible(fn (): bool => auth()->user()?->hasAnyRole(['super_admin', 'superadmin']) ?? false),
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
                    ->visible(fn (): bool => auth()->user()?->hasAnyRole(['super_admin', 'superadmin']) ?? false)
                    ->sort(3),
                NavigationItem::make('Panduan Pengguna')
                    ->url(fn(): string => route('panduan.filament'), shouldOpenInNewTab: true)
                    ->icon('heroicon-o-book-open')
                    ->sort(4),
            ])
            ->navigationGroups([
                NavigationGroup::make('Absensi'),
                NavigationGroup::make('LHK')->collapsed(),
                NavigationGroup::make('Keuangan')->collapsed(),
                NavigationGroup::make('Master Keuangan')->collapsed(),
                NavigationGroup::make('Kepegawaian')->collapsed(),
                NavigationGroup::make('Laporan')->collapsed(),
                NavigationGroup::make('Tim Kreatif')->collapsed(),
                NavigationGroup::make('Aset & Inventaris')->collapsed(),
                NavigationGroup::make('Pengaturan')->collapsed(),
            ])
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
                \App\Http\Middleware\RemindDefaultPassword::class,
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
                        'PA / Kadis (Afrineldi)' => 'afrineldisjj@gmail.com',
                        'PPK (Julhardianto)' => 'jhohardman@gmail.com',
                        'Kabid/PPTK Pariwisata (Doni Aries)' => 'doniaries@gmail.com',
                        'PPTK Sekretariat (Desmawati)' => 'nidessijunjung@gmail.com',
                        'Admin Dinas (Zulfitri)' => 'zulfitri.pit77@gmail.com',
                        'Bendahara (Wiwirna)' => 'wiwinobe034@gmail.com',
                        'Pengelola Absensi (Septia Jumaidar)' => 'septiaiyha@gmail.com',
                        'Pengelola Aset (Imelda Sanggeta)' => 'imeldasanggeta@gmail.com',
                        'JF (Diki Zulfikar)' => 'dikizulfikar15@gmail.com',
                        'Staf (Roni Rivandra)' => 'princesikabu@gmail.com',
                        'Penerima Hibah (BP Geopark)' => 'geopark@sijunjung.go.id',
                    ]),
            ])
            ->renderHook(
                PanelsRenderHook::SCRIPTS_AFTER,
                fn () => view('filament.components.table-column-resizer'),
            );
    }

    public function boot(): void
    {
        \Filament\Tables\Table::configureUsing(function (\Filament\Tables\Table $table): void {
            $table->reorderableColumns();
        });
    }
}
