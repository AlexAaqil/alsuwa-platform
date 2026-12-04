<?php

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Modules\User\Http\Requests\PermissionRequest;
use Modules\User\Http\Resources\PermissionResource;
use Modules\User\Models\Permission;

class PermissionController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Permission::class);

        $permissions = Permission::query()
            ->withCount('roles')
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', "%{$request->search}%"))
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return inertia('app/users/permissions/Index', [
            'permissions' => PermissionResource::collection($permissions),
            'filters' => $request->only(['search']),
        ]);
    }

    public function create()
    {
        Gate::authorize('create', Permission::class);

        return inertia('app/users/permissions/Create');
    }

    public function store(PermissionRequest $request)
    {
        Gate::authorize('create', Permission::class);

        $permission = Permission::create([
            'name' => $request->validated('name'),
            'guard_name' => 'web',
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Permission \"{$permission->name}\" was created.",
        ]);

        return to_route('permissions.index');
    }

    public function edit(Permission $permission)
    {
        Gate::authorize('update', $permission);

        $permission->loadCount('roles');

        return inertia('app/users/permissions/Edit', [
            'permission' => new PermissionResource($permission),
        ]);
    }

    public function update(PermissionRequest $request, Permission $permission)
    {
        Gate::authorize('update', $permission);

        $oldName = $permission->name;
        $newName = $request->validated('name');

        if ($oldName === $newName) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => 'No changes were made.',
            ]);

            return to_route('permissions.index');
        }

        $permission->update(['name' => $newName]);

        Inertia::flash('toast', [
            'type' => 'warning',
            'message' => "Permission renamed from \"{$oldName}\" to \"{$newName}\". Update any code referencing \"{$oldName}\".",
        ]);

        return to_route('permissions.index');
    }

    public function destroy(Permission $permission)
    {
        Gate::authorize('delete', $permission);

        if ($permission->roles()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => "Cannot delete \"{$permission->name}\" — it's assigned to one or more roles.",
            ]);

            return back();
        }

        $name = $permission->name;
        $permission->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Permission \"{$name}\" was deleted.",
        ]);

        return to_route('permissions.index');
    }
}