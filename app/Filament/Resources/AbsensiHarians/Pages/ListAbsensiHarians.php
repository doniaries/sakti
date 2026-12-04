<?php

namespace App\Filament\Resources\AbsensiHarians\Pages;

use App\Enums\JenisKehadiran;
use App\Enums\StatusKehadiran;
use App\Filament\Resources\AbsensiHarians\AbsensiHarianResource;
use App\Models\AbsensiHarian;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;
use ZeeshanTariq\FilamentStickyColumns\Concerns\InteractsWithStickyableColumns;

class ListAbsensiHarians extends ListRecords
{
    use InteractsWithStickyableColumns;

    protected static string $resource = AbsensiHarianResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Resources\AbsensiHarians\Widgets\AbsensiHarianStats::class,
        ];
    }

    public function getWidgetData(): array
    {
        $data = parent::getWidgetData();
        
        $data['tableColumnSearches'] = $data['tableColumnSearches'] ?? [];
        $data['tableFilters'] = $data['tableFilters'] ?? [];
        $data['tableSearch'] = $data['tableSearch'] ?? '';
        
        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('inputAbsenPimpinan')
                ->label('Absen Cepat Pimpinan')
                ->icon('heroicon-o-bolt')
                ->color('warning')
                ->visible(fn (): bool => Auth::user()?->hasAnyRole(['super_admin', 'admin', 'admin_kepegawaian']) ?? false)
                ->modalHeading('Absen Datang & Pulang Cepat (Pimpinan)')
                ->modalDescription('Pilih satu atau beberapa pimpinan. Jika sudah absen namun terlambat, data akan langsung diperbarui.')
                ->schema([
                    Select::make('mode_absen')
                        ->label('Jenis Absen Cepat')
                        ->options([
                            'datang' => 'Absen Datang (Masuk)',
                            'pulang' => 'Absen Pulang (Keluar)',
                            'keduanya' => 'Datang & Pulang Sekaligus',
                        ])
                        ->default('datang')
                        ->live()
                        ->required(),
                    Select::make('user_ids')
                        ->label('Pilih Pimpinan / Pegawai')
                        ->multiple()
                        ->searchable()
                        ->required()
                        ->options(function (): array {
                            $todayMap = AbsensiHarian::query()
                                ->whereDate('tanggal', today())
                                ->get(['user_id', 'jam_masuk', 'jam_pulang'])
                                ->keyBy('user_id');

                            return User::query()
                                ->bukanSuperAdmin()
                                ->where('aktif', true)
                                ->orderBy('name')
                                ->get(['id', 'name'])
                                ->mapWithKeys(function (User $u) use ($todayMap): array {
                                    $ab = $todayMap->get($u->id);
                                    $m = $ab?->jam_masuk ? substr((string) $ab->jam_masuk, 0, 5) : 'Belum';
                                    $p = $ab?->jam_pulang ? substr((string) $ab->jam_pulang, 0, 5) : 'Belum';
                                    return [$u->id => "{$u->name} (Masuk: {$m} | Pulang: {$p})"];
                                })
                                ->all();
                        }),
                    DatePicker::make('tanggal')
                        ->label('Tanggal')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->default(today())
                        ->required(),
                    TimePicker::make('jam_masuk')
                        ->label('Jam Masuk')
                        ->native(true)
                        ->seconds(false)
                        ->default('07:25')
                        ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get): bool => in_array($get('mode_absen'), ['datang', 'keduanya'], true))
                        ->required(fn (\Filament\Schemas\Components\Utilities\Get $get): bool => in_array($get('mode_absen'), ['datang', 'keduanya'], true)),
                    TimePicker::make('jam_pulang')
                        ->label('Jam Pulang')
                        ->native(true)
                        ->seconds(false)
                        ->default('16:05')
                        ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get): bool => in_array($get('mode_absen'), ['pulang', 'keduanya'], true))
                        ->required(fn (\Filament\Schemas\Components\Utilities\Get $get): bool => in_array($get('mode_absen'), ['pulang', 'keduanya'], true)),
                    Select::make('status')
                        ->label('Status Kehadiran')
                        ->options([
                            'hadir' => 'Hadir',
                            'terlambat' => 'Terlambat',
                            'dinas_luar' => 'Dinas Luar',
                        ])
                        ->default('hadir')
                        ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get): bool => in_array($get('mode_absen'), ['datang', 'keduanya'], true))
                        ->required(fn (\Filament\Schemas\Components\Utilities\Get $get): bool => in_array($get('mode_absen'), ['datang', 'keduanya'], true)),
                ])
                ->action(function (array $data): void {
                    $userIds = $data['user_ids'] ?? [];
                    $tanggal = $data['tanggal'];
                    $mode = $data['mode_absen'] ?? 'datang';
                    $count = 0;

                    foreach ($userIds as $uid) {
                        $existing = AbsensiHarian::query()
                            ->where('user_id', (int) $uid)
                            ->whereDate('tanggal', $tanggal)
                            ->first();

                        $payload = ['keterangan' => 'Absen Cepat Pimpinan'];
                        if (in_array($mode, ['datang', 'keduanya'], true)) {
                            $payload['jam_masuk'] = $data['jam_masuk'];
                            $payload['status'] = $data['status'] ?? 'hadir';
                        }
                        if (in_array($mode, ['pulang', 'keduanya'], true)) {
                            $payload['jam_pulang'] = $data['jam_pulang'];
                            if (! $existing && ! isset($payload['status'])) {
                                $payload['status'] = 'hadir';
                            }
                        }

                        if ($existing) {
                            $existing->update($payload);
                        } else {
                            AbsensiHarian::create($payload + [
                                'user_id' => (int) $uid,
                                'tanggal' => $tanggal,
                            ]);
                        }
                        $count++;
                    }

                    Notification::make()
                        ->title("Berhasil menyimpan/memperbarui absensi untuk {$count} pegawai.")
                        ->success()
                        ->send();
                }),
            Action::make('importPresencySync')
                ->label('Import dari Presency / AMOB (JSON)')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->modalHeading('Import Data Absensi dari Presency / AMOB')
                ->modalDescription('Unggah file JSON hasil export/scraping dari Presency/AMOB. Pencocokan pegawai menggunakan NIP.')
                ->schema([
                    FileUpload::make('file_json')
                        ->label('File JSON Absensi')
                        ->acceptedFileTypes(['application/json', 'text/plain', '.json'])
                        ->multiple()
                        ->storeFiles(false),
                    Textarea::make('json_text')
                        ->label('Atau Paste JSON Langsung')
                        ->rows(4)
                        ->placeholder('{"records": [{"nip": "...", "tanggal": "2026-12-01", "status": "hadir"}]}'),
                    Toggle::make('overwrite')
                        ->label('Timpa data absensi yang sudah ada di SAKTI')
                        ->default(false),
                    Toggle::make('auto_create_user')
                        ->label('Otomatis buat User baru jika NIP/Nama belum ada di SAKTI')
                        ->default(false),
                ])
                ->action(function (array $data): void {
                    $fileInput = $data['file_json'] ?? null;
                    $files = is_array($fileInput) ? $fileInput : ($fileInput ? [$fileInput] : []);
                    $jsonText = trim((string) ($data['json_text'] ?? ''));

                    if (empty($files) && $jsonText === '') {
                        Notification::make()
                            ->title('Pilih file JSON atau paste teks JSON terlebih dahulu')
                            ->warning()
                            ->send();
                        return;
                    }

                    $rows = [];
                    if ($jsonText !== '') {
                        $decoded = json_decode($jsonText, true);
                        if (is_array($decoded)) {
                            $rows = array_merge($rows, $decoded['records'] ?? $decoded['data'] ?? $decoded);
                        }
                    }

                    foreach ($files as $file) {
                        $raw = is_string($file) ? @file_get_contents($file) : @file_get_contents($file->getRealPath());
                        $decoded = json_decode((string) $raw, true);
                        if (is_array($decoded)) {
                            $rows = array_merge($rows, $decoded['records'] ?? $decoded['data'] ?? $decoded);
                        }
                    }

                    if (empty($rows)) {
                        Notification::make()
                            ->title('Data records tidak ditemukan dalam JSON')
                            ->danger()
                            ->send();
                        return;
                    }

                    $allUsers = User::query()
                        ->get(['id', 'nip', 'name']);

                    $usersByNip = $allUsers
                        ->filter(fn (User $u): bool => filled($u->nip))
                        ->keyBy(fn (User $u): string => preg_replace('/\D+/', '', (string) $u->nip));

                    $normalizeName = static function (string $val): string {
                        $base = strtolower(trim(explode(',', $val)[0] ?? $val));
                        $clean = preg_replace('/[^a-z0-9]/', '', $base) ?? '';
                        return strtr($clean, ['f' => 'p', 'v' => 'p']);
                    };

                    $usersByName = $allUsers
                        ->keyBy(fn (User $u): string => strtolower(trim((string) $u->name)));

                    $usersByBaseName = $allUsers
                        ->keyBy(fn (User $u): string => $normalizeName((string) $u->name));

                    $overwrite = (bool) ($data['overwrite'] ?? false);
                    $autoCreateUser = (bool) ($data['auto_create_user'] ?? false);
                    $imported = 0;
                    $alreadyExists = 0;
                    $nipNotFound = 0;
                    $unmatchedList = [];

                    foreach ($rows as $row) {
                        if (! is_array($row)) {
                            continue;
                        }
                        $nip = preg_replace('/\D+/', '', (string) ($row['nip'] ?? ''));
                        $namaRaw = trim((string) ($row['nama'] ?? ''));
                        $nama = strtolower($namaRaw);
                        $namaBase = $normalizeName($namaRaw);
                        $tanggal = trim((string) ($row['tanggal'] ?? ''));

                        $user = ($nip !== '' && $usersByNip->has($nip))
                            ? $usersByNip->get($nip)
                            : ($nama !== '' && $usersByName->has($nama)
                                ? $usersByName->get($nama)
                                : ($namaBase !== '' && $usersByBaseName->has($namaBase) ? $usersByBaseName->get($namaBase) : null));

                        if (! $user && $namaBase !== '') {
                            $bestPct = 0.0;
                            foreach ($usersByBaseName as $uBase => $candidate) {
                                similar_text($namaBase, (string) $uBase, $pct);
                                if ($pct >= 75.0 && $pct > $bestPct) {
                                    $bestPct = $pct;
                                    $user = $candidate;
                                }
                            }
                        }

                        if (! $user && $autoCreateUser && ($nip !== '' || $namaRaw !== '')) {
                            $emailKey = $nip !== '' ? $nip : \Illuminate\Support\Str::slug($namaRaw, '.');
                            $user = User::create([
                                'name' => $namaRaw !== '' ? $namaRaw : "Pegawai {$nip}",
                                'nip' => $nip !== '' ? $nip : null,
                                'email' => "{$emailKey}@sakti.local",
                                'password' => \Illuminate\Support\Facades\Hash::make($nip !== '' ? $nip : '12345678'),
                                'aktif' => true,
                            ]);
                            $user->assignRole('pegawai');
                            if ($nip !== '') {
                                $usersByNip->put($nip, $user);
                            }
                            if ($nama !== '') {
                                $usersByName->put($nama, $user);
                            }
                        }

                        if ($tanggal === '' || ! $user) {
                            $nipNotFound++;
                            $label = trim(($namaRaw ?: '-') . ($nip !== '' ? " ({$nip})" : ''));
                            $unmatchedList[$label] = true;
                            continue;
                        }
                        $statusRaw = strtolower(trim((string) ($row['status'] ?? 'hadir')));
                        $status = match ($statusRaw) {
                            'dl', 'dinas luar', 'dinas_luar' => 'dinas_luar',
                            'telat', 'terlambat' => 'terlambat',
                            'izin', 'i' => 'izin',
                            'sakit', 's' => 'sakit',
                            'cuti', 'c' => 'cuti',
                            'alpa', 'alpha', 'tidak_hadir', 'a' => 'tidak_hadir',
                            default => 'hadir',
                        };

                        $existing = AbsensiHarian::query()
                            ->where('user_id', $user->id)
                            ->whereDate('tanggal', $tanggal)
                            ->first();

                        if ($existing && ! $overwrite) {
                            $alreadyExists++;
                            continue;
                        }

                        $jamMasuk = $row['jam_masuk'] ?? $row['jam_masuk_aktual'] ?? null;
                        $jamPulang = $row['jam_pulang'] ?? $row['jam_pulang_aktual'] ?? null;

                        $payload = [
                            'status' => $status,
                            'jam_masuk' => $jamMasuk ?: null,
                            'jam_pulang' => $jamPulang ?: null,
                            'keterangan' => $row['keterangan'] ?? 'Import dari Presency / AMOB',
                        ];

                        if ($existing) {
                            $existing->update($payload);
                        } else {
                            AbsensiHarian::create($payload + [
                                'user_id' => $user->id,
                                'tanggal' => $tanggal,
                            ]);
                        }
                        $imported++;
                    }

                    $notif = Notification::make()
                        ->title("Import Selesai: {$imported} masuk | {$alreadyExists} sudah ada | {$nipNotFound} tidak ditemukan.")
                        ->success();

                    if (! empty($unmatchedList)) {
                        $names = array_slice(array_keys($unmatchedList), 0, 15);
                        $notif->body('Tidak cocok: ' . implode(', ', $names) . (count($unmatchedList) > 15 ? ' ...' : ''));
                    }

                    $notif->send();
                }),
            Action::make('exportPresencySync')
                ->label('Export Sync Presency (JSON)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('info')
                ->modalHeading('Export Data Absensi untuk Presency Kominfo')
                ->modalDescription('Pencocokan pegawai menggunakan NIP (bukan email). Pilih 1 pegawai jika ingin uji coba pada akun Anda sendiri terlebih dahulu.')
                ->schema([
                    Select::make('bulan')
                        ->label('Bulan')
                        ->options([
                            1 => 'Januari',
                            2 => 'Februari',
                            3 => 'Maret',
                            4 => 'April',
                            5 => 'Mei',
                            6 => 'Juni',
                            7 => 'Juli',
                            8 => 'Agustus',
                            9 => 'September',
                            10 => 'Oktober',
                            11 => 'November',
                            12 => 'Desember',
                        ])
                        ->default((int) now()->format('n'))
                        ->required(),
                    TextInput::make('tahun')
                        ->label('Tahun')
                        ->numeric()
                        ->default((int) now()->format('Y'))
                        ->minValue(2020)
                        ->maxValue(2100)
                        ->required(),
                    DatePicker::make('tanggal_dari')
                        ->label('Dari Tanggal (Opsional)')
                        ->displayFormat('d/m/Y')
                        ->placeholder('Kosongkan untuk 1 bulan penuh')
                        ->helperText('Isi rentang tanggal jika tidak ingin export 1 bulan penuh.'),
                    DatePicker::make('tanggal_sampai')
                        ->label('Sampai Tanggal (Opsional)')
                        ->displayFormat('d/m/Y')
                        ->placeholder('Kosongkan untuk 1 bulan penuh'),
                    Toggle::make('timpa_data')
                        ->label('Timpa Data di Presency?')
                        ->helperText('Aktifkan jika ingin menimpa sel yang sudah terisi di Presency, atau nonaktifkan untuk hanya mengisi sel kosong.')
                        ->default(false),
                    Select::make('user_id')
                        ->label('Filter Pegawai (Per Nama / Semua)')
                        ->placeholder('Semua Pegawai')
                        ->searchable()
                        ->options(fn (): array => User::query()
                            ->whereNotNull('nip')
                            ->where('nip', '!=', '')
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (User $u): array => [$u->id => "{$u->name} ({$u->nip})"])
                            ->all()),
                ])
                ->action(function (array $data) {
                    $bulan = (int) $data['bulan'];
                    $tahun = (int) $data['tahun'];
                    $tanggalDari = ! empty($data['tanggal_dari']) ? \Carbon\Carbon::parse($data['tanggal_dari'])->format('Y-m-d') : null;
                    $tanggalSampai = ! empty($data['tanggal_sampai']) ? \Carbon\Carbon::parse($data['tanggal_sampai'])->format('Y-m-d') : null;
                    $timpaData = (bool) ($data['timpa_data'] ?? false);
                    $userId = $data['user_id'] ?? null;

                    $query = AbsensiHarian::query()
                        ->with('user:id,name,nip,email_resmi')
                        ->when(
                            $tanggalDari || $tanggalSampai,
                            function ($q) use ($tanggalDari, $tanggalSampai): void {
                                if ($tanggalDari && $tanggalSampai) {
                                    $q->whereBetween('tanggal', [$tanggalDari, $tanggalSampai]);
                                } elseif ($tanggalDari) {
                                    $q->whereDate('tanggal', '>=', $tanggalDari);
                                } else {
                                    $q->whereDate('tanggal', '<=', $tanggalSampai);
                                }
                            },
                            fn ($q) => $q->whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan)
                        )
                        ->whereHas('user', fn ($q) => $q->whereNotNull('nip')->where('nip', '!=', ''));

                    if (filled($userId)) {
                        $query->where('user_id', (int) $userId);
                    }

                    $records = $query->orderBy('tanggal')->get()
                        ->map(function (AbsensiHarian $row): ?array {
                            $status = $row->status;
                            $jenis = $row->jenis_kehadiran;

                            if ($status === StatusKehadiran::LIBUR || $status === StatusKehadiran::CUTI) {
                                return null;
                            }

                            $keteranganId = match (true) {
                                $status === StatusKehadiran::DINAS_LUAR || $jenis === JenisKehadiran::DINAS_LUAR => '2',
                                $status === StatusKehadiran::HADIR || $status === StatusKehadiran::TERLAMBAT => '1',
                                $status === StatusKehadiran::IZIN => '3',
                                $status === StatusKehadiran::SAKIT => '5',
                                $status === StatusKehadiran::CUTI => '7',
                                $status === StatusKehadiran::TIDAK_HADIR => '6',
                                default => null,
                            };

                            if ($keteranganId === null) {
                                return null;
                            }

                            $nipClean = preg_replace('/[\s-]+/', '', (string) $row->user?->nip);
                            if ($nipClean === '') {
                                return null;
                            }

                            $jamMasuk = filled($row->jam_masuk)
                                ? substr((string) $row->jam_masuk, 0, 8)
                                : '07:30:00';

                            return [
                                'nip' => $nipClean,
                                'nama' => (string) $row->user?->name,
                                'email_resmi' => $row->user?->email_resmi,
                                'tanggal' => $row->tanggal?->format('Y-m-d'),
                                'keterangan_id' => $keteranganId,
                                'keterangan_label' => $status?->getLabel() ?? 'Hadir',
                                'jam_masuk' => $keteranganId === '1' ? $jamMasuk : '00:00:00',
                            ];
                        })
                        ->filter()
                        ->values()
                        ->all();

                    $periodeLabel = ($tanggalDari && $tanggalSampai)
                        ? "{$tanggalDari}_sd_{$tanggalSampai}"
                        : ($tanggalDari ?: ($tanggalSampai ?: sprintf('%04d-%02d', $tahun, $bulan)));
                    $payload = [
                        'generated_at' => now()->toIso8601String(),
                        'periode' => $periodeLabel,
                        'timpa_data' => $timpaData,
                        'total' => count($records),
                        'records' => $records,
                    ];

                    $filename = sprintf('presency-sync-%s.json', $periodeLabel);

                    return response()->streamDownload(
                        function () use ($payload): void {
                            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                        },
                        $filename,
                        ['Content-Type' => 'application/json']
                    );
                }),
        ];
    }
}
