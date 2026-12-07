<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Hibah extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'penerima_hibah_id',
        'bidang_id',
        'tahun_anggaran',
        'nomor_dpa_organisasi',
        'judul_usulan',
        'latar_belakang',
        'total_usulan',
        'total_disetujui',
        'status',
        'nomor_sk_penetapan',
        'tanggal_sk_penetapan',
        'nomor_nphd',
        'tanggal_nphd',
        'file_nphd',
        'total_dicairkan',
        'total_lpj_diterima',
        'sisa_dana',
        'tanggal_setor_sisa',
        'file_bukti_setor_sisa',
        'catatan_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'total_usulan' => 'decimal:2',
            'total_disetujui' => 'decimal:2',
            'total_dicairkan' => 'decimal:2',
            'total_lpj_diterima' => 'decimal:2',
            'sisa_dana' => 'decimal:2',
            'tanggal_sk_penetapan' => 'date',
            'tanggal_nphd' => 'date',
            'tanggal_setor_sisa' => 'date',
        ];
    }

    public function penerimaHibah(): BelongsTo
    {
        return $this->belongsTo(PenerimaHibah::class);
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function kegiatans(): HasMany
    {
        return $this->hasMany(HibahKegiatan::class)->orderBy('urutan');
    }

    public function rincians(): HasManyThrough
    {
        return $this->hasManyThrough(HibahRincian::class, HibahKegiatan::class);
    }

    public function pencairans(): HasMany
    {
        return $this->hasMany(HibahPencairan::class)->orderBy('termin_ke');
    }

    public function lpjs(): HasMany
    {
        return $this->hasMany(HibahLpj::class)->latest();
    }

    public function monitorings(): HasMany
    {
        return $this->hasMany(HibahMonitoring::class)->latest('tanggal');
    }

    public function dokumens(): HasMany
    {
        return $this->hasMany(HibahDokumen::class)->latest();
    }

    public function recalculateTotals(): void
    {
        $totalUsulan = (float) $this->kegiatans()->sum('total_rincian');
        $totalDicairkan = (float) $this->pencairans()->sum('jumlah');
        $totalLpjDiterima = (float) $this->lpjs()->whereIn('status', ['diterima', 'selesai'])->sum('total_nilai_realisasi');

        $this->updateQuietly([
            'total_usulan' => $totalUsulan,
            'total_dicairkan' => $totalDicairkan,
            'total_lpj_diterima' => $totalLpjDiterima,
            'sisa_dana' => max(0, $totalDicairkan - $totalLpjDiterima),
        ]);
    }
}
