<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\AgendaKegiatan;
use Illuminate\Auth\Access\HandlesAuthorization;

class AgendaKegiatanPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AgendaKegiatan');
    }

    public function view(AuthUser $authUser, AgendaKegiatan $agendaKegiatan): bool
    {
        return $authUser->can('View:AgendaKegiatan');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AgendaKegiatan');
    }

    public function update(AuthUser $authUser, AgendaKegiatan $agendaKegiatan): bool
    {
        return $authUser->can('Update:AgendaKegiatan');
    }

    public function delete(AuthUser $authUser, AgendaKegiatan $agendaKegiatan): bool
    {
        return $authUser->can('Delete:AgendaKegiatan');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AgendaKegiatan');
    }

}