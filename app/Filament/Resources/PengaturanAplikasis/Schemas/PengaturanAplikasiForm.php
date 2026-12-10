<?php

namespace App\Filament\Resources\PengaturanAplikasis\Schemas;

use App\Models\User;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PengaturanAplikasiForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Aplikasi SAKTI')
                    ->description('Konfigurasi nama sistem aplikasi, sub-judul kepanjangan, dan ringkasan sistem.')
                    ->icon('heroicon-o-sparkles')
                    ->compact()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 3])
                            ->schema([
                                TextInput::make('nama_aplikasi')
                                    ->label('Nama Aplikasi / Sistem')
                                    ->placeholder('Contoh: SAKTI')
                                    ->required()
                                    ->default('SAKTI')
                                    ->maxLength(100),

                                TextInput::make('sub_nama')
                                    ->label('Sub-Judul (Kepanjangan SAKTI)')
                                    ->placeholder('Contoh: Sistem Administrasi Kinerja Terintegrasi')
                                    ->required()
                                    ->default('Sistem Administrasi Kinerja Terintegrasi')
                                    ->helperText('Kepanjangan singkatan SAKTI yang tampil di header dan portal.')
                                    ->columnSpan(['md' => 2])
                                    ->maxLength(200),
                            ]),

                        Textarea::make('deskripsi')
                            ->label('Deskripsi / Ringkasan Sistem')
                            ->rows(2)
                            ->placeholder('Sistem Administrasi Kinerja Terintegrasi')
                            ->columnSpanFull(),

                        Select::make('portal_theme')
                            ->label('Tema Halaman Depan (Portal)')
                            ->options([
                                'default' => 'Default — Portal Parpora (Siang/Malam + Pegunungan & Bintang)',
                                'rhoe' => 'Modern Animated — Rhoe UI Style (Spotlight & Bento Grid)',
                            ])
                            ->default('default')
                            ->required()
                            ->helperText('Pilih tema tampilan halaman utama. Pratinjau cepat: /?tema=default atau /?tema=rhoe')
                            ->columnSpanFull(),

                        FileUpload::make('logo')
                            ->label('Logo Aplikasi (Otomatis Update Favicon, PWA & Android)')
                            ->image()
                            ->disk('public')
                            ->directory('logos')
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->maxSize(2048)
                            ->imageEditor()
                            ->openable()
                            ->downloadable()
                            ->helperText('Disarankan PNG transparan rasio 1:1. Saat disimpan, otomatis memperbarui favicon, ikon PWA, dan ikon launcher Android.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Informasi Sistem & Dukungan Teknis')
                    ->description('Informasi versi aplikasi dan kontak resmi pengembang.')
                    ->icon('heroicon-o-information-circle')
                    ->compact()
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 2])
                            ->schema([
                                TextInput::make('versi_aplikasi')
                                    ->label('Versi Aplikasi')
                                    ->placeholder('Contoh: v1.0.0')
                                    ->prefixIcon('heroicon-m-tag')
                                    ->required()
                                    ->default('v1.0.0'),

                                TextInput::make('max_devices_per_user')
                                    ->label('Maksimal Perangkat / User')
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue(10)
                                    ->default(3)
                                    ->required()
                                    ->prefixIcon('heroicon-m-device-phone-mobile')
                                    ->helperText('Disarankan minimal 3 perangkat (APK, PWA, PC).'),
                            ]),

                        Grid::make(['default' => 1, 'sm' => 2])
                            ->schema([
                                TextInput::make('pembuat_aplikasi')
                                    ->label('Pengembang Aplikasi')
                                    ->placeholder('Contoh: Diskominfotik')
                                    ->prefixIcon('heroicon-m-user-group')
                                    ->default('Diskominfotik'),

                                TextInput::make('kontak_bantuan')
                                    ->label('Kontak / Email Bantuan')
                                    ->placeholder('Contoh: helpdesk@lhk.go.id')
                                    ->prefixIcon('heroicon-m-envelope'),
                            ]),

                        Textarea::make('info_update')
                            ->label('Informasi Update / Catatan Rilis Aplikasi')
                            ->rows(3)
                            ->placeholder('Contoh: v1.0.1 — Penambahan wizard pengenalan, push notifikasi, dan perbaikan performa.')
                            ->helperText('Ditampilkan di halaman Profil semua user pada aplikasi Android SAKTI Mobile.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Manajemen Modul Aktif (Filament, Mobile Livewire & Flutter)')
                    ->description('Aktifkan atau nonaktifkan modul secara terpusat agar menu di Web Admin, SAKTI Mobile, dan Aplikasi Android konsisten.')
                    ->icon('heroicon-o-squares-2x2')
                    ->visible(fn (): bool => \Illuminate\Support\Facades\Auth::user()?->hasRole('super_admin') ?? false)
                    ->compact()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Toggle::make('modul_aktif.lhk')
                                    ->label('Modul LHK, Bank Aktivitas & Reputasi')
                                    ->helperText('Jika dimatikan, menu LHK & Reputasi disembunyikan di Filament, Mobile Livewire, dan Flutter.')
                                    ->default(false),

                                Toggle::make('modul_aktif.izin')
                                    ->label('Modul Izin, Sakit & Cuti')
                                    ->default(true),

                                Toggle::make('modul_aktif.wfh')
                                    ->label('Modul WFH (Work From Home)')
                                    ->default(true),

                                Toggle::make('modul_aktif.surat_tugas')
                                    ->label('Modul Surat Tugas Tim Kreatif')
                                    ->default(true),

                                Toggle::make('modul_aktif.spj')
                                    ->label('Modul Keuangan & SPJ')
                                    ->default(true),

                                Toggle::make('modul_aktif.agenda')
                                    ->label('Modul Agenda Kegiatan')
                                    ->default(true),
                            ]),
                    ]),

                Section::make('Pejabat yang Berwenang Memberikan Cuti (PyBMC)')
                    ->description('Konfigurasi Pejabat yang Berwenang Memberikan Cuti (Bagian VIII Formulir BKN 24/2017 & 7/2022) serta delegasi tertulis.')
                    ->icon('heroicon-o-shield-check')
                    ->compact()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Select::make('pybmc_user_id')
                                    ->label('Pejabat PyBMC Utama')
                                    ->options(fn (): array => User::query()
                                        ->bukanSuperAdmin()
                                        ->where('aktif', true)
                                        ->orderBy('name')
                                        ->pluck('name', 'id')
                                        ->all())
                                    ->searchable()
                                    ->preload()
                                    ->nullable()
                                    ->helperText('Kosongkan untuk otomatis menggunakan Kepala Dinas (role PA).'),

                                TextInput::make('pybmc_jabatan_label')
                                    ->label('Label Jabatan PyBMC di Formulir')
                                    ->placeholder('Contoh: Kepala Dinas')
                                    ->maxLength(150)
                                    ->helperText('Tampil pada tujuan surat & Bagian VIII formulir cuti.'),
                            ]),

                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                TextInput::make('pybmc_nomor_delegasi')
                                    ->label('Nomor SK / Surat Delegasi Bupati')
                                    ->placeholder('Contoh: 800/123/BUP-2026')
                                    ->maxLength(150)
                                    ->helperText('Opsional, dicatat sebagai dasar pendelegasian wewenang pemberian cuti.'),

                                Select::make('pybmc_kabid_delegasi_ids')
                                    ->label('Kepala Bidang Penerima Delegasi Tertulis')
                                    ->multiple()
                                    ->options(fn (): array => User::query()
                                        ->bukanSuperAdmin()
                                        ->where('aktif', true)
                                        ->whereHas('roles', fn ($q) => $q->whereIn('name', ['kabid', 'sekretaris']))
                                        ->orderBy('name')
                                        ->pluck('name', 'id')
                                        ->all())
                                    ->searchable()
                                    ->preload()
                                    ->helperText('Hanya Kabid yang dipilih di sini yang boleh memberikan keputusan final Bagian VIII.'),
                            ]),
                    ]),
            ]);
    }
}
