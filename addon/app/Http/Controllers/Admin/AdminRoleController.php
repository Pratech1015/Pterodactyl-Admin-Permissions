<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\AdminRole;
use Pterodactyl\Models\AdminRolePermission;
use Pterodactyl\Models\User;

class AdminRoleController extends Controller
{
    public function index(Request $request)
    {
        $roles = AdminRole::with('permissions')->withCount('users', 'permissions')->get();
        $users = User::orderBy('username')->get();

        return view('admin.roles.index', compact('roles', 'users'));
    }

    public function create()
    {
        $permissions = config('permissions.permissions', []);

        return view('admin.roles.create', compact('permissions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:191|unique:admin_roles,name',
            'description' => 'nullable|string|max:500',
            'permissions' => 'array',
            'permissions.*' => 'string',
        ]);

        $role = AdminRole::create([
            'name' => $request->input('name'),
            'description' => $request->input('description'),
        ]);

        if ($request->has('permissions')) {
            foreach ($request->input('permissions') as $permission) {
                AdminRolePermission::create([
                    'admin_role_id' => $role->id,
                    'permission' => $permission,
                ]);
            }
        }

        return redirect()->route('admin.roles.index')->with('alert', ['success', 'Role created successfully.']);
    }

    public function edit(int $id)
    {
        $role = AdminRole::with('permissions')->findOrFail($id);
        $permissions = config('permissions.permissions', []);
        $assignedPermissions = $role->permissions->pluck('permission')->toArray();

        return view('admin.roles.edit', compact('role', 'permissions', 'assignedPermissions'));
    }

    public function update(Request $request, int $id)
    {
        $role = AdminRole::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:191|unique:admin_roles,name,' . $role->id,
            'description' => 'nullable|string|max:500',
            'permissions' => 'array',
            'permissions.*' => 'string',
        ]);

        $role->update([
            'name' => $request->input('name'),
            'description' => $request->input('description'),
        ]);

        $role->permissions()->delete();

        if ($request->has('permissions')) {
            foreach ($request->input('permissions') as $permission) {
                AdminRolePermission::create([
                    'admin_role_id' => $role->id,
                    'permission' => $permission,
                ]);
            }
        }

        return redirect()->route('admin.roles.index')->with('alert', ['success', 'Role updated successfully.']);
    }

    public function destroy(Request $request, int $id)
    {
        $role = AdminRole::findOrFail($id);

        if ($role->is_default) {
            return redirect()->route('admin.roles.index')->with('alert', ['danger', 'Cannot delete the default role.']);
        }

        $role->users()->detach();
        $role->permissions()->delete();
        $role->delete();

        return redirect()->route('admin.roles.index')->with('alert', ['success', 'Role deleted successfully.']);
    }

    public function assignRole(Request $request)
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'role_id' => 'required|integer|exists:admin_roles,id',
        ]);

        $user = User::findOrFail($request->input('user_id'));
        $role = AdminRole::findOrFail($request->input('role_id'));

        if ($user->root_admin) {
            return redirect()->route('admin.roles.index')->with('alert', ['danger', 'This user is a root administrator and does not need additional roles.']);
        }

        if ($user->adminRoles()->where('admin_role_id', $role->id)->exists()) {
            return redirect()->route('admin.roles.index')->with('alert', ['warning', 'This user already has this role assigned.']);
        }

        $user->adminRoles()->attach($role->id);

        return redirect()->route('admin.roles.index')->with('alert', ['success', "Role \"{$role->name}\" assigned to {$user->username} successfully."]);
    }

    public function removeRole(Request $request)
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'role_id' => 'required|integer|exists:admin_roles,id',
        ]);

        $user = User::findOrFail($request->input('user_id'));
        $role = AdminRole::findOrFail($request->input('role_id'));

        $user->adminRoles()->detach($role->id);

        return redirect()->route('admin.roles.index')->with('alert', ['success', "Role \"{$role->name}\" removed from {$user->username} successfully."]);
    }

    public function getPermissions(int $id)
    {
        $role = AdminRole::with('permissions')->findOrFail($id);

        return response()->json([
            'permissions' => $role->permissions->pluck('permission')->toArray(),
        ]);
    }
}
