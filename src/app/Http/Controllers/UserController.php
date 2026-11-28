<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateUserRolesPermissionsRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display the users with their assigned roles.
     */
    public function index(): View
    {
        $search = trim((string) request('search', ''));
        $sort = in_array(request('sort'), ['name', 'email'], true) ? request('sort') : 'name';
        $direction = request('direction') === 'desc' ? 'desc' : 'asc';
        $perPage = in_array((int) request('per_page', 10), [10, 25, 50], true) ? (int) request('per_page', 10) : 10;

        $users = User::query()
            ->with(['roles', 'permissions'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'sort' => $sort,
                'direction' => $direction,
                'per_page' => $perPage,
            ],
        ]);
    }

    /**
     * Show the form for editing the user's roles and permissions.
     */
    public function edit(User $user): View
    {
        $user->load(['roles', 'permissions']);

        return view('users.edit', [
            'user' => $user,
            'roles' => Role::query()->orderBy('name')->get(),
            'permissions' => Permission::query()->orderBy('name')->get(),
            'assignedRoles' => $user->roles->pluck('name')->all(),
            'assignedPermissions' => $user->getDirectPermissions()->pluck('name')->all(),
        ]);
    }

    /**
     * Update the user's roles and permissions.
     */
    public function update(UpdateUserRolesPermissionsRequest $request, User $user): RedirectResponse
    {
        $user->syncRoles($request->validated('roles', []));
        $user->syncPermissions($request->validated('permissions', []));

        return redirect()
            ->route('users.edit', $user)
            ->with('status', 'user-access-updated');
    }
}
