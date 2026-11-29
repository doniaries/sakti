<?php

namespace App\Filament\Resources\AgendaKegiatans\Schemas;

use App\Models\AgendaDisposisi;
use App\Models\AgendaKegiatan;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class AgendaKegiatanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make('Informasi Jadwal Kegiatan')
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 3])
                            ->schema([
                                TextInput::make('nomor_surat')
                                    ->label('Nomor Surat')
                                    ->placeholder('Contoh: 800/251/BKPSDM-2026')
                                    ->maxLength(255),
                                DatePicker::make('tanggal_surat')
                                    ->label('Tanggal Surat')
                                    ->native(false)
                                    ->displayFormat('d/m/Y')
                                    ->live()
                                    ->afterStateUpdated(function (?string $state, \Filament\Schemas\Components\Utilities\Get $get, \Filament\Schemas\Components\Utilities\Set $set): void {
                                        if (filled($state) && blank($get('tanggal'))) {
                                            $set('tanggal', $state);
                                        }
                                    }),
                                Select::make('sifat_surat')
                                    ->label('Sifat Surat')
                                    ->options([
                                        'Biasa' => 'Biasa',
                                        'Penting' => 'Penting',
                                        'Segera' => 'Segera',
                                        'Rahasia' => 'Rahasia',
                                    ])
                                    ->default('Biasa'),
                            ]),
                        TextInput::make('judul')
                            ->label('Judul / Perihal Kegiatan')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                TextInput::make('asal_undangan')
                                    ->label('Asal Undangan')
                                    ->placeholder('Contoh: Kominfo / Bupati Sijunjung')
                                    ->datalist(fn (): array => AgendaKegiatan::query()
                                        ->whereNotNull('asal_undangan')
                                        ->where('asal_undangan', '!=', '')
                                        ->orderByDesc('id')
                                        ->limit(50)
                                        ->pluck('asal_undangan')
                                        ->unique()
                                        ->take(15)
                                        ->values()
                                        ->all())
                                    ->maxLength(255),
                                TextInput::make('tempat')
                                    ->label('Tempat / Lokasi')
                                    ->datalist(fn (): array => AgendaKegiatan::query()
                                        ->whereNotNull('tempat')
                                        ->where('tempat', '!=', '')
                                        ->orderByDesc('id')
                                        ->limit(50)
                                        ->pluck('tempat')
                                        ->unique()
                                        ->take(15)
                                        ->values()
                                        ->all())
                                    ->required()
                                    ->maxLength(255),
                            ]),
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                DatePicker::make('tanggal')
                                    ->label('Tanggal Mulai')
                                    ->native(false)
                                    ->displayFormat('d/m/Y')
                                    ->live()
                                    ->required(),
                                DatePicker::make('tanggal_selesai')
                                    ->label('Tanggal Selesai (Opsional)')
                                    ->native(false)
                                    ->displayFormat('d/m/Y')
                                    ->minDate(fn (\Filament\Schemas\Components\Utilities\Get $get) => $get('tanggal'))
                                    ->afterOrEqual('tanggal')
                                    ->helperText('Isi jika kegiatan lebih dari 1 hari'),
                            ]),
                        Grid::make(['default' => 1, 'md' => 3])
                            ->schema([
                                TimePicker::make('jam_mulai')
                                    ->label('Jam Mulai')
                                    ->seconds(false)
                                    ->required(),
                                TimePicker::make('jam_selesai')
                                    ->label('Jam Selesai (Opsional)')
                                    ->seconds(false)
                                    ->helperText('Kosongkan jika s.d. Selesai'),
                                \Filament\Forms\Components\Toggle::make('sampai_selesai')
                                    ->label('Waktu s.d. Selesai')
                                    ->default(false)
                                    ->inline(false),
                            ]),
                        \Filament\Forms\Components\Textarea::make('unsur_peserta')
                            ->label('Keterangan Tambahan Surat (Opsional)')
                            ->placeholder('Catatan atau keterangan tambahan dari surat undangan...')
                            ->rows(2)
                            ->columnSpanFull(),
                        FileUpload::make('lampiran_file')
                            ->label('Lampiran Surat / Undangan')
                            ->directory('agenda-kegiatan')
                            ->acceptedFileTypes(['application/pdf', 'image/*'])
                            ->maxSize(5120)
                            ->columnSpanFull(),
                        Hidden::make('created_by')
                            ->default(fn () => Auth::id()),
                    ]),
                Section::make('Disposisi (Orang yang Diperintahkan)')
                    ->columnSpan(['lg' => 1])
                    ->description('Pilih satu atau banyak pegawai/pejabat yang ditugaskan dengan satu instruksi bersama.')
                    ->schema([
                        Select::make('disposisi_user_ids')
                            ->label('Pegawai / Pejabat yang Ditugaskan')
                            ->options(fn (): array => User::query()
                                ->where('aktif', true)
                                ->orderBy('id')
                                ->pluck('name', 'id')
                                ->all())
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->hintAction(
                                Action::make('pilihSemuaPegawai')
                                    ->label('Pilih Semua Pegawai')
                                    ->action(fn (Set $set) => $set(
                                        'disposisi_user_ids',
                                        User::query()->where('aktif', true)->orderBy('id')->pluck('id')->all()
                                    ))
                            )
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('disposisi_instruksi')
                            ->label('Instruksi / Arahan')
                            ->placeholder('Contoh: Hadir, bawa 1 org admin')
                            ->datalist(fn (): array => AgendaDisposisi::query()
                                ->whereNotNull('instruksi')
                                ->where('instruksi', '!=', '')
                                ->orderByDesc('id')
                                ->limit(50)
                                ->pluck('instruksi')
                                ->unique()
                                ->take(15)
                                ->values()
                                ->all())
                            ->helperText('Berlaku untuk seluruh pegawai/pejabat yang dipilih di atas.')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
