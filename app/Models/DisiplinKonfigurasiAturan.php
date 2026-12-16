<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DisiplinKonfigurasiAturan extends Model
{
    protected $table = 'disiplin_konfigurasi_aturans';

    protected $fillable = [
        'status_kepegawaian',
        'tingkat_hukuman',
        'kode_hukuman',
        'nama_hukuman',
        'ambang_alpa_min',
        'ambang_alpa_max',
        'ambang_alpa_beruntun',
        'ambang_telat_bulanan',
        'dasar_hukum_konsideran',
        'status_aturan_lokal',
        'urutan',
        'is_aktif',
    ];

    protected $casts = [
        'ambang_alpa_min' => 'integer',
        'ambang_alpa_max' => 'integer',
        'ambang_alpa_beruntun' => 'integer',
        'ambang_telat_bulanan' => 'integer',
        'urutan' => 'integer',
        'is_aktif' => 'boolean',
    ];

    public const STATUS_KEPEGAWAIAN_ASN = [
        'pns' => 'PNS',
        'pppk' => 'PPPK (Penuh Waktu)',
        'pppk_paruh_waktu' => 'PPPK Paruh Waktu',
    ];

    public function kasusDisiplins(): HasMany
    {
        return $this->hasMany(KasusDisiplin::class, 'konfigurasi_aturan_id');
    }
}
