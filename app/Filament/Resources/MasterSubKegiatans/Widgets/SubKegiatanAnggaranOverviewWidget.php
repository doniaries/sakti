<?php

declare(strict_types=1);

namespace App\Filament\Resources\MasterSubKegiatans\Widgets;

use App\Models\MasterSubKegiatan;
use App\Support\FormatHelper;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;

class SubKegiatanAnggaranOverviewWidget extends StatsOverviewWidget
{
    public ?Model $record = null;

    protected int | array | null $columns = [
        'default' => 2,
        'md' => 4,
    ];

    protected function getStats(): array
    {
        if (! $this->record instanceof MasterSubKegiatan) {
            $tahunAktif = \App\Models\PengaturanAplikasi::getTahunAnggaranAktif();
            $rawTahun = request()->query('tahun');
            if (! filled($rawTahun) && request()->is('livewire/*') && request()->header('Referer')) {
                $refQuery = [];
                parse_str(parse_url(request()->header('Referer'), PHP_URL_QUERY) ?? '', $refQuery);
                $rawTahun = $refQuery['tahun'] ?? null;
            }
            $selectedTahun = filled($rawTahun) ? (int) $rawTahun : $tahunAktif;

            $subIds = MasterSubKegiatan::query()->where('tahun_anggaran', $selectedTahun)->pluck('id');
            $pagu = (float) \App\Models\RincianAnggaranBelanja::query()->whereIn('sub_kegiatan_id', $subIds)->sum('pagu_total');
            $realisasi = (float) \App\Models\RincianAnggaranBelanja::query()->whereIn('sub_kegiatan_id', $subIds)->sum('nilai_realisasi');
            $sisa = $pagu - $realisasi;
            $persen = $pagu > 0 ? round(($realisasi / $pagu) * 100, 1) : 0;

            return [
                Stat::make('Tahun Anggaran', "TA {$selectedTahun}")
                    ->description($subIds->count() . ' Sub Kegiatan')
                    ->descriptionIcon('heroicon-m-calendar-days')
                    ->color('primary'),

                Stat::make('Total Pagu Anggaran', FormatHelper::rupiah($pagu))
                    ->description('Seluruh Sub Kegiatan')
                    ->descriptionIcon('heroicon-m-banknotes')
                    ->color('info'),

                Stat::make('Realisasi SPJ', FormatHelper::rupiah($realisasi))
                    ->description("{$persen}% Serapan Anggaran")
                    ->descriptionIcon('heroicon-m-arrow-trending-up')
                    ->color($realisasi > 0 ? 'warning' : 'gray'),

                Stat::make('Sisa Anggaran', FormatHelper::rupiah($sisa))
                    ->description($sisa > 0 ? 'Bisa Dibelanjakan' : 'Pagu Habis / Terpenuhi')
                    ->descriptionIcon('heroicon-m-check-badge')
                    ->color($sisa > 0 ? 'success' : 'danger'),
            ];
        }

        /** @var MasterSubKegiatan $sub */
        $sub = $this->record;

        $pagu = (float) $sub->total_pagu;
        $realisasi = (float) $sub->total_realisasi;
        $sisa = (float) $sub->sisa_pagu;
        $persen = $pagu > 0 ? round(($realisasi / $pagu) * 100, 1) : 0;
        $jumlahItem = $sub->rincianAnggarans()->count();

        return [
            Stat::make('Tahun Anggaran', 'TA ' . ($sub->tahun_anggaran ?: date('Y')))
                ->description($sub->kegiatan?->bidang?->nama ?? 'Semua Bidang')
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('primary'),

            Stat::make('Total Pagu Anggaran', FormatHelper::rupiah($pagu))
                ->description("{$jumlahItem} Item Belanja")
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('info'),

            Stat::make('Realisasi SPJ', FormatHelper::rupiah($realisasi))
                ->description("{$persen}% Serapan Anggaran")
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color($realisasi > 0 ? 'warning' : 'gray'),

            Stat::make('Sisa Anggaran', FormatHelper::rupiah($sisa))
                ->description($sisa > 0 ? 'Bisa Dibelanjakan' : 'Pagu Habis / Terpenuhi')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color($sisa > 0 ? 'success' : 'danger'),

            Stat::make('Sub Kegiatan', $sub->nama_sub_kegiatan ?: '-')
                ->description($sub->kode_sub_kegiatan ?: '-')
                ->descriptionIcon('heroicon-m-hashtag')
                ->color('gray')
                ->extraAttributes(['class' => 'md:col-span-2 [&_.fi-wi-stats-overview-stat-value]:!text-sm [&_.fi-wi-stats-overview-stat-value]:!leading-snug']),

            Stat::make('Penanggung Jawab (JF)', $sub->jf?->name ?? 'Belum Ditugaskan')
                ->description('Pejabat Fungsional')
                ->descriptionIcon('heroicon-m-user')
                ->color($sub->jf ? 'success' : 'gray'),

            Stat::make('Bidang', $sub->kegiatan?->bidang?->nama ?? '-')
                ->description($sub->kegiatan?->kode_kegiatan ? "Kegiatan: {$sub->kegiatan->kode_kegiatan}" : 'Unit Kerja')
                ->descriptionIcon('heroicon-m-building-office')
                ->color('primary'),

            Stat::make('Status DPA', $sub->is_locked ? 'Terkunci' : 'Terbuka')
                ->description($sub->is_locked ? 'Baku sesuai DPA' : 'Mode Pergeseran')
                ->descriptionIcon($sub->is_locked ? 'heroicon-m-lock-closed' : 'heroicon-m-lock-open')
                ->color($sub->is_locked ? 'danger' : 'warning'),
        ];
    }
}
