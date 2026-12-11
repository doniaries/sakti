<?php

namespace App\Filament\Resources\LokasiAbsens\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Schema;

class LokasiAbsenForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Titik Lokasi')
                ->columns(2)
                ->schema([
                    TextInput::make('nama')
                        ->label('Nama Lokasi')
                        ->required()
                        ->maxLength(150)
                        ->columnSpanFull(),
                    TextInput::make('latitude')
                        ->label('Latitude')
                        ->required()
                        ->numeric(),
                    TextInput::make('longitude')
                        ->label('Longitude')
                        ->required()
                        ->numeric(),
                    TextInput::make('radius_meter')
                        ->label('Radius Toleransi (Meter)')
                        ->required()
                        ->integer()
                        ->minValue(10)
                        ->maxValue(5000)
                        ->default(100),
                    Toggle::make('aktif')
                        ->label('Lokasi Aktif')
                        ->default(true),
                    DatePicker::make('tanggal_mulai')
                        ->label('Tanggal Mulai Berlaku')
                        ->displayFormat('d/m/Y')
                        ->nullable(),
                    DatePicker::make('tanggal_selesai')
                        ->label('Tanggal Selesai Berlaku')
                        ->displayFormat('d/m/Y')
                        ->afterOrEqual('tanggal_mulai')
                        ->nullable(),
                    TimePicker::make('jam_mulai')
                        ->label('Jam Mulai Berlaku')
                        ->seconds(false)
                        ->nullable()
                        ->helperText('Opsional, misal 07:00 untuk acara wirid/upacara.'),
                    TimePicker::make('jam_selesai')
                        ->label('Jam Selesai Berlaku')
                        ->seconds(false)
                        ->nullable()
                        ->helperText('Kosongkan jika berlaku sepanjang hari.'),
                    SchemaView::make('filament.components.lokasi-map-picker')
                        ->columnSpanFull(),
                    Toggle::make('untuk_semua_pegawai')
                        ->label('Berlaku untuk Semua Pegawai (mis. Upacara / Lapangan M. Yamin)')
                        ->live()
                        ->columnSpanFull(),
                    Toggle::make('wajib_di_lokasi')
                        ->label('Wajib di Lokasi Ini (Kantor Utama Dinonaktifkan Sementara)')
                        ->helperText('Jika aktif, selama tanggal & jam berlaku, pegawai hanya boleh absen di lokasi ini dan tidak bisa absen di Kantor Utama.')
                        ->default(false)
                        ->columnSpanFull(),
                    Select::make('users')
                        ->label('Pegawai yang Diizinkan di Lokasi Ini')
                        ->relationship(
                            'users',
                            'name',
                            fn ($query) => $query->bukanSuperAdmin()->where('aktif', true)->orderBy('id')
                        )
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->visible(fn (Get $get): bool => ! (bool) $get('untuk_semua_pegawai'))
                        ->helperText('Pegawai yang dipilih tetap bisa absen di kantor induk maupun lokasi ini.')
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
