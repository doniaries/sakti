<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MasterSyaratBelanja extends Model
{
    use HasFactory;

    protected $table = 'master_syarat_belanja';

    protected $fillable = [
        'master_jenis_belanja_id',
        'jenis_belanja',
        'metode_pengadaan',
        'nama_syarat',
        'keterangan',
        'is_required',
        'urutan',
        'aktif',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'aktif' => 'boolean',
        'urutan' => 'integer',
    ];

    public function masterJenisBelanja(): BelongsTo
    {
        return $this->belongsTo(MasterJenisBelanja::class, 'master_jenis_belanja_id');
    }

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            $model->aktif = true;

            if ($model->master_jenis_belanja_id && $parent = $model->masterJenisBelanja) {
                if (empty($model->jenis_belanja)) {
                    $model->jenis_belanja = $parent->kode;
                }
                if (empty($model->metode_pengadaan)) {
                    $model->metode_pengadaan = $parent->metode_pengadaan;
                }
            }

            if (empty($model->urutan)) {
                $query = static::query();
                if ($model->master_jenis_belanja_id) {
                    $query->where('master_jenis_belanja_id', $model->master_jenis_belanja_id);
                } else {
                    $query->where('jenis_belanja', $model->jenis_belanja);
                }
                $max = $query->max('urutan') ?? 0;
                $model->urutan = $max + 1;
            }
        });

        static::saving(function (self $model): void {
            if ($model->master_jenis_belanja_id && $parent = $model->masterJenisBelanja) {
                $model->jenis_belanja = $parent->kode;
                if ($parent->metode_pengadaan !== 'semua') {
                    $model->metode_pengadaan = $parent->metode_pengadaan;
                }
            }
        });
    }

    /**
     * Ambil daftar syarat belanja aktif untuk PengajuanSpj dengan cache per-request.
     *
     * @return \Illuminate\Support\Collection<int, self>
     */
    public static function forSpj(PengajuanSpj $record): \Illuminate\Support\Collection
    {
        static $cache = [];
        $key = ($record->jenis_belanja ?? '') . '|' . ($record->metode_pengadaan ?? '');

        if (isset($cache[$key])) {
            return $cache[$key];
        }

        $masterJenis = MasterJenisBelanja::where('kode', $record->jenis_belanja)->first();

        return $cache[$key] = static::query()
            ->where('aktif', true)
            ->where(function ($q) use ($record) {
                $q->where('metode_pengadaan', $record->metode_pengadaan)
                    ->orWhere('metode_pengadaan', 'semua');
            })
            ->where(function ($q) use ($record, $masterJenis) {
                $q->where('jenis_belanja', $record->jenis_belanja)
                    ->orWhere('jenis_belanja', 'semua');
                if ($masterJenis) {
                    $q->orWhere('master_jenis_belanja_id', $masterJenis->id);
                }
            })
            ->orderBy('urutan')
            ->get();
    }

    /**
     * Susun tab lampiran tambahan sesuai syarat dokumen pada jenis belanja SPJ.
     *
     * @return array<int, array{key: string, label: string, url: ?string, mode: string, uploaded: bool}>
     */
    public static function lampiranTabsForSpj(PengajuanSpj $record): array
    {
        $uploaded = (array) ($record->dokumen_syarat_files ?? []);
        $tabs = [];
        $handledKeys = [];

        foreach (static::forSpj($record) as $syarat) {
            $lower = strtolower($syarat->nama_syarat);
            // Hindari duplikasi dengan tab bawaan (Faktur Toko, Foto Barang, E-Katalog, Kwitansi Unggahan)
            if (
                str_contains($lower, 'nota')
                || str_contains($lower, 'faktur')
                || str_contains($lower, 'foto')
                || str_contains($lower, 'dokumentasi')
                || str_contains($lower, 'e-purchasing')
                || str_contains($lower, 'katalog')
                || str_contains($lower, 'kwitansi')
            ) {
                $handledKeys[] = "syarat_{$syarat->id}";
                continue;
            }

            $fieldKey = "syarat_{$syarat->id}";
            $handledKeys[] = $fieldKey;
            $path = $uploaded[$fieldKey] ?? null;

            $tabs[] = [
                'key' => $fieldKey,
                'label' => $syarat->nama_syarat,
                'url' => $path ? route('admin.pengajuan-spj.lampiran', ['record' => $record, 'field' => $fieldKey]) : null,
                'mode' => self::detectPreviewMode($path),
                'uploaded' => ! empty($path),
            ];
        }

        // Sertakan berkas syarat legacy (daftar_hadir, notulen_rapat, surat_tugas, sppd, struk_bbm, dll.) jika sudah diunggah
        foreach ($uploaded as $key => $path) {
            if (empty($path) || in_array($key, $handledKeys, true)) {
                continue;
            }

            $tabs[] = [
                'key' => $key,
                'label' => ucwords(str_replace('_', ' ', (string) $key)),
                'url' => route('admin.pengajuan-spj.lampiran', ['record' => $record, 'field' => $key]),
                'mode' => self::detectPreviewMode($path),
                'uploaded' => true,
            ];
        }

        return $tabs;
    }

    protected static function detectPreviewMode(?string $path): string
    {
        if (empty($path)) {
            return 'empty';
        }
        if (preg_match('/\.pdf$/i', $path)) {
            return 'pdf';
        }
        if (preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $path)) {
            return 'image';
        }

        return 'iframe';
    }
}
