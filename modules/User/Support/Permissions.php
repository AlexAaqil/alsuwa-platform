<?php

namespace Modules\User\Support;

final class Permissions
{
    // Users
    public const USERS_VIEW   = 'users.view';
    public const USERS_CREATE = 'users.create';
    public const USERS_UPDATE = 'users.update';
    public const USERS_DELETE = 'users.delete';

    // Roles
    public const ROLES_VIEW   = 'roles.view';
    public const ROLES_CREATE = 'roles.create';
    public const ROLES_UPDATE = 'roles.update';
    public const ROLES_DELETE = 'roles.delete';

    // Permissions (super_admin only — not seeded as a permission)
    public const PERMISSIONS_VIEW   = 'permissions.view';
    public const PERMISSIONS_CREATE = 'permissions.create';
    public const PERMISSIONS_UPDATE = 'permissions.update';
    public const PERMISSIONS_DELETE = 'permissions.delete';

    /**
     * All permissions that should be seeded into the database.
     * Note: permissions.* are intentionally excluded — that area is
     * super_admin-only via the Gate::before bypass.
     */
    public static function seedable(): array
    {
        return [
            self::USERS_VIEW, self::USERS_CREATE, self::USERS_UPDATE, self::USERS_DELETE,
            self::ROLES_VIEW, self::ROLES_CREATE, self::ROLES_UPDATE, self::ROLES_DELETE,
        ];
    }
}