<?php

namespace App\Filament\Resources\LokasiAbsens\Tables;

use App\Filament\Resources\LokasiAbsens\LokasiAbsenResource;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class LokasiAbsensTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('users'))
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama Lokasi')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('latitude')
                    ->numeric(6)
                    ->sortable(),
                TextColumn::make('longitude')
                    ->numeric(6)
                    ->sortable(),
                TextColumn::make('radius_meter')
                    ->label('Radius')
                    ->suffix(' m')
                    ->sortable(),
                IconColumn::make('untuk_semua_pegawai')
                    ->label('Semua Pegawai')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('users_count')
                    ->label('Pegawai Khusus')
                    ->badge()
                    ->formatStateUsing(fn ($state, $record): string => $record->untuk_semua_pegawai ? 'Semua' : "{$state} Pegawai")
                    ->color(fn ($record): string => $record->untuk_semua_pegawai ? 'success' : 'info'),
                ToggleColumn::make('aktif')
                    ->label('Aktif'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make()
                    ->url(fn ($record): string => LokasiAbsenResource::getUrl('edit', ['record' => $record])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
