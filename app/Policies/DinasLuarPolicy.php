<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\DinasLuar;
use Illuminate\Auth\Access\HandlesAuthorization;

class DinasLuarPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DinasLuar');
    }

    public function view(AuthUser $authUser, DinasLuar $dinasLuar): bool
    {
        return $authUser->can('View:DinasLuar');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DinasLuar');
    }

    public function update(AuthUser $authUser, DinasLuar $dinasLuar): bool
    {
        return $authUser->can('Update:DinasLuar');
    }

    public function delete(AuthUser $authUser, DinasLuar $dinasLuar): bool
    {
        return $authUser->can('Delete:DinasLuar');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:DinasLuar');
    }

}