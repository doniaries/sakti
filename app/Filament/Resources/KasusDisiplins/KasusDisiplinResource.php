<?php

namespace App\Filament\Resources\KasusDisiplins;

use App\Filament\Resources\KasusDisiplins\Pages\CreateKasusDisiplin;
use App\Filament\Resources\KasusDisiplins\Pages\ListKasusDisiplins;
use App\Filament\Resources\KasusDisiplins\Pages\ViewKasusDisiplin;
use App\Models\KasusDisiplin;
use App\Models\PengaturanAplikasi;
use App\Models\User;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class KasusDisiplinResource extends Resource
{
    protected static ?string $model = KasusDisiplin::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static ?string $navigationLabel = 'Penegakan Disiplin';

    protected static string|\UnitEnum|null $navigationGroup = 'Pembinaan & Disiplin ASN';

    protected static ?int $navigationSort = 1;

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

        return $user?->can('viewAny', KasusDisiplin::class) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Kasus & Pegawai ASN (PNS / PPPK)')
                    ->description('Pegawai berstatus kontrak dikecualikan. Aturan PNS dan PPPK dipisahkan otomatis.')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->label('Pegawai (PNS / PPPK)')
                            ->options(fn (): array => User::query()
                                ->whereIn('status_kepegawaian', ['pns', 'pppk', 'pppk_paruh_waktu'])
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->required(),
                        Select::make('sumber_deteksi')
                            ->label('Sumber Temuan')
                            ->options([
                                'manual' => 'Temuan Manual Atasan',
                                'otomatis_presensi' => 'Deteksi Presensi / Statistik',
                                'amob' => 'Sinkronisasi AMOB',
                                'pengaduan' => 'Pengaduan / Konsultasi',
                            ])
                            ->default('manual')
                            ->required(),
                        Select::make('dasar_pelanggaran')
                            ->label('Dasar Pelanggaran Kewajiban')
                            ->options([
                                'tidak_hadir' => 'Tidak Masuk Kerja Tanpa Keterangan (Alpa)',
                                'terlambat' => 'Terlambat Masuk Kerja Berulang',
                                'pulang_cepat' => 'Pulang Cepat Sebelum Waktunya',
                                'lhk_kinerja' => 'Tidak Menyusun LHK / e-Kinerja',
                                'kewajiban_lain' => 'Pelanggaran Kewajiban ASN Lainnya',
                            ])
                            ->default('tidak_hadir')
                            ->required(),
                        Select::make('kategori_dugaan')
                            ->label('Kategori Dugaan Awal')
                            ->options([
                                'ringan' => 'Ringan',
                                'sedang' => 'Sedang',
                                'berat' => 'Berat',
                            ])
                            ->default('ringan')
                            ->required(),
                        DatePicker::make('tanggal_mulai_pelanggaran')
                            ->label('Tanggal Mulai Pelanggaran')
                            ->displayFormat('d/m/Y'),
                        DatePicker::make('tanggal_akhir_pelanggaran')
                            ->label('Tanggal Akhir Pelanggaran')
                            ->displayFormat('d/m/Y'),
                        TextInput::make('jumlah_hari_pelanggaran')
                            ->label('Jumlah Hari Pelanggaran')
                            ->numeric()
                            ->default(1),
                        DatePicker::make('tanggal_dugaan_diketahui')
                            ->label('Tanggal Dugaan Diketahui (Titik Hitung 30 Hari)')
                            ->displayFormat('d/m/Y')
                            ->default(now())
                            ->required(),
                        TextInput::make('sumber_diketahui')
                            ->label('Sumber Diketahui')
                            ->default('Temuan Atasan Langsung')
                            ->required(),
                        Checkbox::make('is_penugasan_lisan_tanpa_st')
                            ->label('Kasus terkait penugasan lisan tanpa Surat Tugas (dasar pelanggaran tetap kewajiban umum presensi/LHK)')
                            ->columnSpanFull(),
                        Textarea::make('uraian_dugaan')
                            ->label('Uraian Faktual Dugaan Pelanggaran')
                            ->rows(3)
                            ->required()
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var User|null $user */
                $user = Auth::user();
                $query->with(['pegawai:id,name,nip', 'atasanLangsung:id,name', 'bidang:id,nama'])->latest('id');

                if (! $user) {
                    return $query->whereRaw('1 = 0');
                }

                if ($user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pa', 'kadis', 'sekretaris'])) {
                    return $query;
                }

                return $query->where(function (Builder $q) use ($user): void {
                    $q->where('user_id', $user->id)
                        ->orWhere('atasan_langsung_id', $user->id)
                        ->orWhere('pejabat_pemeriksa_id', $user->id)
                        ->orWhere('pejabat_penghukum_id', $user->id);

                    if ($user->isKepalaBidang() && $user->bidang_id) {
                        $q->orWhere('bidang_id', $user->bidang_id);
                    }
                });
            })
            ->columns([
                TextColumn::make('nomor_register')->label('Register')->searchable()->sortable(),
                TextColumn::make('pegawai.name')->label('Pegawai')->searchable()->sortable(),
                TextColumn::make('jenis_asn')->label('ASN')->badge()->formatStateUsing(fn (string $state) => strtoupper(str_replace('_', ' ', $state))),
                TextColumn::make('status_alur')->label('Tahap Alur')->badge()->formatStateUsing(fn (string $state) => KasusDisiplin::TAHAP_LABELS[$state] ?? $state),
                TextColumn::make('tanggal_dugaan_diketahui')->label('Diketahui')->date('d/m/Y')->sortable(),
                TextColumn::make('deadline_perbup_30_hari_at')->label('Batas 30 Hari')->date('d/m/Y')->color('warning'),
            ])
            ->filters([
                SelectFilter::make('jenis_asn')->options(['pns' => 'PNS', 'pppk' => 'PPPK', 'pppk_paruh_waktu' => 'PPPK Paruh Waktu']),
                SelectFilter::make('status_alur')->options(KasusDisiplin::TAHAP_LABELS),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKasusDisiplins::route('/'),
            'create' => CreateKasusDisiplin::route('/create'),
            'view' => ViewKasusDisiplin::route('/{record}'),
        ];
    }
}
