<?php

namespace App\Filament\Resources\HibahSpjs\Schemas;

use App\Enums\NamaBank;
use App\Models\Hibah;
use App\Models\HibahPencairan;
use App\Models\HibahRincian;
use App\Models\MasterToko;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class HibahSpjForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi SPJ & Nota Pesanan Hibah')
                ->columns(2)
                ->schema([
                    Select::make('hibah_id')
                        ->label('Program Hibah Organisasi')
                        ->relationship(
                            'hibah',
                            'judul_usulan',
                            function (Builder $query): Builder {
                                /** @var User|null $user */
                                $user = Auth::user();
                                if ($user && $user->hasRole('penerima_hibah') && ! $user->hasAnyRole(['super_admin', 'superadmin', 'admin'])) {
                                    $query->whereHas('penerimaHibah', fn (Builder $q): Builder => $q->where(fn (Builder $s): Builder => $s->where('user_id', $user->id)->orWhere('ketua_user_id', $user->id)));
                                }

                                return $query->whereIn('status', ['berjalan', 'lpj']);
                            }
                        )
                        ->getOptionLabelFromRecordUsing(fn (Hibah $h): string => ($h->penerimaHibah?->nama_lembaga ?? 'Hibah') . ' — ' . $h->judul_usulan)
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(function ($state, Set $set): void {
                            if (! $state) {
                                return;
                            }
                            $hibah = Hibah::with('penerimaHibah')->find($state);
                            if ($hibah?->penerimaHibah) {
                                $set('ketua_user_id', $hibah->penerimaHibah->ketua_user_id);
                                $set('tahun_anggaran', $hibah->tahun_anggaran);
                            }
                        })
                        ->required()
                        ->columnSpanFull(),

                    Select::make('hibah_pencairan_id')
                        ->label('Termin Pencairan (Opsional)')
                        ->options(fn (Get $get): array => $get('hibah_id')
                            ? HibahPencairan::where('hibah_id', $get('hibah_id'))
                                ->orderBy('termin_ke')
                                ->get()
                                ->mapWithKeys(fn (HibahPencairan $p): array => [$p->id => "Termin {$p->termin_ke} — Rp " . number_format((float) $p->jumlah, 0, ',', '.')])
                                ->all()
                            : [])
                        ->nullable(),

                    Select::make('hibah_rincian_id')
                        ->label('Pos Rincian Anggaran Hibah')
                        ->options(fn (Get $get): array => $get('hibah_id')
                            ? HibahRincian::whereHas('hibahKegiatan', fn (Builder $q): Builder => $q->where('hibah_id', $get('hibah_id')))
                                ->pluck('uraian', 'id')
                                ->all()
                            : [])
                        ->searchable()
                        ->nullable(),

                    DatePicker::make('tanggal_pengajuan')
                        ->label('Tanggal Nota Pesanan / SPJ')
                        ->displayFormat('d/m/Y')
                        ->default(now())
                        ->required(),

                    DatePicker::make('tanggal_batas_pengiriman')
                        ->label('Batas Pengiriman Barang')
                        ->displayFormat('d/m/Y')
                        ->default(now()->addDays(7)),

                    Select::make('bendahara_user_id')
                        ->label('Bendahara Organisasi (Pengaju)')
                        ->relationship('bendaharaUser', 'name')
                        ->default(fn () => Auth::id())
                        ->searchable()
                        ->required(),

                    Select::make('ketua_user_id')
                        ->label('Ketua Organisasi (Penyetuju)')
                        ->relationship('ketuaUser', 'name')
                        ->searchable()
                        ->nullable(),
                ]),

            Section::make('Rekanan / Toko & Penerima Pembayaran')
                ->columns(2)
                ->schema([
                    Select::make('master_toko_id')
                        ->label('Pilih Toko / Rekanan')
                        ->relationship('masterToko', 'nama_toko', fn (Builder $q): Builder => $q->where('is_active', true))
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(function ($state, Set $set): void {
                            if (! $state) {
                                return;
                            }
                            $toko = MasterToko::find($state);
                            if ($toko) {
                                $set('nama_toko', $toko->nama_toko);
                                $set('alamat_toko', $toko->alamat);
                                $set('telepon_toko', $toko->telepon);
                                $set('nama_bank', $toko->nama_bank instanceof \BackedEnum ? $toko->nama_bank->value : $toko->nama_bank);
                                $set('penerima_nama', $toko->nama_pemilik);
                                $set('penerima_identitas', $toko->nomor_rekening);
                            }
                        })
                        ->nullable(),

                    TextInput::make('nama_toko')
                        ->label('Nama Toko / Penyedia')
                        ->required()
                        ->maxLength(200),

                    TextInput::make('alamat_toko')
                        ->label('Alamat Toko')
                        ->maxLength(255),

                    TextInput::make('telepon_toko')
                        ->label('Telepon Toko')
                        ->maxLength(50),

                    TextInput::make('penerima_nama')
                        ->label('Nama Penerima (di Kwitansi)')
                        ->maxLength(150),

                    TextInput::make('penerima_identitas')
                        ->label('No. Rekening / NPWP Penerima')
                        ->maxLength(150),

                    Select::make('nama_bank')
                        ->label('Bank')
                        ->options(NamaBank::class)
                        ->searchable()
                        ->nullable(),

                    TextInput::make('metode_pembayaran')
                        ->label('Metode Pembayaran')
                        ->default('Non Tunai / Transfer Bank')
                        ->maxLength(150),
                ]),

            Section::make('Rincian Item Belanja (Nota Pesanan)')
                ->schema([
                    Repeater::make('details')
                        ->relationship()
                        ->columns(4)
                        ->schema([
                            TextInput::make('nama_item_belanja')
                                ->label('Nama Barang / Jasa')
                                ->required()
                                ->columnSpan(2),
                            TextInput::make('satuan')
                                ->label('Satuan')
                                ->default('Unit')
                                ->required(),
                            TextInput::make('kuantitas')
                                ->label('Qty')
                                ->numeric()
                                ->default(1)
                                ->required(),
                            TextInput::make('harga_satuan')
                                ->label('Harga Satuan (Rp)')
                                ->numeric()
                                ->default(0)
                                ->required()
                                ->columnSpan(2),
                        ])
                        ->minItems(1)
                        ->defaultItems(1),
                ]),

            Section::make('Syarat & Bukti Dokumen SPJ Hibah')
                ->columns(3)
                ->schema([
                    FileUpload::make('file_nota_penjual')
                        ->label('Faktur / Nota Asli Penjual')
                        ->disk('public')
                        ->directory('hibah-spj/nota')
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(10240),

                    FileUpload::make('file_kwitansi')
                        ->label('Kwitansi Bertandatangan (PDF / Gambar / Excel)')
                        ->disk('public')
                        ->directory('hibah-spj/kwitansi')
                        ->acceptedFileTypes([
                            'application/pdf',
                            'image/jpeg',
                            'image/png',
                            'image/webp',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                        ])
                        ->maxSize(10240),

                    FileUpload::make('file_dokumentasi_barang')
                        ->label('Foto Dokumentasi Fisik Barang (Gambar Maks. 2 MB)')
                        ->image()
                        ->disk('public')
                        ->directory('hibah-spj/foto')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(2048),
                ]),
        ]);
    }
}
