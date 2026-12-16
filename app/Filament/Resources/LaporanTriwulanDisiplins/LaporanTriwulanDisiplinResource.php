<?php

namespace App\Filament\Resources\LaporanTriwulanDisiplins;

use App\Filament\Resources\LaporanTriwulanDisiplins\Pages\ListLaporanTriwulanDisiplins;
use App\Models\LaporanTriwulanDisiplin;
use App\Models\PengaturanAplikasi;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class LaporanTriwulanDisiplinResource extends Resource
{
    protected static ?string $model = LaporanTriwulanDisiplin::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?string $navigationLabel = 'Laporan Triwulan BKPSDM';

    protected static string|\UnitEnum|null $navigationGroup = 'Pembinaan & Disiplin ASN';

    protected static ?int $navigationSort = 5;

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

        return $user?->hasAnyRole(['super_admin', 'admin', 'admin_kepegawaian', 'pa']) ?? false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('penyetujuKadis:id,name')->latest('tahun')->latest('triwulan'))
            ->columns([
                TextColumn::make('tahun')->label('Tahun')->sortable(),
                TextColumn::make('triwulan')->label('Triwulan')->formatStateUsing(fn ($state) => "Triwulan {$state}"),
                TextColumn::make('periode_mulai')->label('Mulai')->date('d/m/Y'),
                TextColumn::make('periode_selesai')->label('Selesai')->date('d/m/Y'),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('penyetujuKadis.name')->label('Persetujuan Kadis')->placeholder('Belum disetujui'),
            ])
            ->recordActions([
                Action::make('unduh_pdf')
                    ->label('PDF')
                    ->color('danger')
                    ->visible(fn (LaporanTriwulanDisiplin $r) => filled($r->file_pdf))
                    ->url(fn (LaporanTriwulanDisiplin $r) => asset('storage/' . $r->file_pdf), shouldOpenInNewTab: true),
                Action::make('unduh_excel')
                    ->label('Excel')
                    ->color('success')
                    ->visible(fn (LaporanTriwulanDisiplin $r) => filled($r->file_excel))
                    ->url(fn (LaporanTriwulanDisiplin $r) => asset('storage/' . $r->file_excel), shouldOpenInNewTab: true),
                Action::make('setujui_kadis')
                    ->label('Setujui (Kadis)')
                    ->color('primary')
                    ->visible(function (LaporanTriwulanDisiplin $r): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return $r->status !== 'disetujui_kadis' && ($user?->hasAnyRole(['pa', 'super_admin']) ?? false);
                    })
                    ->requiresConfirmation()
                    ->action(function (LaporanTriwulanDisiplin $r): void {
                        $r->update([
                            'status' => 'disetujui_kadis',
                            'disetujui_kadis_id' => Auth::id(),
                            'disetujui_at' => now(),
                        ]);
                        Notification::make()->title('Laporan Triwulan disetujui Kepala Dinas.')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListLaporanTriwulanDisiplins::route('/')];
    }
}
