<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Operation;
use Illuminate\Auth\Access\HandlesAuthorization;

class OperationPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Operation');
    }

    public function view(AuthUser $authUser, Operation $operation): bool
    {
        return $authUser->can('View:Operation');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Operation');
    }

    public function update(AuthUser $authUser, Operation $operation): bool
    {
        return $authUser->can('Update:Operation');
    }

    public function delete(AuthUser $authUser, Operation $operation): bool
    {
        return $authUser->can('Delete:Operation');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Operation');
    }

    public function restore(AuthUser $authUser, Operation $operation): bool
    {
        return $authUser->can('Restore:Operation');
    }

    public function forceDelete(AuthUser $authUser, Operation $operation): bool
    {
        return $authUser->can('ForceDelete:Operation');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Operation');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Operation');
    }

    public function replicate(AuthUser $authUser, Operation $operation): bool
    {
        return $authUser->can('Replicate:Operation');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Operation');
    }

}