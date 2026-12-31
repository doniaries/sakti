<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\DisiplinKonfigurasiAturan;
use Illuminate\Auth\Access\HandlesAuthorization;

class DisiplinKonfigurasiAturanPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DisiplinKonfigurasiAturan');
    }

    public function view(AuthUser $authUser, DisiplinKonfigurasiAturan $disiplinKonfigurasiAturan): bool
    {
        return $authUser->can('View:DisiplinKonfigurasiAturan');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DisiplinKonfigurasiAturan');
    }

    public function update(AuthUser $authUser, DisiplinKonfigurasiAturan $disiplinKonfigurasiAturan): bool
    {
        return $authUser->can('Update:DisiplinKonfigurasiAturan');
    }

    public function delete(AuthUser $authUser, DisiplinKonfigurasiAturan $disiplinKonfigurasiAturan): bool
    {
        return $authUser->can('Delete:DisiplinKonfigurasiAturan');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:DisiplinKonfigurasiAturan');
    }

}