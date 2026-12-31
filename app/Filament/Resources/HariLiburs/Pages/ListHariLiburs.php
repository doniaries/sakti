<?php

namespace App\Filament\Resources\HariLiburs\Pages;

use App\Filament\Resources\HariLiburs\HariLiburResource;
use App\Models\HariLibur;
use App\Models\User;
use App\Services\HariLiburService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ListHariLiburs extends ListRecords
{
    protected static string $resource = HariLiburResource::class;

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua'),
            'nasional' => Tab::make('Libur Nasional')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('jenis', 'nasional')),
            'cuti_bersama' => Tab::make('Cuti Bersama')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('jenis', 'cuti_bersama')),
            'peringatan' => Tab::make('Peringatan (Non-API)')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNotIn('jenis', ['nasional', 'cuti_bersama'])),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Libur Manual')
                ->icon('heroicon-o-plus'),

            Action::make('tarik_libur_api')
                ->label('Tarik Libur Nasional (API)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('primary')
                ->visible(function (): bool {
                    /** @var User|null $user */
                    $user = Auth::user();

                    return $user !== null && $user->hasAnyRole(['super_admin', 'superadmin', 'admin']);
                })
                ->modalHeading('Tarik Hari Libur Nasional & Cuti Bersama')
                ->modalDescription('Sistem akan menyinkronkan data hari libur nasional dan cuti bersama resmi dari API publik / dataset SKB 3 Menteri dan menyimpannya secara permanen ke database lokal Anda.')
                ->modalSubmitActionLabel('Mulai Tarik Data')
                ->form([
                    TextInput::make('tahun')
                        ->label('Tahun Libur')
                        ->numeric()
                        ->default(now()->year)
                        ->required(),
                ])
                ->action(function (array $data, HariLiburService $service) {
                    $tahun = (int) ($data['tahun'] ?? now()->year);
                    $result = $service->syncFromApi($tahun);

                    if ($result['success']) {
                        Notification::make()
                            ->title('Sinkronisasi Berhasil!')
                            ->body($result['message'])
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Sinkronisasi Gagal')
                            ->body($result['message'])
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('import_libur_pdf')
                ->label('Import Surat PDF')
                ->icon('heroicon-o-document-arrow-up')
                ->color('info')
                ->visible(function (): bool {
                    /** @var User|null $user */
                    $user = Auth::user();

                    return $user !== null && $user->hasAnyRole(['super_admin', 'superadmin', 'admin']);
                })
                ->modalHeading('Import Hari Libur dari Surat Edaran PDF')
                ->modalDescription('Unggah file PDF Surat Edaran Hari Libur Nasional & Cuti Bersama. Tanggal yang sudah ada di database akan dilewati otomatis.')
                ->modalSubmitActionLabel('Import PDF')
                ->form([
                    TextInput::make('tahun')
                        ->label('Tahun Libur')
                        ->numeric()
                        ->default(now()->year)
                        ->required(),
                    FileUpload::make('file_pdf')
                        ->label('File Surat Edaran (PDF)')
                        ->acceptedFileTypes(['application/pdf'])
                        ->disk('local')
                        ->directory('temp-import-libur')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $tahun = (int) ($data['tahun'] ?? now()->year);
                    $path = Storage::disk('local')->path($data['file_pdf']);

                    try {
                        $parser = new \Smalot\PdfParser\Parser();
                        $text = $parser->parseFile($path)->getText();
                        $bulanMap = [
                            'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4,
                            'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8,
                            'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
                        ];

                        $jenis = 'nasional';
                        $inserted = 0;
                        $skipped = 0;

                        foreach (preg_split('/\R/', $text) ?: [] as $rawLine) {
                            $line = trim(preg_replace('/\s+/', ' ', $rawLine) ?? '');
                            if ($line === '') {
                                continue;
                            }
                            if (stripos($line, 'CUTI BERSAMA') !== false) {
                                $jenis = 'cuti_bersama';
                                continue;
                            }
                            if (stripos($line, 'HARI LIBUR NASIONAL') !== false) {
                                $jenis = 'nasional';
                                continue;
                            }

                            if (! preg_match('/(\d{1,2})\s*(?:[-\/]|s\.d\.?)?\s*(\d{1,2})?\s+(januari|februari|maret|april|mei|juni|juli|agustus|september|oktober|november|desember)\s+(.+)/i', $line, $m)) {
                                continue;
                            }

                            $startDay = (int) $m[1];
                            $endDay = $m[2] !== '' ? (int) $m[2] : $startDay;
                            $month = $bulanMap[strtolower($m[3])] ?? null;
                            $nama = trim(preg_replace('/^(senin|selasa|rabu|kamis|jumat|sabtu|minggu|[-,\s])+/i', '', $m[4]) ?? '');
                            if (! $month || $nama === '') {
                                continue;
                            }

                            for ($d = $startDay; $d <= $endDay; $d++) {
                                if (! checkdate($month, $d, $tahun)) {
                                    continue;
                                }
                                $tanggal = sprintf('%04d-%02d-%02d', $tahun, $month, $d);
                                if (HariLibur::whereDate('tanggal', $tanggal)->exists()) {
                                    $skipped++;
                                    continue;
                                }

                                HariLibur::create([
                                    'tanggal' => $tanggal,
                                    'nama' => $nama,
                                    'jenis' => $jenis,
                                    'sumber' => 'manual',
                                    'keterangan' => "Diimpor dari Surat Edaran PDF Tahun {$tahun}.",
                                    'is_aktif' => true,
                                ]);
                                $inserted++;
                            }
                        }

                        Notification::make()
                            ->title('Import PDF Selesai')
                            ->body("Ditambahkan: {$inserted} tanggal, dilewati (sudah ada): {$skipped} tanggal.")
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Gagal Membaca PDF')
                            ->body('Pastikan file PDF berisi teks (bukan scan gambar). Detail: ' . $e->getMessage())
                            ->danger()
                            ->send();
                    } finally {
                        Storage::disk('local')->delete($data['file_pdf']);
                    }
                }),
        ];
    }
}
