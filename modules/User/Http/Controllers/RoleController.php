<?php

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Modules\User\Http\Requests\RoleRequest;
use Modules\User\Http\Resources\RoleResource;
use Modules\User\Models\Permission;
use Modules\User\Models\Role;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Role::class);

        $roles = Role::with('permissions')
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', "%{$request->search}%"))
            ->paginate(20)
            ->withQueryString();

        return inertia('app/users/roles/Index', [
            'roles' => RoleResource::collection($roles),
            'filters' => $request->only(['search']),
        ]);
    }

    public function create()
    {
        Gate::authorize('create', Role::class);

        // Group permissions by resource prefix: "users.create" → "users" key
        $permissions = Permission::orderBy('name')
            ->get(['uuid', 'name'])
            ->groupBy(fn ($p) => explode('.', $p->name)[0]);

        return inertia('app/users/roles/Create', [
            'permissionGroups' => $permissions,
        ]);
    }

    public function store(RoleRequest $request)
    {
        Gate::authorize('create', Role::class);

        $role = Role::create(['name' => $request->validated('name')]);

        $role->syncPermissions($request->validated('permissions', []));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Role \"{$role->name}\" was created.",
        ]);

        return to_route('roles.index');
    }

    public function edit(Role $role)
    {
        Gate::authorize('update', $role);

        $role->load('permissions');

        // Same grouping as create() so both forms render identically
        $permissions = Permission::orderBy('name')
            ->get(['uuid', 'name'])
            ->groupBy(fn ($p) => explode('.', $p->name)[0]);

        return inertia('app/users/roles/Edit', [
            'role' => new RoleResource($role),
            'permissionGroups' => $permissions,
        ]);
    }

    public function update(RoleRequest $request, Role $role)
    {
        Gate::authorize('update', $role);

        $role->update(['name' => $request->validated('name')]);
        $role->syncPermissions($request->validated('permissions', []));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Role \"{$role->name}\" was updated.",
        ]);

        return to_route('roles.index');
    }

    public function destroy(Role $role)
    {
        Gate::authorize('delete', $role);

        if (in_array($role->name, ['super_admin', 'admin'])) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Core roles cannot be deleted.',
            ]);

            return back();
        }

        $name = $role->name;
        $role->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Role \"{$name}\" was deleted.",
        ]);

        return to_route('roles.index');
    }
}