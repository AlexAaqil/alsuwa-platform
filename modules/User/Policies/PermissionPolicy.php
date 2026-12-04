<?php

namespace Modules\User\Policies;

use Modules\User\Models\Permission;
use Modules\User\Models\User;

class PermissionPolicy
{
    /**
     * Permissions are code-level contracts. Only super_admin touches them.
     * The bypass in before() means super_admins get through; everyone
     * else is denied — even if they somehow have a permissions.* permission.
     */
    public function before(User $actor, string $ability): ?bool
    {
        if ($actor->hasRole('super_admin')) {
            return true;
        }

        return null;
    }

    public function viewAny(User $actor): bool
    {
        return false;
    }

    public function view(User $actor, Permission $permission): bool
    {
        return false;
    }

    public function create(User $actor): bool
    {
        return false;
    }

    public function update(User $actor, Permission $permission): bool
    {
        return false;
    }

    public function delete(User $actor, Permission $permission): bool
    {
        return false;
    }
}