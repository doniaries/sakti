<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\LokasiAbsen;
use Illuminate\Auth\Access\HandlesAuthorization;

class LokasiAbsenPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:LokasiAbsen');
    }

    public function view(AuthUser $authUser, LokasiAbsen $lokasiAbsen): bool
    {
        return $authUser->can('View:LokasiAbsen');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:LokasiAbsen');
    }

    public function update(AuthUser $authUser, LokasiAbsen $lokasiAbsen): bool
    {
        return $authUser->can('Update:LokasiAbsen');
    }

    public function delete(AuthUser $authUser, LokasiAbsen $lokasiAbsen): bool
    {
        return $authUser->can('Delete:LokasiAbsen');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:LokasiAbsen');
    }

}