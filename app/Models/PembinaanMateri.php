<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PembinaanMateri extends Model
{
    protected $table = 'pembinaan_materis';

    public const KATEGORI_LABELS = [
        'berakhlak' => '7 Nilai Dasar BerAKHLAK',
        'kewajiban_larangan_pns' => 'Kewajiban & Larangan ASN',
        'disiplin_jam_kerja' => 'Disiplin Jam Kerja & Ambang Hukuman',
        'penegakan_disiplin' => 'Proses Penegakan & Hak Pegawai',
        'zero_tolerance' => 'Zero Tolerance & Laporan Triwulan',
        'lainnya' => 'Materi Pembinaan Lainnya',
    ];

    protected $fillable = [
        'kode_modul',
        'judul',
        'kategori',
        'ringkasan',
        'teks_ringkas_wa',
        'file_pdf',
        'file_gambar',
        'urutan',
        'is_aktif',
        'created_by',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'is_aktif' => 'boolean',
    ];

    public function bacaans(): HasMany
    {
        return $this->hasMany(PembinaanMateriBacaan::class, 'pembinaan_materi_id');
    }

    public function pertanyaans(): HasMany
    {
        return $this->hasMany(PembinaanKuisPertanyaan::class, 'pembinaan_materi_id')->orderBy('urutan');
    }

    public function kuisHasils(): HasMany
    {
        return $this->hasMany(PembinaanKuisHasil::class, 'pembinaan_materi_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
