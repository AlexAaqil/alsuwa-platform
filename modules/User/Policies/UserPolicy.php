<?php

namespace Modules\User\Policies;

use Modules\User\Models\User;
use Modules\User\Support\Permissions;

class UserPolicy
{
    /**
     * super_admin bypasses every policy check.
     * Returning true here short-circuits all other methods.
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
        return $actor->can(Permissions::USERS_VIEW);
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->can(Permissions::USERS_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::USERS_CREATE);
    }

    public function update(User $actor, User $target): bool
    {
        if (! $actor->can(Permissions::USERS_UPDATE)) {
            return false;
        }

        // Non-super_admins cannot edit super_admin accounts.
        // (The before() bypass above already returned true for super_admins.)
        if ($target->hasRole('super_admin')) {
            return false;
        }

        // Optional: prevent admins from demoting themselves via role removal.
        // The controller already guards this, but it's safer to also block
        // the update path at the policy level.
        return true;
    }

    public function delete(User $actor, User $target): bool
    {
        if (! $actor->can(Permissions::USERS_DELETE)) {
            return false;
        }

        // Nobody deletes their own account (controller also guards this).
        if ($actor->is($target)) {
            return false;
        }

        // Non-super_admins cannot delete super_admin accounts.
        if ($target->hasRole('super_admin')) {
            return false;
        }

        return true;
    }

    /**
     * Additional ability — used by the "remove admin role" guard.
     * Called manually from the controller when the target has protected roles.
     */
    public function assignRoles(User $actor, User $target): bool
    {
        // Without users.update, you can't assign roles at all.
        if (! $actor->can(Permissions::USERS_UPDATE)) {
            return false;
        }

        return true;
    }

    /**
     * Only super_admins can grant or revoke the super_admin role.
     * Called explicitly from the controller when the submitted roles
     * include super_admin OR the target currently has super_admin.
     */
    public function manageSuperAdminRole(User $actor): bool
    {
        return $actor->hasRole('super_admin');
    }
}