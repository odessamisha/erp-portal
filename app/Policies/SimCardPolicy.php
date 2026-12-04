<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\SimCard;
use Illuminate\Auth\Access\HandlesAuthorization;

class SimCardPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SimCard');
    }

    public function view(AuthUser $authUser, SimCard $simCard): bool
    {
        return $authUser->can('View:SimCard');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SimCard');
    }

    public function update(AuthUser $authUser, SimCard $simCard): bool
    {
        return $authUser->can('Update:SimCard');
    }

    public function delete(AuthUser $authUser, SimCard $simCard): bool
    {
        return $authUser->can('Delete:SimCard');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:SimCard');
    }

    public function restore(AuthUser $authUser, SimCard $simCard): bool
    {
        return $authUser->can('Restore:SimCard');
    }

    public function forceDelete(AuthUser $authUser, SimCard $simCard): bool
    {
        return $authUser->can('ForceDelete:SimCard');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SimCard');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SimCard');
    }

    public function replicate(AuthUser $authUser, SimCard $simCard): bool
    {
        return $authUser->can('Replicate:SimCard');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SimCard');
    }

}