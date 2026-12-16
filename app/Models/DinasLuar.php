<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DinasLuar extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'dinas_luars';

    protected $fillable = [
        'created_by',
        'pegawai_ids',
        'tujuan',
        'kegiatan',
        'tanggal_mulai',
        'tanggal_selesai',
        'nomor_surat_tugas',
        'file_surat_tugas',
        'keterangan',
        'laporan_hasil',
        'foto_kegiatan',
        'status',
        'diverifikasi_oleh',
        'diverifikasi_at',
        'catatan_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'pegawai_ids' => 'array',
            'foto_kegiatan' => 'array',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'diverifikasi_at' => 'datetime',
        ];
    }

    public const VERIFIER_ROLES = [
        'super_admin',
        'superadmin',
        'admin',
        'admin_kepegawaian',
        'pengelola_absensi',
    ];

    public const VIEW_ALL_ROLES = [
        'super_admin',
        'superadmin',
        'admin',
        'admin_kepegawaian',
        'pengelola_absensi',
        'pa',
        'kepala_dinas',
        'sekretaris',
        'kabid',
    ];

    public static function canVerify(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole(self::VERIFIER_ROLES);
    }

    public static function canViewAll(?User $user): bool
    {
        return $user !== null
            && ($user->hasAnyRole(self::VIEW_ALL_ROLES) || $user->isKepalaBidang());
    }

    public function isInvolved(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ((int) $this->created_by === (int) $user->id) {
            return true;
        }

        $ids = array_map('intval', $this->pegawai_ids ?? []);

        return in_array((int) $user->id, $ids, true);
    }

    public static function compressAndStorePhoto(\Illuminate\Http\UploadedFile $file, string $directory = 'dinas-luar/foto-kegiatan'): string
    {
        $realPath = $file->getRealPath();
        $raw = $realPath ? @file_get_contents($realPath) : false;
        $src = $raw !== false ? @imagecreatefromstring($raw) : false;

        if (! $src) {
            return $file->store($directory, 'public');
        }

        if (function_exists('exif_read_data') && $realPath) {
            $exif = @exif_read_data($realPath);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            $src = match ($orientation) {
                3 => imagerotate($src, 180, 0) ?: $src,
                6 => imagerotate($src, -90, 0) ?: $src,
                8 => imagerotate($src, 90, 0) ?: $src,
                default => $src,
            };
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        $maxSide = 1280;

        if ($origW > $maxSide || $origH > $maxSide) {
            $scale = min($maxSide / $origW, $maxSide / $origH);
            $newW = max(1, (int) round($origW * $scale));
            $newH = max(1, (int) round($origH * $scale));
            $dst = imagecreatetruecolor($newW, $newH);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
            imagedestroy($src);
            $src = $dst;
        }

        ob_start();
        imagejpeg($src, null, 75);
        $jpegBinary = ob_get_clean();
        imagedestroy($src);

        if ($jpegBinary === false || $jpegBinary === '') {
            return $file->store($directory, 'public');
        }

        $filename = trim($directory, '/') . '/' . \Illuminate\Support\Str::uuid() . '.jpg';
        \Illuminate\Support\Facades\Storage::disk('public')->put($filename, $jpegBinary);

        return $filename;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    /**
     * Sinkronkan jadwal Dinas Luar yang sudah diverifikasi ke tabel absensi_harians.
     */
    public function sinkronkanKeAbsensiHarian(): void
    {
        $pegawaiIds = collect($this->pegawai_ids ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        if ($pegawaiIds->isEmpty() || ! $this->tanggal_mulai || ! $this->tanggal_selesai) {
            return;
        }

        $keterangan = 'Dinas Luar: ' . $this->tujuan . ($this->kegiatan ? ' (' . $this->kegiatan . ')' : '');
        $period = CarbonPeriod::create(
            Carbon::parse($this->tanggal_mulai),
            Carbon::parse($this->tanggal_selesai)
        );

        foreach ($period as $date) {
            if (! $date->isWeekday()) {
                continue;
            }

            $tanggalStr = $date->format('Y-m-d');

            foreach ($pegawaiIds as $userId) {
                AbsensiHarian::upsertSafe(
                    [
                        'user_id' => $userId,
                        'tanggal' => $tanggalStr,
                    ],
                    [
                        'status' => 'dinas_luar',
                        'jenis_kehadiran' => 'dinas_luar',
                        'keterangan' => $keterangan,
                    ]
                );
            }
        }
    }

    public function verifikasi(User $verifier, bool $disetujui, ?string $catatan = null): void
    {
        $status = $disetujui ? 'disetujui' : 'ditolak';

        $this->update([
            'status' => $status,
            'diverifikasi_oleh' => $verifier->id,
            'diverifikasi_at' => now(),
            'catatan_verifikasi' => filled($catatan) ? trim($catatan) : null,
        ]);

        if ($disetujui) {
            $this->sinkronkanKeAbsensiHarian();
        }

        $penerimaIds = collect([$this->created_by])
            ->merge($this->pegawai_ids ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0 && $id !== (int) $verifier->id)
            ->unique();

        if ($penerimaIds->isNotEmpty()) {
            try {
                $penerima = User::whereIn('id', $penerimaIds)->get();
                $judul = $disetujui ? 'Dinas Luar Diverifikasi' : 'Dinas Luar Ditolak';
                $isi = $disetujui
                    ? "Dinas luar ke {$this->tujuan} ({$this->tanggal_mulai?->format('d/m/Y')}) telah diverifikasi oleh {$verifier->name} dan masuk jadwal absensi."
                    : "Dinas luar ke {$this->tujuan} ditolak oleh {$verifier->name}." . (filled($catatan) ? " Catatan: {$catatan}" : '');

                Notification::make()
                    ->title($judul)
                    ->body($isi)
                    ->color($disetujui ? 'success' : 'danger')
                    ->sendToDatabase($penerima);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    public function kirimNotifikasiBaru(): void
    {
        try {
            $verifiers = User::query()
                ->where('aktif', true)
                ->where('id', '!=', $this->created_by)
                ->whereHas('roles', fn ($q) => $q->whereIn('name', self::VERIFIER_ROLES))
                ->get();

            if ($verifiers->isEmpty()) {
                return;
            }

            $creatorName = $this->creator?->name ?? 'Pegawai';
            Notification::make()
                ->title('Data Dinas Luar Baru')
                ->body("{$creatorName} menambahkan Dinas Luar ke {$this->tujuan} ({$this->tanggal_mulai?->format('d/m/Y')}). Menunggu verifikasi pengelola absen.")
                ->info()
                ->sendToDatabase($verifiers);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
