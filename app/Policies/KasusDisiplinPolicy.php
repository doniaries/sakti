<?php

namespace App\Policies;

use App\Models\KasusDisiplin;
use App\Models\User;

class KasusDisiplinPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin', 'admin_kepegawaian', 'pengelola_absensi', 'pa'])
            || $user->isKepalaBidang()
            || $user->isSekretaris()
            || $user->bawahan()->exists();
    }

    public function view(User $user, KasusDisiplin $kasus): bool
    {
        if ($user->hasAnyRole(['super_admin', 'admin_kepegawaian', 'pa'])) {
            return true;
        }

        return in_array((int) $user->id, array_filter([
            (int) $kasus->user_id,
            (int) $kasus->atasan_langsung_id,
            (int) $kasus->pejabat_pemeriksa_id,
            (int) $kasus->pejabat_penghukum_id,
        ]), true) || ($user->isKepalaBidang() && (int) $user->bidang_id === (int) $kasus->bidang_id);
    }

    /**
     * Hak akses dokumen internal (Nota Laporan ke Kadis, Catatan Arahan Lisan, Linimasa Lengkap).
     * Pegawai ybs & peran non-kepegawaian (bendahara, pptk, tim_kreatif) DILARANG melihat.
     */
    public function viewInternalProteksi(User $user, KasusDisiplin $kasus): bool
    {
        if ((int) $user->id === (int) $kasus->user_id) {
            return false;
        }

        if ($user->hasAnyRole(['super_admin', 'admin_kepegawaian', 'pa'])) {
            return true;
        }

        return in_array((int) $user->id, array_filter([
            (int) $kasus->atasan_langsung_id,
            (int) $kasus->pejabat_pemeriksa_id,
            (int) $kasus->pejabat_penghukum_id,
        ]), true);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin', 'admin_kepegawaian', 'pengelola_absensi', 'pa'])
            || $user->isKepalaBidang()
            || $user->isSekretaris()
            || $user->bawahan()->exists();
    }

    public function processStage(User $user, KasusDisiplin $kasus): bool
    {
        if ($user->hasAnyRole(['super_admin', 'admin_kepegawaian', 'pa'])) {
            return true;
        }

        return in_array((int) $user->id, array_filter([
            (int) $kasus->atasan_langsung_id,
            (int) $kasus->pejabat_pemeriksa_id,
            (int) $kasus->pejabat_penghukum_id,
        ]), true);
    }
}
