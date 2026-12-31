<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PembinaanKegiatan;
use Illuminate\Auth\Access\HandlesAuthorization;

class PembinaanKegiatanPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PembinaanKegiatan');
    }

    public function view(AuthUser $authUser, PembinaanKegiatan $pembinaanKegiatan): bool
    {
        return $authUser->can('View:PembinaanKegiatan');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PembinaanKegiatan');
    }

    public function update(AuthUser $authUser, PembinaanKegiatan $pembinaanKegiatan): bool
    {
        return $authUser->can('Update:PembinaanKegiatan');
    }

    public function delete(AuthUser $authUser, PembinaanKegiatan $pembinaanKegiatan): bool
    {
        return $authUser->can('Delete:PembinaanKegiatan');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PembinaanKegiatan');
    }

}