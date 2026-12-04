<?php

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Modules\User\Enums\UserStatuses;
use Modules\User\Http\Requests\UserRequest;
use Modules\User\Http\Resources\UserResource;
use Modules\User\Models\Role;
use Modules\User\Models\User;

class UserController extends Controller
{
    private const PROTECTED_ROLES = ['super_admin', 'admin'];
    private const WRITABLE_FIELDS = [
        'name',
        'email',
        'phone',
        'status',
        'password',
    ];

    public function index(Request $request)
    {
        Gate::authorize('viewAny', User::class);

        $query = User::query()->with('roles')->sortedByRole();

        if ($request->filled('search')) {
            $query->search($request->search);
        }

        if ($request->filled('role')) {
            $query->filterByRole($request->role);
        }

        $users = $query->paginate(20)->withQueryString();

        return inertia('app/users/users/Index', [
            'users' => UserResource::collection($users),
            'filters' => $request->only(['search', 'role']),
            'roleOptions' => Role::orderBy('name')->get(['uuid', 'name']),
        ]);
    }

    public function create()
    {
        Gate::authorize('create', User::class);

        return inertia('app/users/users/Create', [
            'statusOptions' => UserStatuses::options(),
            'roles' => Role::orderBy('name')->get(['uuid', 'name']),
        ]);
    }

    public function store(UserRequest $request)
    {
        Gate::authorize('create', User::class);

        $roles = $request->validated('roles', []);

        // Only super_admins can assign super_admin on create.
        if (in_array('super_admin', $roles) && ! Gate::allows('manageSuperAdmins', User::class)) {
            abort(403, 'Only super admins can assign the super_admin role.');
        }

        $user = User::create($request->safe()->only(self::WRITABLE_FIELDS));
        $user->syncRoles($roles);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "User \"{$user->name}\" was created.",
        ]);

        return to_route('users.index');
    }

    public function edit(User $user)
    {
        Gate::authorize('update', $user);

        $user->load('roles');

        return inertia('app/users/users/Edit', [
            'user' => new UserResource($user),
            'statusOptions' => UserStatuses::options(),
            'roles' => Role::orderBy('name')->get(['uuid', 'name']),
        ]);
    }

    public function update(UserRequest $request, User $user)
    {
        Gate::authorize('update', $user);

        $roles = $request->validated('roles', []);
        $actor = Auth::user();

        // ── Guard 1: granting super_admin requires super_admin ────────────
        $grantingSuperAdmin = in_array('super_admin', $roles) && ! $user->hasRole('super_admin');
        if ($grantingSuperAdmin && ! Gate::allows('manageSuperAdmins', User::class)) {
            abort(403, 'Only super admins can grant the super_admin role.');
        }

        // ── Guard 2: revoking super_admin requires super_admin ────────────
        $revokingSuperAdmin = $user->hasRole('super_admin') && ! in_array('super_admin', $roles);
        if ($revokingSuperAdmin && ! Gate::allows('manageSuperAdmins', User::class)) {
            abort(403, 'Only super admins can revoke the super_admin role.');
        }

        // ── Guard 3: modifying a super_admin account requires super_admin ─
        if ($user->hasRole('super_admin') && ! Gate::allows('manageSuperAdmins', User::class)) {
            abort(403, 'Only super admins can modify super_admin accounts.');
        }

        // ── Existing protected-role loop (self-demotion, last-of-role) ────
        foreach (self::PROTECTED_ROLES as $role) {
            if (! $user->hasRole($role) || in_array($role, $roles)) {
                continue;
            }

            if (Auth::id() === $user->id) {
                Inertia::flash('toast', [
                    'type' => 'error',
                    'message' => "You cannot remove the {$role} role from your own account.",
                ]);
                return back();
            }

            if (User::role($role)->count() <= 1) {
                Inertia::flash('toast', [
                    'type' => 'error',
                    'message' => "Cannot remove {$role} — this is the last {$role} account.",
                ]);
                return back();
            }
        }

        $data = $request->safe()->only(self::WRITABLE_FIELDS);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);
        $user->syncRoles($roles);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "User \"{$user->name}\" was updated.",
        ]);

        return to_route('users.index');
    }

    public function destroy(User $user)
    {
        Gate::authorize('delete', $user);

        if (Auth::id() === $user->id) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'You cannot delete your own account.',
            ]);
            return back();
        }

        foreach (self::PROTECTED_ROLES as $role) {
            if ($user->hasRole($role) && User::role($role)->count() <= 1) {
                Inertia::flash('toast', [
                    'type' => 'error',
                    'message' => "Cannot delete the last {$role} account.",
                ]);
                return back();
            }
        }

        $name = $user->name;
        $user->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "User \"{$name}\" was deleted.",
        ]);

        return to_route('users.index');
    }
}