<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PembinaanMateri;
use Illuminate\Auth\Access\HandlesAuthorization;

class PembinaanMateriPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PembinaanMateri');
    }

    public function view(AuthUser $authUser, PembinaanMateri $pembinaanMateri): bool
    {
        return $authUser->can('View:PembinaanMateri');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PembinaanMateri');
    }

    public function update(AuthUser $authUser, PembinaanMateri $pembinaanMateri): bool
    {
        return $authUser->can('Update:PembinaanMateri');
    }

    public function delete(AuthUser $authUser, PembinaanMateri $pembinaanMateri): bool
    {
        return $authUser->can('Delete:PembinaanMateri');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PembinaanMateri');
    }

}