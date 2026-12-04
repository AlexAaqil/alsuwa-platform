<?php

namespace Modules\User\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class UserServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Point Spatie at the module's models.
        // Overrides whatever config/permission.php says, so the module
        // works even if the host app has its own config/permission.php
        config([
            'auth.providers.users.model' => \Modules\User\Models\User::class,

            'permission.column_names.model_morph_key' => 'model_uuid',
            'permission.models.role' => \Modules\User\Models\Role::class,
            'permission.models.permission' => \Modules\User\Models\Permission::class,
        ]);
    }

    public function boot(): void
    {
        // super_admin bypass
        Gate::before(function ($user, string $ability) {
            return $user->hasRole('super_admin') ? true : null;
        });

        Gate::policy(\Modules\User\Models\User::class, \Modules\User\Policies\UserPolicy::class);
        Gate::policy(\Modules\User\Models\Role::class, \Modules\User\Policies\RolePolicy::class);
        Gate::policy(\Modules\User\Models\Permission::class, \Modules\User\Policies\PermissionPolicy::class);

        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');

        $this->app->register(RouteServiceProvider::class);
    }
}
