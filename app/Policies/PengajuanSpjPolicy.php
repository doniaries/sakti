<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PengajuanSpj;
use Illuminate\Auth\Access\HandlesAuthorization;

class PengajuanSpjPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PengajuanSpj');
    }

    public function view(AuthUser $authUser, PengajuanSpj $pengajuanSpj): bool
    {
        return $authUser->can('View:PengajuanSpj') && $this->canManageRecord($authUser, $pengajuanSpj);
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PengajuanSpj');
    }

    public function update(AuthUser $authUser, PengajuanSpj $pengajuanSpj): bool
    {
        return $authUser->can('Update:PengajuanSpj') && $this->canManageRecord($authUser, $pengajuanSpj);
    }

    public function delete(AuthUser $authUser, PengajuanSpj $pengajuanSpj): bool
    {
        return $authUser->can('Delete:PengajuanSpj') && $this->canManageRecord($authUser, $pengajuanSpj);
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PengajuanSpj');
    }

    private function canManageRecord(AuthUser $authUser, PengajuanSpj $pengajuanSpj): bool
    {
        if (! $authUser instanceof \App\Models\User) {
            return true;
        }

        if ($authUser->canViewAllBidangKeuangan()) {
            return true;
        }

        if ($authUser->isPptk()) {
            $userBidangId = (int) ($authUser->bidang_id ?: (\App\Models\Bidang::where('kepala_id', $authUser->id)->value('id') ?? 0));

            return ($userBidangId > 0 && (int) $pengajuanSpj->bidang_id === $userBidangId)
                || (int) $pengajuanSpj->user_id === (int) $authUser->id;
        }

        if ($authUser->isOperatorKeuanganBidang()) {
            $allowedUserIds = array_filter([(int) $authUser->id, (int) $authUser->atasan_id]);

            return in_array((int) $pengajuanSpj->user_id, $allowedUserIds, true);
        }

        return (int) $pengajuanSpj->user_id === (int) $authUser->id;
    }

}