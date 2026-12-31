<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Hibah;
use Illuminate\Auth\Access\HandlesAuthorization;

class HibahPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Hibah');
    }

    public function view(AuthUser $authUser, Hibah $hibah): bool
    {
        return $authUser->can('View:Hibah');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Hibah');
    }

    public function update(AuthUser $authUser, Hibah $hibah): bool
    {
        return $authUser->can('Update:Hibah');
    }

    public function delete(AuthUser $authUser, Hibah $hibah): bool
    {
        return $authUser->can('Delete:Hibah');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Hibah');
    }

}