<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PenerimaHibah;
use Illuminate\Auth\Access\HandlesAuthorization;

class PenerimaHibahPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PenerimaHibah');
    }

    public function view(AuthUser $authUser, PenerimaHibah $penerimaHibah): bool
    {
        return $authUser->can('View:PenerimaHibah');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PenerimaHibah');
    }

    public function update(AuthUser $authUser, PenerimaHibah $penerimaHibah): bool
    {
        return $authUser->can('Update:PenerimaHibah');
    }

    public function delete(AuthUser $authUser, PenerimaHibah $penerimaHibah): bool
    {
        return $authUser->can('Delete:PenerimaHibah');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PenerimaHibah');
    }

}