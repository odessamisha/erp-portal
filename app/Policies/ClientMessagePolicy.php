<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ClientMessage;
use Illuminate\Auth\Access\HandlesAuthorization;

class ClientMessagePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ClientMessage');
    }

    public function view(AuthUser $authUser, ClientMessage $clientMessage): bool
    {
        return $authUser->can('View:ClientMessage');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ClientMessage');
    }

    public function update(AuthUser $authUser, ClientMessage $clientMessage): bool
    {
        return $authUser->can('Update:ClientMessage');
    }

    public function delete(AuthUser $authUser, ClientMessage $clientMessage): bool
    {
        return $authUser->can('Delete:ClientMessage');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ClientMessage');
    }

    public function restore(AuthUser $authUser, ClientMessage $clientMessage): bool
    {
        return $authUser->can('Restore:ClientMessage');
    }

    public function forceDelete(AuthUser $authUser, ClientMessage $clientMessage): bool
    {
        return $authUser->can('ForceDelete:ClientMessage');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ClientMessage');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ClientMessage');
    }

    public function replicate(AuthUser $authUser, ClientMessage $clientMessage): bool
    {
        return $authUser->can('Replicate:ClientMessage');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ClientMessage');
    }

}