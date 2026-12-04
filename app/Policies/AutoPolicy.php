<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Auto;
use Illuminate\Auth\Access\HandlesAuthorization;

class AutoPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Auto');
    }

    public function view(AuthUser $authUser, Auto $auto): bool
    {
        return $authUser->can('View:Auto');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Auto');
    }

    public function update(AuthUser $authUser, Auto $auto): bool
    {
        return $authUser->can('Update:Auto');
    }

    public function delete(AuthUser $authUser, Auto $auto): bool
    {
        return $authUser->can('Delete:Auto');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Auto');
    }

    public function restore(AuthUser $authUser, Auto $auto): bool
    {
        return $authUser->can('Restore:Auto');
    }

    public function forceDelete(AuthUser $authUser, Auto $auto): bool
    {
        return $authUser->can('ForceDelete:Auto');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Auto');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Auto');
    }

    public function replicate(AuthUser $authUser, Auto $auto): bool
    {
        return $authUser->can('Replicate:Auto');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Auto');
    }

}