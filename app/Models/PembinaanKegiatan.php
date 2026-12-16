<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PembinaanKegiatan extends Model
{
    protected $table = 'pembinaan_kegiatans';

    public const BUKTI_WAJIB = ['daftar_hadir', 'materi', 'dokumen_hasil_pdf'];

    protected $fillable = [
        'judul',
        'jenis',
        'tanggal',
        'waktu_mulai',
        'waktu_selesai',
        'tempat_media',
        'is_virtual',
        'bidang_id',
        'pembina_id',
        'pembinaan_materi_id',
        'kasus_disiplin_id',
        'catatan_hasil',
        'komitmen_perbaikan',
        'tenggat_pemantauan',
        'status',
        'ditutup_oleh',
        'ditutup_at',
        'created_by',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'tenggat_pemantauan' => 'date',
        'is_virtual' => 'boolean',
        'ditutup_at' => 'datetime',
    ];

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class, 'bidang_id');
    }

    public function pembina(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembina_id');
    }

    public function materi(): BelongsTo
    {
        return $this->belongsTo(PembinaanMateri::class, 'pembinaan_materi_id');
    }

    public function kasusDisiplin(): BelongsTo
    {
        return $this->belongsTo(KasusDisiplin::class, 'kasus_disiplin_id');
    }

    public function pesertas(): HasMany
    {
        return $this->hasMany(PembinaanKegiatanPeserta::class, 'pembinaan_kegiatan_id');
    }

    public function buktis(): HasMany
    {
        return $this->hasMany(PembinaanKegiatanBukti::class, 'pembinaan_kegiatan_id');
    }

    /**
     * Daftar jenis bukti wajib yang belum terpenuhi sebelum kegiatan dapat ditutup.
     *
     * @return array<int, string>
     */
    public function getBuktiKurang(): array
    {
        $ada = $this->buktis()->pluck('jenis_bukti')->unique()->all();
        $kurang = [];

        if (! in_array('daftar_hadir', $ada, true) && ! $this->pesertas()->whereNotNull('waktu_absen')->exists()) {
            $kurang[] = 'Daftar Hadir Digital / Unggahan Daftar Hadir';
        }
        if (! in_array('materi', $ada, true) && ! $this->pembinaan_materi_id) {
            $kurang[] = 'Materi Pembinaan (File / Tautan Bank Materi)';
        }
        if (! in_array('dokumen_hasil_pdf', $ada, true)) {
            $kurang[] = 'Dokumen Hasil Kegiatan (PDF Berita Acara / Notulen)';
        }

        return $kurang;
    }
}
