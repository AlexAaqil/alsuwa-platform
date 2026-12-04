<?php

namespace Modules\User\Policies;

use Modules\User\Models\Role;
use Modules\User\Models\User;
use Modules\User\Support\Permissions;

class RolePolicy
{
    public function before(User $actor, string $ability): ?bool
    {
        if ($actor->hasRole('super_admin')) {
            return true;
        }

        return null;
    }

    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::ROLES_VIEW);
    }

    public function view(User $actor, Role $role): bool
    {
        return $actor->can(Permissions::ROLES_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::ROLES_CREATE);
    }

    public function update(User $actor, Role $role): bool
    {
        if (! $actor->can(Permissions::ROLES_UPDATE)) {
            return false;
        }

        // Only super_admins can edit protected roles.
        if (in_array($role->name, ['super_admin', 'admin'])) {
            return false;
        }

        return true;
    }

    public function delete(User $actor, Role $role): bool
    {
        if (! $actor->can(Permissions::ROLES_DELETE)) {
            return false;
        }

        // Protected roles can never be deleted.
        if (in_array($role->name, ['super_admin', 'admin'])) {
            return false;
        }

        return true;
    }
}