<?php

namespace App\Filament\Resources\KonsultasiPengaduans;

use App\Filament\Resources\KonsultasiPengaduans\Pages\ListKonsultasiPengaduans;
use App\Models\KonsultasiPengaduan;
use App\Models\PengaturanAplikasi;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class KonsultasiPengaduanResource extends Resource
{
    protected static ?string $model = KonsultasiPengaduan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Konsultasi & Pengaduan Rahasia';

    protected static string|\UnitEnum|null $navigationGroup = 'Pembinaan & Disiplin ASN';

    protected static ?int $navigationSort = 4;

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

        return ($user?->hasAnyRole(['super_admin', 'admin_kepegawaian', 'pa']) ?? false)
            || ($user?->isKepalaBidang() ?? false);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var User|null $user */
                $user = Auth::user();
                $query->with(['pelapor:id,name', 'bidang:id,nama', 'penangan:id,name'])->latest('id');

                if (! $user) {
                    return $query->whereRaw('1 = 0');
                }

                // Terlapor DILARANG melihat tiket yang melaporkannya
                $query->where(function (Builder $q) use ($user): void {
                    $q->whereNull('terlapor_id')->orWhere('terlapor_id', '!=', $user->id);
                });

                if ($user->hasAnyRole(['super_admin', 'admin_kepegawaian', 'pa'])) {
                    return $query;
                }

                return $query->where('bidang_id', $user->bidang_id);
            })
            ->columns([
                TextColumn::make('kode_tiket')->label('Tiket')->searchable(),
                TextColumn::make('jenis')->label('Jenis')->badge(),
                TextColumn::make('judul')->label('Topik')->searchable()->wrap(),
                TextColumn::make('pelapor_display')
                    ->label('Pelapor')
                    ->state(function (KonsultasiPengaduan $record): string {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return $record->bolehLihatIdentitasPelapor($user)
                            ? ($record->pelapor?->name ?? '-')
                            : 'Dirahasiakan';
                    }),
                TextColumn::make('jadwal_konsultasi_at')->label('Jadwal Konsultasi')->dateTime('d/m/Y H:i'),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->recordActions([
                Action::make('tanggapi')
                    ->label('Tanggapi')
                    ->color('primary')
                    ->form([
                        Select::make('status')->label('Status')->options([
                            'ditelaah' => 'Ditelaah',
                            'ditindaklanjuti' => 'Ditindaklanjuti',
                            'selesai' => 'Selesai',
                        ])->required(),
                        Textarea::make('tanggapan_resmi')->label('Tanggapan Resmi')->rows(3)->required(),
                    ])
                    ->action(function (KonsultasiPengaduan $record, array $data): void {
                        $record->update([
                            'status' => $data['status'],
                            'tanggapan_resmi' => $data['tanggapan_resmi'],
                            'penangan_id' => Auth::id(),
                            'ditanggapi_at' => now(),
                        ]);
                        Notification::make()->title('Tanggapan berhasil disimpan.')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListKonsultasiPengaduans::route('/')];
    }
}
