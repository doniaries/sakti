<?php

namespace App\Policies;

use App\Models\KonsultasiPengaduan;
use App\Models\User;

class KonsultasiPengaduanPolicy
{
    public function view(User $user, KonsultasiPengaduan $tiket): bool
    {
        if ((int) $user->id === (int) $tiket->pelapor_id) {
            return true;
        }

        // Terlapor tidak boleh mengakses tiket rahasia yang melaporkannya
        if ((int) $user->id === (int) $tiket->terlapor_id) {
            return false;
        }

        if ($user->hasAnyRole(['super_admin', 'admin_kepegawaian', 'pa'])) {
            return true;
        }

        return $user->isKepalaBidang() && (int) $user->bidang_id === (int) $tiket->bidang_id;
    }

    public function respond(User $user, KonsultasiPengaduan $tiket): bool
    {
        if ((int) $user->id === (int) $tiket->terlapor_id) {
            return false;
        }

        if ($user->hasAnyRole(['super_admin', 'admin_kepegawaian', 'pa'])) {
            return true;
        }

        return $user->isKepalaBidang() && (int) $user->bidang_id === (int) $tiket->bidang_id;
    }
}
