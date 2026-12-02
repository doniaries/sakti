<?php

namespace App\Filament\Resources\LokasiAbsens\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class LokasiAbsenForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama')
                    ->required(),
                TextInput::make('latitude')
                    ->required()
                    ->numeric(),
                TextInput::make('longitude')
                    ->required()
                    ->numeric(),
                TextInput::make('radius_meter')
                    ->required()
                    ->numeric()
                    ->default(100),
                Toggle::make('aktif')
                    ->required(),
            ]);
    }
}
