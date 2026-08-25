<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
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

        $update = $this->getUpdateStatus();

        return view('admin.roles.index', compact('roles', 'users', 'update'));
    }

    public function updateAddon(Request $request): RedirectResponse
    {
        $lock = '/tmp/pap-update.lock';
        if (file_exists($lock)) {
            $lockAge = time() - filemtime($lock);
            if ($lockAge < 300) {
                return redirect()->route('admin.roles.index')
                    ->with('alert', ['warning', 'An update is already in progress. Please wait.']);
            }
        }

        file_put_contents($lock, (string) getmypid());

        try {
            $repoPath = config('admin-logs.repo_path', env('PAP_REPO_PATH', ''));
            $output = [];
            $exitCode = 0;

            exec("cd " . escapeshellarg($repoPath) . " && git pull --quiet origin 2>&1", $output, $exitCode);
            if ($exitCode !== 0) {
                @unlink($lock);
                return redirect()->route('admin.roles.index')
                    ->with('alert', ['danger', 'Git pull failed: ' . implode("\n", $output)]);
            }

            exec("cd " . escapeshellarg(base_path()) . " && php artisan migrate --force 2>&1", $output, $exitCode);
            exec("cd " . escapeshellarg(base_path()) . " && php artisan config:clear 2>&1", $output, $exitCode);
            exec("cd " . escapeshellarg(base_path()) . " && php artisan config:cache 2>&1", $output, $exitCode);
            exec("cd " . escapeshellarg(base_path()) . " && php artisan route:clear 2>&1", $output, $exitCode);
            exec("cd " . escapeshellarg(base_path()) . " && php artisan route:cache 2>&1", $output, $exitCode);
            exec("cd " . escapeshellarg(base_path()) . " && php artisan view:clear 2>&1", $output, $exitCode);
            exec("cd " . escapeshellarg(base_path()) . " && php artisan view:cache 2>&1", $output, $exitCode);

            @unlink($lock);

            $newHash = $this->getCurrentHash();
            return redirect()->route('admin.roles.index')
                ->with('alert', ['success', 'Addon updated successfully! Version: ' . substr($newHash, 0, 7)]);
        } catch (\Throwable $e) {
            @unlink($lock);
            return redirect()->route('admin.roles.index')
                ->with('alert', ['danger', 'Update failed: ' . $e->getMessage()]);
        }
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

    protected function getUpdateStatus(): array
    {
        $repoPath = config('admin-logs.repo_path', env('PAP_REPO_PATH', ''));
        $currentHash = $this->getCurrentHash();
        $currentShort = substr($currentHash, 0, 7);
        $currentDate = $this->getCommitDate($currentHash);

        $remoteHash = null;
        $remoteShort = null;
        $remoteDate = null;
        $commitsAhead = 0;
        $changelog = [];
        $updateAvailable = false;
        $repoValid = false;

        if (empty($repoPath) || !is_dir($repoPath . '/.git')) {
            return compact(
                'currentHash', 'currentShort', 'currentDate',
                'remoteHash', 'remoteShort', 'remoteDate',
                'commitsAhead', 'changelog', 'updateAvailable', 'repoValid'
            );
        }

        $repoValid = true;

        exec('cd ' . escapeshellarg($repoPath) . ' && git fetch --quiet origin 2>&1');

        $remoteHash = trim(exec('cd ' . escapeshellarg($repoPath) . ' && git rev-parse @{u} 2>/dev/null || git rev-parse origin/main 2>/dev/null || git rev-parse origin/master 2>/dev/null') ?: '');
        $remoteShort = $remoteHash ? substr($remoteHash, 0, 7) : null;
        $remoteDate = $remoteHash ? $this->getCommitDate($remoteHash) : null;

        if ($remoteHash && $currentHash !== $remoteHash) {
            $updateAvailable = true;
            $commitsAhead = (int) trim(exec('cd ' . escapeshellarg($repoPath) . " && git rev-list {$currentHash}..{$remoteHash} --count 2>/dev/null") ?: '0');

            $logRaw = exec('cd ' . escapeshellarg($repoPath) . " && git log --oneline {$currentHash}..{$remoteHash} 2>/dev/null") ?: '';
            $changelog = array_filter(array_map('trim', explode("\n", $logRaw)));
        }

        return compact(
            'currentHash', 'currentShort', 'currentDate',
            'remoteHash', 'remoteShort', 'remoteDate',
            'commitsAhead', 'changelog', 'updateAvailable', 'repoValid'
        );
    }

    protected function getCurrentHash(): string
    {
        $repoPath = config('admin-logs.repo_path', env('PAP_REPO_PATH', ''));
        if (empty($repoPath) || !is_dir($repoPath . '/.git')) {
            return 'unknown';
        }

        return trim(exec('cd ' . escapeshellarg($repoPath) . ' && git rev-parse HEAD 2>/dev/null') ?: 'unknown');
    }

    protected function getCommitDate(string $hash): ?string
    {
        $repoPath = config('admin-logs.repo_path', env('PAP_REPO_PATH', ''));
        if (empty($repoPath) || !$hash || $hash === 'unknown') {
            return null;
        }

        return trim(exec('cd ' . escapeshellarg($repoPath) . " && git log -1 --format='%ci' {$hash} 2>/dev/null") ?: null) ?: null;
    }
}
