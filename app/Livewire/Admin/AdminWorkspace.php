<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\LoginAudit;
use App\Models\ProjectSeverity;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PermissionCatalog;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

#[Layout('components.layouts.app', ['title' => 'Administration'])]
class AdminWorkspace extends Component
{
    public string $tab = 'users';

    // User Management
    public bool $showCreateUser = false;
    public string $newUserName = '';
    public string $newUserEmail = '';
    public string $newUserPassword = '';
    public string $newUserJobTitle = '';
    public string $newUserManagerId = '';
    public array $newUserRoles = [];

    // Role Management
    public string $newRoleName = '';
    public string $newRoleDesc = '';
    public string $cloneFromRoleId = '';
    public string $permSearch = '';

    // System Settings
    public int $ticketMaxFiles = 5;
    public int $ticketMaxMb = 20;
    public string $ticketAllowedExt = '';
    public int $chatMaxMb = 15;
    public string $chatAllowedExt = '';
    public int $sessionTimeout = 120;

    public function mount(): void
    {
        $user = auth()->user();
        if (! ($user->hasScopedPermission('user.manage')
            || $user->hasScopedPermission('role.manage')
            || $user->hasScopedPermission('workflow.manage')
            || $user->hasScopedPermission('admin.settings')
            || $user->hasScopedPermission('audit.view'))) {
            abort(403);
        }

        if ($user->hasScopedPermission('user.manage')) {
            $this->tab = 'users';
        } elseif ($user->hasScopedPermission('role.manage')) {
            $this->tab = 'matrix';
        } elseif ($user->hasScopedPermission('admin.settings')) {
            $this->tab = 'settings';
        } else {
            $this->tab = 'audit';
        }

        $this->ticketMaxFiles = (int) SystemSetting::getValue('attachments.max_files_per_ticket', 5);
        $this->ticketMaxMb = (int) SystemSetting::getValue('attachments.max_size_mb', 20);
        $this->ticketAllowedExt = implode(',', (array) SystemSetting::getValue('attachments.allowed_extensions', []));
        $this->chatMaxMb = (int) SystemSetting::getValue('chat.max_size_mb', 15);
        $this->chatAllowedExt = implode(',', (array) SystemSetting::getValue('chat.allowed_extensions', []));
        $this->sessionTimeout = (int) SystemSetting::getValue('security.session_timeout_minutes', 120);
    }

    public function createUser(): void
    {
        if (! auth()->user()->hasScopedPermission('user.manage')) {
            abort(403);
        }

        $this->validate([
            'newUserName' => ['required', 'string', 'max:120'],
            'newUserEmail' => ['required', 'email', 'unique:users,email'],
            'newUserPassword' => ['required', 'string', 'min:8'],
            'newUserRoles' => ['required', 'array', 'min:1'],
        ]);

        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $user = User::create([
            'name' => $this->newUserName,
            'email' => $this->newUserEmail,
            'password' => Hash::make($this->newUserPassword),
            'job_title' => $this->newUserJobTitle ?: null,
            'reporting_manager_id' => $this->newUserManagerId ? (int) $this->newUserManagerId : null,
            'is_active' => true,
        ]);

        $roles = Role::whereIn('id', array_map('intval', $this->newUserRoles))->get();
        $user->syncRoles($roles);

        AuditLogger::log('user.created', User::class, $user->id, null, [
            'email' => $user->email,
            'roles' => $roles->pluck('name')->toArray(),
        ]);

        $this->reset(['showCreateUser', 'newUserName', 'newUserEmail', 'newUserPassword', 'newUserJobTitle', 'newUserManagerId', 'newUserRoles']);
        $this->dispatch('toast', message: "User {$user->name} created.");
    }

    public function toggleUserActive(int $userId): void
    {
        if (! auth()->user()->hasScopedPermission('user.manage')) {
            abort(403);
        }
        if ($userId === auth()->id()) {
            $this->dispatch('toast', type: 'error', message: 'Cannot deactivate your own account.');

            return;
        }
        $u = User::findOrFail($userId);
        $old = ['is_active' => $u->is_active];
        $u->update(['is_active' => ! $u->is_active]);
        AuditLogger::log('user.toggled_active', User::class, $u->id, $old, ['is_active' => $u->is_active]);
        $this->dispatch('toast', message: $u->is_active ? 'User activated.' : 'User deactivated.');
    }

    public function createRole(): void
    {
        if (! auth()->user()->hasScopedPermission('role.manage')) {
            abort(403);
        }

        $this->validate([
            'newRoleName' => ['required', 'string', 'max:60', 'unique:roles,name'],
        ]);

        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $role = Role::create([
            'name' => $this->newRoleName,
            'guard_name' => 'web',
            'project_id' => 0,
            'description' => $this->newRoleDesc ?: null,
            'is_system' => false,
        ]);

        if ($this->cloneFromRoleId) {
            $source = Role::find((int) $this->cloneFromRoleId);
            if ($source) {
                $role->syncPermissions($source->permissions);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        AuditLogger::log('role.created', Role::class, $role->id, null, ['name' => $role->name, 'cloned_from' => $this->cloneFromRoleId ?: null]);
        $this->reset(['newRoleName', 'newRoleDesc', 'cloneFromRoleId']);
        $this->dispatch('toast', message: "Role \"{$role->name}\" created.");
    }

    public function deleteRole(int $roleId): void
    {
        if (! auth()->user()->hasScopedPermission('role.manage')) {
            abort(403);
        }
        $role = Role::findOrFail($roleId);
        if ($role->is_system) {
            $this->dispatch('toast', type: 'error', message: 'System role cannot be deleted.');

            return;
        }
        AuditLogger::log('role.deleted', Role::class, $role->id, ['name' => $role->name]);
        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->dispatch('toast', message: 'Role deleted.');
    }

    public function togglePermission(int $roleId, string $permissionName): void
    {
        if (! auth()->user()->hasScopedPermission('role.manage')) {
            abort(403);
        }

        $role = Role::findOrFail($roleId);
        $has = $role->hasPermissionTo($permissionName);

        if ($has) {
            $role->revokePermissionTo($permissionName);
        } else {
            $role->givePermissionTo($permissionName);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        AuditLogger::log('permission.toggled', Role::class, $role->id, ['granted' => $has], [
            'role' => $role->name,
            'permission' => $permissionName,
            'granted' => ! $has,
        ]);
    }

    public function bulkToggleModule(int $roleId, string $module, bool $grant): void
    {
        if (! auth()->user()->hasScopedPermission('role.manage')) {
            abort(403);
        }
        $role = Role::findOrFail($roleId);
        $perms = array_keys(PermissionCatalog::modules()[$module] ?? []);
        if ($grant) {
            $role->givePermissionTo($perms);
        } else {
            $role->revokePermissionTo($perms);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        AuditLogger::log('permission.bulk_module', Role::class, $role->id, null, ['module' => $module, 'grant' => $grant]);
        $this->dispatch('toast', message: "Updated {$module} permissions for {$role->name}.");
    }

    public function saveSettings(): void
    {
        if (! auth()->user()->hasScopedPermission('admin.settings')) {
            abort(403);
        }

        $this->validate([
            'ticketMaxFiles' => ['required', 'integer', 'min:1', 'max:20'],
            'ticketMaxMb' => ['required', 'integer', 'min:1', 'max:100'],
            'chatMaxMb' => ['required', 'integer', 'min:1', 'max:100'],
            'sessionTimeout' => ['required', 'integer', 'min:15', 'max:1440'],
        ]);

        $uid = auth()->id();
        SystemSetting::setValue('attachments.max_files_per_ticket', $this->ticketMaxFiles, 'attachments', $uid);
        SystemSetting::setValue('attachments.max_size_mb', $this->ticketMaxMb, 'attachments', $uid);
        SystemSetting::setValue('attachments.allowed_extensions', array_values(array_filter(array_map('trim', explode(',', $this->ticketAllowedExt)))), 'attachments', $uid);
        SystemSetting::setValue('chat.max_size_mb', $this->chatMaxMb, 'chat', $uid);
        SystemSetting::setValue('chat.allowed_extensions', array_values(array_filter(array_map('trim', explode(',', $this->chatAllowedExt)))), 'chat', $uid);
        SystemSetting::setValue('security.session_timeout_minutes', $this->sessionTimeout, 'security', $uid);

        AuditLogger::log('settings.updated', SystemSetting::class, null, null, ['ticketMaxFiles' => $this->ticketMaxFiles, 'ticketMaxMb' => $this->ticketMaxMb]);
        $this->dispatch('toast', message: 'System settings saved.');
    }

    public function render()
    {
        $roles = Role::where('project_id', 0)->with('permissions')->orderBy('id')->get();
        $modules = PermissionCatalog::modules();

        if ($this->permSearch !== '') {
            $q = strtolower(trim($this->permSearch));
            $filtered = [];
            foreach ($modules as $mod => $perms) {
                $matched = array_filter($perms, fn ($label, $key) => str_contains(strtolower($key), $q) || str_contains(strtolower($label), $q), ARRAY_FILTER_USE_BOTH);
                if (! empty($matched)) {
                    $filtered[$mod] = $matched;
                }
            }
            $modules = $filtered;
        }

        return view('livewire.admin.admin-workspace', [
            'users' => User::with(['roles', 'reportingManager'])->orderBy('name')->get(),
            'roles' => $roles,
            'modules' => $modules,
            'severities' => ProjectSeverity::whereNull('project_id')->orderBy('sort_order')->get(),
            'auditLogs' => AuditLog::with('actor')->latest('created_at')->limit(50)->get(),
            'loginAudits' => LoginAudit::with('user')->latest('created_at')->limit(50)->get(),
        ]);
    }
}
