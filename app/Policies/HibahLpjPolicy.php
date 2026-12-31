<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\HibahLpj;
use Illuminate\Auth\Access\HandlesAuthorization;

class HibahLpjPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:HibahLpj');
    }

    public function view(AuthUser $authUser, HibahLpj $hibahLpj): bool
    {
        return $authUser->can('View:HibahLpj');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:HibahLpj');
    }

    public function update(AuthUser $authUser, HibahLpj $hibahLpj): bool
    {
        return $authUser->can('Update:HibahLpj');
    }

    public function delete(AuthUser $authUser, HibahLpj $hibahLpj): bool
    {
        return $authUser->can('Delete:HibahLpj');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:HibahLpj');
    }

}