<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\AnggaranRole;
use App\Enums\JabatanTimKreatif;
use App\Models\Bidang;

/**
 * @mixin \App\Models\User
 * @property int $id
 * @property AnggaranRole|string|null $anggaran_role
 * @property JabatanTimKreatif|string|null $jabatan_tim_kreatif
 * @property bool|null $is_pengelola_aset
 * @property-read \App\Models\Jabatan|null $jabatan
 */
trait HasRoleCapabilities
{
    /**
     * Apakah user berhak melihat seluruh data lintas bidang untuk urusan keuangan / anggaran (Pemeriksa).
     */
    public function canViewAllBidangKeuangan(): bool
    {
        $roleValue = $this->anggaran_role instanceof AnggaranRole
            ? $this->anggaran_role->value
            : $this->anggaran_role;

        return $this->hasAnyRole(['super_admin', 'admin', 'admin_keuangan', 'pa', 'ppk', 'bendahara', 'pembantu_bendahara'])
            || in_array(strtoupper((string) $roleValue), ['PA', 'PPK', 'BENDAHARA'], true);
    }

    /**
     * Cek apakah user bertindak sebagai Pejabat Pelaksana Teknis Kegiatan (PPTK).
     */
    public function isPptk(): bool
    {
        $roleValue = $this->anggaran_role instanceof AnggaranRole
            ? $this->anggaran_role->value
            : $this->anggaran_role;

        return $this->hasRole('pptk')
            || strtoupper((string) $roleValue) === 'PPTK'
            || Bidang::where('kepala_id', $this->id)->exists();
    }

    /**
     * Apakah user berhak melihat seluruh data lintas bidang untuk urusan kepegawaian.
     */
    public function canViewAllBidangKepegawaian(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin', 'admin_kepegawaian', 'pengelola_absensi', 'pa']);
    }

    /**
     * Apakah user bertugas sebagai Administrasi pada Tim Kreatif Dinas.
     */
    public function isAdminTimKreatif(): bool
    {
        $jabatan = $this->jabatan_tim_kreatif instanceof JabatanTimKreatif
            ? $this->jabatan_tim_kreatif
            : JabatanTimKreatif::tryFrom((string) $this->jabatan_tim_kreatif);

        return $jabatan === JabatanTimKreatif::ADMINISTRASI;
    }

    /**
     * Apakah user bertugas sebagai Kepala Bidang (via role, kepala bidang definitif, atau nama jabatan).
     */
    public function isKepalaBidang(): bool
    {
        if ($this->hasAnyRole(['kabid', 'kepala_bidang'])) {
            return true;
        }

        static $cache = [];
        $uid = (int) $this->id;
        if (! array_key_exists($uid, $cache)) {
            $cache[$uid] = Bidang::where('kepala_id', $uid)->exists()
                || str_contains(strtolower((string) ($this->jabatan?->nama ?? '')), 'kepala bidang');
        }

        return $cache[$uid];
    }

    /**
     * Apakah user adalah Sekretaris Dinas (role atau jabatan Sekretaris).
     */
    public function isSekretaris(): bool
    {
        if ($this->hasRole('sekretaris')) {
            return true;
        }

        return str_contains(strtolower((string) ($this->jabatan?->nama ?? '')), 'sekretaris');
    }

    /**
     * Apakah user termasuk pejabat eselon (Kadis, Sekretaris, Kabid) yang wajib hadir (tidak ikut WFH Jumat).
     */
    public function isPejabatEselon(): bool
    {
        if ($this->hasAnyRole(['pa', 'kadis', 'sekretaris', 'kabid', 'kepala_bidang']) || $this->isKepalaBidang()) {
            return true;
        }

        $jabatanNama = strtolower((string) ($this->jabatan?->nama ?? ''));

        return str_contains($jabatanNama, 'kepala dinas')
            || str_contains($jabatanNama, 'sekretaris')
            || str_contains($jabatanNama, 'kepala bidang');
    }

    /**
     * Apakah user berhak mengelola Surat Tugas.
     */
    public function canManageSuratTugas(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin'])
            || $this->isAdminTimKreatif()
            || $this->isKepalaBidang();
    }

    public function isAjudan(): bool
    {
        $tim = $this->jabatan_tim_kreatif instanceof \BackedEnum
            ? $this->jabatan_tim_kreatif->value
            : (string) ($this->jabatan_tim_kreatif ?? '');

        return $this->hasRole('ajudan')
            || str_contains(strtolower((string) ($this->jabatan?->nama ?? '')), 'ajudan')
            || str_contains(strtolower($tim), 'ajudan');
    }

    /**
     * Apakah user berhak membuat, mengubah, dan menghapus data Aset & Berita Acara BMD.
     */
    public function canManageAset(): bool
    {
        return $this->hasAnyRole(['super_admin', 'pengelola_aset']) || (bool) $this->is_pengelola_aset;
    }

    /**
     * Apakah user berhak melihat data Aset & Berita Acara BMD (rahasia dinas).
     */
    public function canViewAset(): bool
    {
        if ($this->canManageAset()) {
            return true;
        }

        if ($this->hasAnyRole(['pa', 'kadis']) || $this->isKepalaBidang() || $this->isJf()) {
            return true;
        }

        $jabatan = strtolower((string) ($this->jabatan?->nama ?? ''));

        return str_contains($jabatan, 'kepala dinas')
            || str_contains($jabatan, 'fungsional')
            || str_contains($jabatan, 'ahli ');
    }

    /**
     * Apakah user berhak mengesahkan Surat Tugas dengan TTE internal SAKTI.
     */
    public function canSignSuratTugas(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin', 'pa', 'sekretaris', 'kabid']);
    }
}
