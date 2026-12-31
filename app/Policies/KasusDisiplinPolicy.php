<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\KasusDisiplin;
use Illuminate\Auth\Access\HandlesAuthorization;

class KasusDisiplinPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:KasusDisiplin');
    }

    public function view(AuthUser $authUser, KasusDisiplin $kasusDisiplin): bool
    {
        return $authUser->can('View:KasusDisiplin');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:KasusDisiplin');
    }

    public function update(AuthUser $authUser, KasusDisiplin $kasusDisiplin): bool
    {
        return $authUser->can('Update:KasusDisiplin');
    }

    public function delete(AuthUser $authUser, KasusDisiplin $kasusDisiplin): bool
    {
        return $authUser->can('Delete:KasusDisiplin');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:KasusDisiplin');
    }

}