<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\OperationAuto;
use Illuminate\Auth\Access\HandlesAuthorization;

class OperationAutoPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:OperationAuto');
    }

    public function view(AuthUser $authUser, OperationAuto $operationAuto): bool
    {
        return $authUser->can('View:OperationAuto');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:OperationAuto');
    }

    public function update(AuthUser $authUser, OperationAuto $operationAuto): bool
    {
        return $authUser->can('Update:OperationAuto');
    }

    public function delete(AuthUser $authUser, OperationAuto $operationAuto): bool
    {
        return $authUser->can('Delete:OperationAuto');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:OperationAuto');
    }

    public function restore(AuthUser $authUser, OperationAuto $operationAuto): bool
    {
        return $authUser->can('Restore:OperationAuto');
    }

    public function forceDelete(AuthUser $authUser, OperationAuto $operationAuto): bool
    {
        return $authUser->can('ForceDelete:OperationAuto');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:OperationAuto');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:OperationAuto');
    }

    public function replicate(AuthUser $authUser, OperationAuto $operationAuto): bool
    {
        return $authUser->can('Replicate:OperationAuto');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:OperationAuto');
    }

}