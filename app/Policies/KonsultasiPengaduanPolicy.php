<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\KonsultasiPengaduan;
use Illuminate\Auth\Access\HandlesAuthorization;

class KonsultasiPengaduanPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:KonsultasiPengaduan');
    }

    public function view(AuthUser $authUser, KonsultasiPengaduan $konsultasiPengaduan): bool
    {
        return $authUser->can('View:KonsultasiPengaduan');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:KonsultasiPengaduan');
    }

    public function update(AuthUser $authUser, KonsultasiPengaduan $konsultasiPengaduan): bool
    {
        return $authUser->can('Update:KonsultasiPengaduan');
    }

    public function delete(AuthUser $authUser, KonsultasiPengaduan $konsultasiPengaduan): bool
    {
        return $authUser->can('Delete:KonsultasiPengaduan');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:KonsultasiPengaduan');
    }

}