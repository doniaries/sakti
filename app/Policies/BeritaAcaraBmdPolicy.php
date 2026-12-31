<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\BeritaAcaraBmd;
use Illuminate\Auth\Access\HandlesAuthorization;

class BeritaAcaraBmdPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:BeritaAcaraBmd');
    }

    public function view(AuthUser $authUser, BeritaAcaraBmd $beritaAcaraBmd): bool
    {
        return $authUser->can('View:BeritaAcaraBmd');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:BeritaAcaraBmd');
    }

    public function update(AuthUser $authUser, BeritaAcaraBmd $beritaAcaraBmd): bool
    {
        return $authUser->can('Update:BeritaAcaraBmd');
    }

    public function delete(AuthUser $authUser, BeritaAcaraBmd $beritaAcaraBmd): bool
    {
        return $authUser->can('Delete:BeritaAcaraBmd');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:BeritaAcaraBmd');
    }

}