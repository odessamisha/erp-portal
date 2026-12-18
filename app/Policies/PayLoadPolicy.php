<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PayLoad;
use Illuminate\Auth\Access\HandlesAuthorization;

class PayLoadPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PayLoad');
    }

    public function view(AuthUser $authUser, PayLoad $payLoad): bool
    {
        return $authUser->can('View:PayLoad');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PayLoad');
    }

    public function update(AuthUser $authUser, PayLoad $payLoad): bool
    {
        return $authUser->can('Update:PayLoad');
    }

    public function delete(AuthUser $authUser, PayLoad $payLoad): bool
    {
        return $authUser->can('Delete:PayLoad');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PayLoad');
    }

    public function restore(AuthUser $authUser, PayLoad $payLoad): bool
    {
        return $authUser->can('Restore:PayLoad');
    }

    public function forceDelete(AuthUser $authUser, PayLoad $payLoad): bool
    {
        return $authUser->can('ForceDelete:PayLoad');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PayLoad');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PayLoad');
    }

    public function replicate(AuthUser $authUser, PayLoad $payLoad): bool
    {
        return $authUser->can('Replicate:PayLoad');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PayLoad');
    }

}