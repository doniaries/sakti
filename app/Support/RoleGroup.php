<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\AnggaranRole;
use App\Models\User;

final class RoleGroup
{
    public const KEUANGAN_ROLES = [
        'super_admin',
        'superadmin',
        'admin',
        'admin_keuangan',
        'pa',
        'kadis',
        'ppk',
        'pptk',
        'bendahara',
        'jf',
    ];

    public const ADMINISTRASI_ROLES = [
        'super_admin',
        'superadmin',
        'admin',
        'admin_kepegawaian',
        'pengelola_absensi',
        'pa',
        'kadis',
        'sekretaris',
    ];

    public const ASET_VIEWER_ROLES = [
        'super_admin',
        'superadmin',
        'pengelola_aset',
        'kadis',
        'pa',
        'pptk',
        'kabid',
        'sekretaris',
    ];

    public const ASET_EDITOR_ROLES = [
        'super_admin',
        'superadmin',
        'pengelola_aset',
    ];

    public const ACTIVITY_LOG_ROLES = [
        'super_admin',
        'superadmin',
        'admin',
        'pptk',
        'sekretaris',
    ];

    public static function isKeuangan(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $anggaranRole = $user->anggaran_role instanceof AnggaranRole
            ? $user->anggaran_role->value
            : $user->anggaran_role;

        return $user->hasAnyRole(self::KEUANGAN_ROLES)
            || in_array($anggaranRole, ['PA', 'PPK', 'PPTK', 'BENDAHARA'], true);
    }

    public static function isAdministrasi(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole(self::ADMINISTRASI_ROLES);
    }

    public static function isAsetViewer(?User $user): bool
    {
        return $user !== null && ($user->is_pengelola_aset || $user->hasAnyRole(self::ASET_VIEWER_ROLES));
    }

    public static function isAsetEditor(?User $user): bool
    {
        return $user !== null && ($user->is_pengelola_aset || $user->hasAnyRole(self::ASET_EDITOR_ROLES));
    }

    public static function canViewActivityLog(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $anggaranRole = $user->anggaran_role instanceof AnggaranRole
            ? $user->anggaran_role->value
            : $user->anggaran_role;

        return $user->hasAnyRole(self::ACTIVITY_LOG_ROLES) || $anggaranRole === 'PPTK';
    }
}
