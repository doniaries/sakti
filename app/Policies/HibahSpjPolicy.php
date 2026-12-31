<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\HibahSpj;
use Illuminate\Auth\Access\HandlesAuthorization;

class HibahSpjPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:HibahSpj');
    }

    public function view(AuthUser $authUser, HibahSpj $hibahSpj): bool
    {
        return $authUser->can('View:HibahSpj');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:HibahSpj');
    }

    public function update(AuthUser $authUser, HibahSpj $hibahSpj): bool
    {
        return $authUser->can('Update:HibahSpj');
    }

    public function delete(AuthUser $authUser, HibahSpj $hibahSpj): bool
    {
        return $authUser->can('Delete:HibahSpj');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:HibahSpj');
    }

}