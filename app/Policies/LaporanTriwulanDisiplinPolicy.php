<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\LaporanTriwulanDisiplin;
use Illuminate\Auth\Access\HandlesAuthorization;

class LaporanTriwulanDisiplinPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:LaporanTriwulanDisiplin');
    }

    public function view(AuthUser $authUser, LaporanTriwulanDisiplin $laporanTriwulanDisiplin): bool
    {
        return $authUser->can('View:LaporanTriwulanDisiplin');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:LaporanTriwulanDisiplin');
    }

    public function update(AuthUser $authUser, LaporanTriwulanDisiplin $laporanTriwulanDisiplin): bool
    {
        return $authUser->can('Update:LaporanTriwulanDisiplin');
    }

    public function delete(AuthUser $authUser, LaporanTriwulanDisiplin $laporanTriwulanDisiplin): bool
    {
        return $authUser->can('Delete:LaporanTriwulanDisiplin');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:LaporanTriwulanDisiplin');
    }

}