<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\TrackerSupplier;
use Illuminate\Auth\Access\HandlesAuthorization;

class TrackerSupplierPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TrackerSupplier');
    }

    public function view(AuthUser $authUser, TrackerSupplier $trackerSupplier): bool
    {
        return $authUser->can('View:TrackerSupplier');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TrackerSupplier');
    }

    public function update(AuthUser $authUser, TrackerSupplier $trackerSupplier): bool
    {
        return $authUser->can('Update:TrackerSupplier');
    }

    public function delete(AuthUser $authUser, TrackerSupplier $trackerSupplier): bool
    {
        return $authUser->can('Delete:TrackerSupplier');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:TrackerSupplier');
    }

    public function restore(AuthUser $authUser, TrackerSupplier $trackerSupplier): bool
    {
        return $authUser->can('Restore:TrackerSupplier');
    }

    public function forceDelete(AuthUser $authUser, TrackerSupplier $trackerSupplier): bool
    {
        return $authUser->can('ForceDelete:TrackerSupplier');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TrackerSupplier');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TrackerSupplier');
    }

    public function replicate(AuthUser $authUser, TrackerSupplier $trackerSupplier): bool
    {
        return $authUser->can('Replicate:TrackerSupplier');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TrackerSupplier');
    }

}