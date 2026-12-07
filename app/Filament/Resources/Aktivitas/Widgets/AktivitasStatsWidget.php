<?php

namespace App\Filament\Resources\Aktivitas\Widgets;

use App\Models\Aktivitas;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class AktivitasStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if ($user && ! $user->hasRole('super_admin')) {
            $totalUser = Aktivitas::untukUser($user)->count();
            $milikSaya = Aktivitas::where('user_id', $user->id)->count();
            $jabatanBidang = Aktivitas::untukUser($user)
                ->whereNull('user_id')
                ->where(fn ($q) => $q->whereNotNull('jabatan_id')->orWhereNotNull('bidang_id'))
                ->count();
            $global = Aktivitas::whereNull('user_id')->whereNull('jabatan_id')->count();

            return [
                Stat::make('Total Aktivitas Anda', number_format($totalUser))
                    ->description('Seluruh aktivitas yang dapat Anda pilih')
                    ->color('primary'),
                Stat::make('Aktivitas Saya', number_format($milikSaya))
                    ->description('Aktivitas khusus milik Anda')
                    ->color('success'),
                Stat::make('Aktivitas Jabatan / Bidang', number_format($jabatanBidang))
                    ->description('Berdasarkan jabatan & bidang Anda')
                    ->color('warning'),
                Stat::make('Aktivitas Global', number_format($global))
                    ->description('Dapat dipilih oleh seluruh pegawai')
                    ->color('info'),
            ];
        }

        $total = Aktivitas::count();
        $global = Aktivitas::whereNull('user_id')->whereNull('jabatan_id')->count();
        $timKreatif = Aktivitas::whereHas('rencanaAksi', fn ($ra) => $ra->where('sasaran_sub_kegiatan', 'Tugas Tambahan'))->count();
        $bidangPegawai = Aktivitas::where(function ($q) {
            $q->whereNotNull('user_id')->orWhereNotNull('jabatan_id');
        })->whereDoesntHave('rencanaAksi', fn ($ra) => $ra->where('sasaran_sub_kegiatan', 'Tugas Tambahan'))->count();

        return [
            Stat::make('Total Aktivitas', number_format($total))
                ->description('Seluruh item di Bank Aktivitas')
                ->color('primary'),
            Stat::make('Aktivitas Global', number_format($global))
                ->description('Dapat dipilih oleh seluruh pegawai')
                ->color('info'),
            Stat::make('Aktivitas Tim Kreatif', number_format($timKreatif))
                ->description('Tugas tambahan Tim Kreatif Disparpora')
                ->color('warning'),
            Stat::make('Aktivitas Bidang / Pegawai', number_format($bidangPegawai))
                ->description('Dikelompokkan per bidang / jabatan / pegawai')
                ->color('success'),
        ];
    }
}
