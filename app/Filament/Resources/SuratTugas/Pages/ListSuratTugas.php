<?php

declare(strict_types=1);

namespace App\Filament\Resources\SuratTugas\Pages;

use App\Filament\Resources\SuratTugas\SuratTugasResource;
use App\Models\SuratTugas;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListSuratTugas extends ListRecords
{
    protected static string $resource = SuratTugasResource::class;

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua')
                ->badge(fn (): int => SuratTugas::query()->count()),
            'biasa' => Tab::make('Surat Tugas Biasa')
                ->badge(fn (): int => SuratTugas::query()
                    ->where(fn (Builder $q) => $q->whereNull('nomor_surat')->orWhere('nomor_surat', 'not like', '%/TK/%'))
                    ->count())
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where(
                    fn (Builder $q) => $q->whereNull('nomor_surat')->orWhere('nomor_surat', 'not like', '%/TK/%')
                )),
            'tim_kreatif' => Tab::make('Tim Kreatif')
                ->badge(fn (): int => SuratTugas::query()->where('nomor_surat', 'like', '%/TK/%')->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('nomor_surat', 'like', '%/TK/%')),
        ];
    }
}
