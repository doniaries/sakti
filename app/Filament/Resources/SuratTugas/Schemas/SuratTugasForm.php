<?php

declare(strict_types=1);

namespace App\Filament\Resources\SuratTugas\Schemas;

use App\Enums\Eselon;
use App\Models\Instansi;
use App\Models\SuratTugas;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class SuratTugasForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make([
                    'default' => 1,
                    'lg' => 3,
                ])
                    ->schema([
                        // Kolom Kiri (2/3): Dasar Surat Undangan, Detail Kegiatan, Tim Bertugas & Catatan
                        Group::make([
                            Section::make('Dasar Surat Tugas')
                                ->schema([
                                    \Filament\Forms\Components\Radio::make('jenis_surat_tugas')
                                        ->label('Jenis Surat Tugas')
                                        ->options([
                                            'biasa' => 'Surat Tugas Biasa',
                                            'tim_kreatif' => 'Tim Kreatif',
                                        ])
                                        ->inline()
                                        ->default('biasa')
                                        ->live()
                                        ->dehydrated(false)
                                        ->afterStateHydrated(function (\Filament\Forms\Components\Radio $component, ?SuratTugas $record): void {
                                            $isTk = $record && str_contains(strtoupper((string) $record->nomor_surat), '/TK/');
                                            $component->state($isTk ? 'tim_kreatif' : 'biasa');
                                        })
                                        ->afterStateUpdated(function (?string $state, Set $set, Get $get, ?SuratTugas $record): void {
                                            if ($record && $record->status === 'terbit') {
                                                return;
                                            }
                                            $tgl = filled($get('tanggal_mulai')) ? \Illuminate\Support\Carbon::parse($get('tanggal_mulai')) : now();
                                            $set('nomor_surat', SuratTugas::generateNomorSurat($tgl, $state ?: 'biasa'));
                                        }),

                                    \Filament\Forms\Components\Radio::make('jenis_dasar_surat')
                                        ->label('Jenis Dasar Surat Tugas')
                                        ->options([
                                            'lisan' => 'Perintah Lisan Pimpinan',
                                            'ada_surat' => 'Ada Surat Dasar',
                                        ])
                                        ->inline()
                                        ->default('lisan')
                                        ->live()
                                        ->dehydrated(false)
                                        ->afterStateHydrated(function (\Filament\Forms\Components\Radio $component, ?SuratTugas $record): void {
                                            $hasSurat = filled($record?->dasar_surat_undangan)
                                                && $record->dasar_surat_undangan !== 'Perintah Lisan Pimpinan';
                                            $component->state($hasSurat ? 'ada_surat' : 'lisan');
                                        })
                                        ->afterStateUpdated(function (?string $state, Set $set, Get $get): void {
                                            if ($state === 'lisan') {
                                                $set('dasar_surat_undangan', 'Perintah Lisan Pimpinan');
                                                $set('asal_surat_undangan', null);
                                                $set('tanggal_surat_undangan', null);
                                            } elseif ($get('dasar_surat_undangan') === 'Perintah Lisan Pimpinan') {
                                                $set('dasar_surat_undangan', null);
                                            }
                                        }),

                                    Grid::make([
                                        'default' => 1,
                                        'md' => 3,
                                    ])
                                        ->visible(fn(Get $get): bool => $get('jenis_dasar_surat') === 'ada_surat')
                                        ->schema([
                                            TextInput::make('dasar_surat_undangan')
                                                ->label('Nomor Surat Dasar')
                                                ->placeholder('Contoh: 005/123/Kominfo-2026')
                                                ->default('Perintah Lisan Pimpinan')
                                                ->maxLength(500),

                                            TextInput::make('asal_surat_undangan')
                                                ->label('Asal Surat')
                                                ->placeholder('Contoh: Sekretariat Daerah Kab. Sijunjung')
                                                ->maxLength(255)
                                                ->columnSpan(['md' => 2]),
                                        ]),

                                    Grid::make([
                                        'default' => 1,
                                        'md' => 3,
                                    ])
                                        ->schema([
                                            TextInput::make('perihal_surat_undangan')
                                                ->label('Perihal Surat / Nama Kegiatan')
                                                ->placeholder('Contoh: Peringatan Wafatnya Syekh Malin Bayang ke-63')
                                                ->required()
                                                ->maxLength(255)
                                                ->columnSpan(['md' => 2]),

                                            DatePicker::make('tanggal_surat_undangan')
                                                ->label('Tanggal Surat')
                                                ->displayFormat('d/m/Y')
                                                ->native(false),
                                        ]),

                                    Grid::make([
                                        'default' => 1,
                                        'md' => 3,
                                    ])
                                        ->schema([
                                            TextInput::make('lokasi')
                                                ->label('Lokasi Acara / Kegiatan')
                                                ->required()
                                                ->placeholder('Contoh: Geopark Silokek')
                                                ->maxLength(255)
                                                ->columnSpan(['md' => 2]),

                                            TextInput::make('jam_acara')
                                                ->label('Jam Acara')
                                                ->mask('99:99')
                                                ->placeholder('08:30')
                                                ->datalist([
                                                    '07:30',
                                                    '08:00',
                                                    '08:30',
                                                    '09:00',
                                                    '09:30',
                                                    '10:00',
                                                    '10:30',
                                                    '11:00',
                                                    '13:00',
                                                    '13:30',
                                                    '14:00',
                                                    '14:30',
                                                    '15:00',
                                                    '16:00',
                                                    '19:00',
                                                    '20:00',
                                                ])
                                                ->maxLength(20),
                                        ]),

                                    Grid::make([
                                        'default' => 1,
                                        'md' => 2,
                                    ])
                                        ->schema([
                                            DatePicker::make('tanggal_mulai')
                                                ->label('Tanggal Mulai Kegiatan')
                                                ->displayFormat('d/m/Y')
                                                ->native(false)
                                                ->default(now())
                                                ->required(),

                                            DatePicker::make('tanggal_selesai')
                                                ->label('Tanggal Selesai Kegiatan')
                                                ->displayFormat('d/m/Y')
                                                ->native(false)
                                                ->default(now())
                                                ->afterOrEqual('tanggal_mulai')
                                                ->required(),
                                        ]),

                                    FileUpload::make('bukti_surat_undangan')
                                        ->label('Upload Bukti Surat Undangan')
                                        ->disk('public')
                                        ->directory('surat-tugas/undangan')
                                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                                        ->maxSize(5120)
                                        ->downloadable()
                                        ->openable()
                                        ->helperText('Format: PDF, JPG, PNG, atau WEBP (maks. 5 MB).'),
                                ]),

                            Section::make('Detail Kegiatan & Tim Kreatif Publikasi dan Promosi')
                                ->schema([
                                    Select::make('penanggung_jawab_ids')
                                        ->label('Penanggung Jawab Kegiatan Bidang')
                                        ->options(
                                            fn(): array => User::query()
                                                ->bukanSuperAdmin()
                                                ->where('aktif', true)
                                                ->whereIn('eselon', [
                                                    Eselon::II_A->value,
                                                    Eselon::II_B->value,
                                                    Eselon::III_A->value,
                                                    Eselon::III_B->value,
                                                    Eselon::IV_A->value,
                                                    Eselon::IV_B->value,
                                                ])
                                                ->with('jabatan')
                                                ->orderBy('id')
                                                ->get()
                                                ->mapWithKeys(fn(User $record): array => [
                                                    $record->id => $record->jabatan?->nama
                                                        ? "{$record->name} — {$record->jabatan->nama}"
                                                        : $record->name,
                                                ])
                                                ->all()
                                        )
                                        ->multiple()
                                        ->searchable()
                                        ->preload()
                                        ->required()
                                        ->helperText('Wajib diisi oleh pejabat bereselon sebagai pimpinan penanggung jawab di lokasi kegiatan (bisa lebih dari satu).')
                                        ->columnSpanFull(),

                                    Select::make('koordinator_acara_ids')
                                        ->label('Koordinator Acara (JF)')
                                        ->options(
                                            fn(): array => User::query()
                                                ->bukanSuperAdmin()
                                                ->where('aktif', true)
                                                ->whereIn('eselon', [
                                                    Eselon::II_A->value,
                                                    Eselon::II_B->value,
                                                    Eselon::III_A->value,
                                                    Eselon::III_B->value,
                                                    Eselon::IV_A->value,
                                                    Eselon::IV_B->value,
                                                ])
                                                ->where(function (Builder $q): void {
                                                    $q->whereHas('roles', fn(Builder $r): Builder => $r->where('name', 'jf'))
                                                        ->orWhereHas('jabatan', fn(Builder $j): Builder => $j
                                                            ->where('nama', 'like', '%fungsional%')
                                                            ->orWhere('nama', 'like', '%ahli %'));
                                                })
                                                ->with('jabatan')
                                                ->orderBy('id')
                                                ->get()
                                                ->mapWithKeys(fn(User $record): array => [
                                                    $record->id => $record->jabatan?->nama
                                                        ? "{$record->name} — {$record->jabatan->nama}"
                                                        : $record->name,
                                                ])
                                                ->all()
                                        )
                                        ->multiple()
                                        ->searchable()
                                        ->preload()
                                        ->helperText('Pilih satu atau lebih Jabatan Fungsional (JF) sebagai koordinator acara.')
                                        ->columnSpanFull(),

                                    Select::make('pegawais')
                                        ->label('Pelaksana Teknis / Tim Kreatif yang Bertugas')
                                        ->relationship(
                                            name: 'pegawais',
                                            titleAttribute: 'name',
                                            modifyQueryUsing: fn(Builder $query): Builder => $query
                                                ->bukanSuperAdmin()
                                                ->where('aktif', true)
                                                ->where(function (Builder $q): void {
                                                    $q->whereNull('eselon')
                                                        ->orWhere('eselon', Eselon::NON_ESELON->value);
                                                })
                                                ->orderBy('id')
                                        )
                                        ->getOptionLabelFromRecordUsing(function (User $record): string {
                                            $jabatanTim = $record->jabatan_tim_kreatif?->getLabel();

                                            return $jabatanTim
                                                ? "{$record->name} — {$jabatanTim}"
                                                : "{$record->name} — Staf";
                                        })
                                        ->multiple()
                                        ->searchable()
                                        ->preload()
                                        ->live()
                                        ->required()
                                        ->saveRelationshipsUsing(function (\App\Models\SuratTugas $record, array $state, \Filament\Schemas\Components\Utilities\Get $get): void {
                                            $peranMap = $get('peran_tugas_map') ?? [];
                                            $syncData = [];
                                            foreach ($state as $uid) {
                                                $peran = trim((string) ($peranMap[$uid] ?? ''));
                                                $syncData[(int) $uid] = ['peran_tugas' => $peran !== '' ? $peran : null];
                                            }
                                            $record->pegawais()->sync($syncData);
                                        })
                                        ->columnSpanFull(),
                                    \Filament\Schemas\Components\Group::make()
                                        ->columnSpanFull()
                                        ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get): bool => ! empty($get('pegawais')))
                                        ->schema(function (\Filament\Schemas\Components\Utilities\Get $get, ?\App\Models\SuratTugas $record): array {
                                            $ids = array_map('intval', (array) ($get('pegawais') ?? []));
                                            if (empty($ids)) {
                                                return [];
                                            }
                                            $users = User::whereIn('id', $ids)->orderBy('name')->get(['id', 'name']);
                                            $existingPeran = $record?->pegawais?->pluck('pivot.peran_tugas', 'id')->all() ?? [];

                                            return $users->map(fn (User $u) => \Filament\Forms\Components\TextInput::make("peran_tugas_map.{$u->id}")
                                                ->label("Tugas: {$u->name}")
                                                ->placeholder('Contoh: Videografer, Fotografer, MC...')
                                                ->default($existingPeran[$u->id] ?? null)
                                                ->dehydrated(false)
                                            )->all();
                                        }),

                                    Textarea::make('keterangan')
                                        ->label('Catatan Tambahan (Opsional)')
                                        ->placeholder('Contoh: Membawa perlengkapan kamera/drone dan melaporkan hasil dokumentasi kepada Pimpinan.')
                                        ->helperText('Akan tampil sebagai poin ke-2 pada bagian "Untuk" di surat (misal: perlengkapan, titik kumpul, atau instruksi khusus). Kosongkan untuk teks standar.')
                                        ->rows(2)
                                        ->columnSpanFull(),
                                ]),
                        ])
                            ->columnSpan(['lg' => 2]),

                        // Kolom Kanan (1/3): Penomoran Otomatis & Penandatangan Eselon III+
                        Group::make([
                            Section::make('Penomoran & Pengesahan SAKTI')
                                ->schema([
                                    TextInput::make('nomor_surat')
                                        ->label('Nomor Surat Tugas')
                                        ->default(fn(): string => \App\Models\SuratTugas::generateNomorSurat())
                                        ->formatStateUsing(fn(?string $state): string => filled($state) ? $state : \App\Models\SuratTugas::generateNomorSurat())
                                        ->required()
                                        ->maxLength(100)
                                        ->helperText('Nomor surat dibuat otomatis oleh sistem, namun dapat diubah manual jika perlu perbaikan.'),

                                    DatePicker::make('created_at')
                                        ->label('Tanggal Pembuatan Surat')
                                        ->displayFormat('d/m/Y')
                                        ->native(false)
                                        ->default(now())
                                        ->required(),

                                    Select::make('penandatangan_id')
                                        ->label('Penandatangan (TTE SAKTI)')
                                        ->relationship(
                                            name: 'penandatangan',
                                            titleAttribute: 'name',
                                            modifyQueryUsing: fn(Builder $query): Builder => $query
                                                ->bukanSuperAdmin()
                                                ->whereIn('eselon', [
                                                    Eselon::II_A->value,
                                                    Eselon::II_B->value,
                                                    Eselon::III_A->value,
                                                    Eselon::III_B->value,
                                                ])
                                                ->orderBy('eselon')
                                                ->orderBy('id')
                                        )
                                        ->default(fn(): ?int => Instansi::query()->value('kepala_id'))
                                        ->searchable()
                                        ->preload()
                                        ->helperText('Hanya Eselon III ke atas. Selain Kadis otomatis a.n. Kepala Dinas.')
                                        ->required(),
                                ]),
                        ])
                            ->columnSpan(['lg' => 1]),
                    ]),
            ]);
    }
}
