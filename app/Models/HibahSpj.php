<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class HibahSpj extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nomor_spj',
        'hibah_id',
        'hibah_pencairan_id',
        'hibah_rincian_id',
        'bendahara_user_id',
        'ketua_user_id',
        'tahun_anggaran',
        'tanggal_pengajuan',
        'tanggal_batas_pengiriman',
        'master_toko_id',
        'nama_toko',
        'alamat_toko',
        'telepon_toko',
        'nama_bank',
        'metode_pembayaran',
        'penerima_nama',
        'penerima_identitas',
        'total_nilai_rencana',
        'total_nilai_realisasi',
        'status',
        'file_nota_penjual',
        'file_kwitansi',
        'file_dokumentasi_barang',
        'dokumen_syarat_files',
        'catatan_ketua',
        'tanggal_persetujuan_ketua',
        'tanggal_dicairkan',
        'nomor_bukti_kas',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'date',
            'tanggal_batas_pengiriman' => 'date',
            'tanggal_persetujuan_ketua' => 'datetime',
            'tanggal_dicairkan' => 'date',
            'total_nilai_rencana' => 'decimal:2',
            'total_nilai_realisasi' => 'decimal:2',
            'dokumen_syarat_files' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (HibahSpj $spj): void {
            if (empty($spj->nomor_spj)) {
                $tahun = $spj->tahun_anggaran ?: now('Asia/Jakarta')->year;
                $urut = static::withTrashed()->where('tahun_anggaran', $tahun)->count() + 1;
                $spj->nomor_spj = sprintf('SPJ-HIBAH/%d/%04d', $tahun, $urut);
            }
        });
    }

    public function hibah(): BelongsTo
    {
        return $this->belongsTo(Hibah::class);
    }

    public function pencairan(): BelongsTo
    {
        return $this->belongsTo(HibahPencairan::class, 'hibah_pencairan_id');
    }

    public function rincian(): BelongsTo
    {
        return $this->belongsTo(HibahRincian::class, 'hibah_rincian_id');
    }

    public function bendaharaUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'bendahara_user_id');
    }

    public function ketuaUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ketua_user_id');
    }

    public function masterToko(): BelongsTo
    {
        return $this->belongsTo(MasterToko::class, 'master_toko_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(HibahSpjDetail::class);
    }

    public function recalculateTotals(): void
    {
        $total = (float) $this->details()->sum('subtotal');
        $this->updateQuietly([
            'total_nilai_rencana' => $total,
            'total_nilai_realisasi' => $total,
        ]);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft Nota Pesanan',
            'menunggu_persetujuan_ketua' => 'Menunggu Persetujuan Ketua',
            'revisi_ketua' => 'Perlu Revisi (Ketua)',
            'disetujui_ketua' => 'Disetujui Ketua (Upload Syarat)',
            'dicairkan' => 'Lunas / Dicairkan Bendahara',
            'ditolak' => 'Ditolak Ketua',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'gray',
            'menunggu_persetujuan_ketua' => 'warning',
            'revisi_ketua', 'ditolak' => 'danger',
            'disetujui_ketua' => 'info',
            'dicairkan' => 'success',
            default => 'gray',
        };
    }
}
