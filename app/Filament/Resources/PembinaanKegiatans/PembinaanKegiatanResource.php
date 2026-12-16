<?php

namespace App\Filament\Resources\PembinaanKegiatans;

use App\Filament\Resources\PembinaanKegiatans\Pages\CreatePembinaanKegiatan;
use App\Filament\Resources\PembinaanKegiatans\Pages\EditPembinaanKegiatan;
use App\Filament\Resources\PembinaanKegiatans\Pages\ListPembinaanKegiatans;
use App\Models\Bidang;
use App\Models\PembinaanKegiatan;
use App\Models\PembinaanKegiatanBukti;
use App\Models\PembinaanMateri;
use App\Models\PengaturanAplikasi;
use App\Models\User;
use App\Services\DisiplinWorkflowService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Throwable;

class PembinaanKegiatanResource extends Resource
{
    protected static ?string $model = PembinaanKegiatan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $navigationLabel = 'Kegiatan Pembinaan & Bukti';

    protected static string|\UnitEnum|null $navigationGroup = 'Pembinaan & Disiplin ASN';

    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        return PengaturanAplikasi::isModuleEnabled('pembinaan_disiplin');
    }

    public static function canViewAny(): bool
    {
        if (! PengaturanAplikasi::isModuleEnabled('pembinaan_disiplin')) {
            return false;
        }

        /** @var User|null $user */
        $user = Auth::user();

        return ($user?->hasAnyRole(['super_admin', 'admin', 'admin_kepegawaian', 'pa']) ?? false)
            || ($user?->isKepalaBidang() ?? false);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Kegiatan Pembekalan / Pembinaan')
                ->columns(2)
                ->schema([
                    TextInput::make('judul')->label('Judul / Tema Kegiatan')->required()->columnSpanFull(),
                    Select::make('jenis')->label('Jenis Kegiatan')->options([
                        'briefing_pembekalan' => 'Briefing / Pembekalan Rutin',
                        'pembinaan_awal' => 'Pembinaan Awal Per Pegawai',
                        'konsultasi' => 'Konsultasi Disiplin',
                        'pemeriksaan' => 'Pemeriksaan',
                    ])->default('briefing_pembekalan')->required(),
                    DatePicker::make('tanggal')->label('Tanggal')->displayFormat('d/m/Y')->required(),
                    TimePicker::make('waktu_mulai')->label('Waktu Mulai'),
                    TimePicker::make('waktu_selesai')->label('Waktu Selesai'),
                    TextInput::make('tempat_media')->label('Tempat / Media (Tatap Muka / Virtual)'),
                    Select::make('bidang_id')->label('Bidang')->options(fn (): array => Bidang::pluck('nama', 'id')->all())->searchable(),
                    Select::make('pembina_id')->label('Pembina / Narasumber')->options(fn (): array => User::orderBy('name')->pluck('name', 'id')->all())->searchable(),
                    Select::make('pembinaan_materi_id')->label('Materi Bank Materi')->options(fn (): array => PembinaanMateri::orderBy('urutan')->pluck('judul', 'id')->all())->searchable(),
                    Textarea::make('catatan_hasil')->label('Catatan Hasil / Notulen')->rows(3)->columnSpanFull(),
                    Textarea::make('komitmen_perbaikan')->label('Komitmen Perbaikan')->rows(2)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['pembina:id,name', 'bidang:id,nama'])->withCount(['pesertas', 'buktis'])->latest('tanggal'))
            ->columns([
                TextColumn::make('tanggal')->label('Tanggal')->date('d/m/Y')->sortable(),
                TextColumn::make('judul')->label('Kegiatan')->searchable()->wrap(),
                TextColumn::make('pembina.name')->label('Pembina'),
                TextColumn::make('pesertas_count')->label('Peserta'),
                TextColumn::make('buktis_count')->label('Bukti'),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->recordActions([
                Action::make('cetak_daftar_hadir')
                    ->label('Cetak PDF')
                    ->color('gray')
                    ->url(fn (PembinaanKegiatan $record) => route('pembinaan.kegiatan.pdf', $record), shouldOpenInNewTab: true),
                Action::make('unggah_bukti')
                    ->label('Upload Bukti')
                    ->color('info')
                    ->form([
                        Select::make('jenis_bukti')->label('Jenis Bukti')->options([
                            'daftar_hadir' => 'Daftar Hadir',
                            'materi' => 'Materi yang Disampaikan',
                            'dokumen_hasil_pdf' => 'Dokumen Hasil (PDF Berita Acara / Notulen)',
                            'foto_kegiatan' => 'Foto / Screenshot Kegiatan',
                            'ttd_basah_scan' => 'Scan Tanda Tangan Basah',
                        ])->required(),
                        TextInput::make('judul_bukti')->label('Judul Bukti'),
                        FileUpload::make('file_path')->label('File Bukti')->disk('public')->directory('pembinaan/bukti')->required(),
                        Textarea::make('catatan_tambahan')->label('Catatan Tambahan (jika setelah ditutup)'),
                    ])
                    ->action(function (PembinaanKegiatan $record, array $data): void {
                        PembinaanKegiatanBukti::create(array_merge($data, [
                            'pembinaan_kegiatan_id' => $record->id,
                            'uploaded_by' => Auth::id(),
                        ]));
                        Notification::make()->title('Bukti kegiatan berhasil diunggah.')->success()->send();
                    }),
                Action::make('tutup_kegiatan')
                    ->label('Tutup Kegiatan')
                    ->color('success')
                    ->visible(fn (PembinaanKegiatan $record) => $record->status !== 'selesai')
                    ->requiresConfirmation()
                    ->action(function (PembinaanKegiatan $record): void {
                        /** @var User $aktor */
                        $aktor = Auth::user();
                        try {
                            app(DisiplinWorkflowService::class)->tutupKegiatanPembinaan($record, $aktor);
                            Notification::make()->title('Kegiatan berhasil ditutup dan dikunci.')->success()->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Bukti Belum Lengkap')->body($e->getMessage())->danger()->send();
                        }
                    }),
                EditAction::make()->visible(fn (PembinaanKegiatan $record) => $record->status !== 'selesai'),
                DeleteAction::make()
                    ->before(function (PembinaanKegiatan $record): void {
                        $record->pesertas()->delete();
                        $record->buktis()->delete();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPembinaanKegiatans::route('/'),
            'create' => CreatePembinaanKegiatan::route('/create'),
            'edit' => EditPembinaanKegiatan::route('/{record}/edit'),
        ];
    }
}
