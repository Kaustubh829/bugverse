<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-bv-text tracking-tight">Administration</h1>
            <p class="text-xs text-bv-muted">Manage users, dynamic RBAC permission matrix, workflows, system settings, and audit trails.</p>
        </div>
        @scopedcan('workflow.manage')
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.automations') }}" class="bv-btn-secondary">
                    <i data-lucide="zap" class="w-3.5 h-3.5"></i> Automation Studio
                </a>
                <a href="{{ route('admin.workflows') }}" class="bv-btn-primary">
                    <i data-lucide="git-branch" class="w-3.5 h-3.5"></i> Workflow Builder
                </a>
            </div>
        @endscopedcan
    </div>

    {{-- Tabs --}}
    <div class="border-b border-bv-border flex flex-wrap gap-4 text-xs">
        @scopedcan('user.manage')
            <button wire:click="$set('tab', 'users')" class="pb-2 font-medium border-b-2 {{ $tab === 'users' ? 'border-bv-accent text-bv-accent' : 'border-transparent text-bv-muted' }}">Users</button>
        @endscopedcan
        @scopedcan('role.manage')
            <button wire:click="$set('tab', 'matrix')" class="pb-2 font-medium border-b-2 {{ $tab === 'matrix' ? 'border-bv-accent text-bv-accent' : 'border-transparent text-bv-muted' }}">Roles &amp; Permission Matrix</button>
        @endscopedcan
        @scopedcan('admin.settings')
            <button wire:click="$set('tab', 'settings')" class="pb-2 font-medium border-b-2 {{ $tab === 'settings' ? 'border-bv-accent text-bv-accent' : 'border-transparent text-bv-muted' }}">Attachments &amp; SLA</button>
        @endscopedcan
        @scopedcan('audit.view')
            <button wire:click="$set('tab', 'audit')" class="pb-2 font-medium border-b-2 {{ $tab === 'audit' ? 'border-bv-accent text-bv-accent' : 'border-transparent text-bv-muted' }}">Audit &amp; Login Logs</button>
        @endscopedcan
    </div>

    {{-- Users Tab --}}
    @if($tab === 'users')
        @scopedcan('user.manage')
        <div class="space-y-4">
            <div class="flex justify-end">
                <button wire:click="$toggle('showCreateUser')" class="bv-btn-primary">+ Create User</button>
            </div>

            @if($showCreateUser)
                <form wire:submit="createUser" class="bv-card p-4 space-y-3">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">New User</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="bv-label">Full Name *</label>
                            <input wire:model="newUserName" type="text" required class="bv-input">
                        </div>
                        <div>
                            <label class="bv-label">Email *</label>
                            <input wire:model="newUserEmail" type="email" required class="bv-input">
                            @error('newUserEmail') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="bv-label">Password *</label>
                            <input wire:model="newUserPassword" type="password" required class="bv-input">
                        </div>
                        <div>
                            <label class="bv-label">Job Title</label>
                            <input wire:model="newUserJobTitle" type="text" class="bv-input">
                        </div>
                        <div>
                            <label class="bv-label">Reporting Manager</label>
                            <select wire:model="newUserManagerId" class="bv-input">
                                <option value="">None</option>
                                @foreach($users as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="bv-label">Roles * (multi-select)</label>
                            <select wire:model="newUserRoles" multiple class="bv-input h-20">
                                @foreach($roles as $r)
                                    <option value="{{ $r->id }}">{{ $r->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="bv-btn-primary">Create User</button>
                </form>
            @endif

            <div class="bv-card overflow-hidden">
                <table class="w-full">
                    <thead>
                        <tr>
                            <th class="bv-table-th">User</th>
                            <th class="bv-table-th">Roles</th>
                            <th class="bv-table-th">Manager</th>
                            <th class="bv-table-th">Status</th>
                            <th class="bv-table-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $u)
                            <tr>
                                <td class="bv-table-td">
                                    <div class="flex items-center gap-2">
                                        <x-avatar :user="$u" size="xs" />
                                        <div>
                                            <p class="font-medium text-bv-text">{{ $u->name }}</p>
                                            <p class="text-[11px] text-bv-subtle">{{ $u->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="bv-table-td">{{ $u->roles->pluck('name')->join(', ') ?: '—' }}</td>
                                <td class="bv-table-td text-bv-muted">{{ $u->reportingManager?->name ?? '—' }}</td>
                                <td class="bv-table-td">
                                    <span class="px-2 py-0.5 rounded text-[11px] {{ $u->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                        {{ $u->is_active ? 'Active' : 'Deactivated' }}
                                    </span>
                                </td>
                                <td class="bv-table-td text-right">
                                    @if($u->id !== auth()->id())
                                        <button wire:click="toggleUserActive({{ $u->id }})" class="text-xs text-bv-accent hover:underline">
                                            {{ $u->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endscopedcan
    @endif

    {{-- Roles & Permission Matrix Tab --}}
    @if($tab === 'matrix')
        @scopedcan('role.manage')
        <div class="space-y-4">
            {{-- Create / Clone Role --}}
            <form wire:submit="createRole" class="bv-card p-4 flex flex-col sm:flex-row gap-2 items-end">
                <div class="flex-1 w-full">
                    <label class="bv-label">New Role Name</label>
                    <input wire:model="newRoleName" type="text" placeholder="e.g. Security Reviewer" class="bv-input">
                    @error('newRoleName') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="flex-1 w-full">
                    <label class="bv-label">Description</label>
                    <input wire:model="newRoleDesc" type="text" placeholder="Role purpose..." class="bv-input">
                </div>
                <div class="w-full sm:w-48">
                    <label class="bv-label">Clone From (optional)</label>
                    <select wire:model="cloneFromRoleId" class="bv-input">
                        <option value="">Start empty</option>
                        @foreach($roles as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="bv-btn-primary">Create Role</button>
            </form>

            {{-- Matrix Search --}}
            <div class="flex items-center justify-between gap-3">
                <input wire:model.live.debounce.200ms="permSearch" type="text" placeholder="Search permissions..." class="bv-input w-64">
                <span class="text-[11px] text-bv-subtle">Tip: Project-level role overrides are configured inside each Project &rarr; Team &amp; Scoped Roles.</span>
            </div>

            {{-- Permission Matrix Table --}}
            <div class="bv-card overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr>
                            <th class="bv-table-th min-w-[260px]">Module / Permission</th>
                            @foreach($roles as $role)
                                <th class="bv-table-th text-center min-w-[110px]">
                                    <div class="flex flex-col items-center gap-1">
                                        <span>{{ $role->name }}</span>
                                        @if(!$role->is_system)
                                            <button wire:click="deleteRole({{ $role->id }})" class="text-[10px] text-rose-600 hover:underline font-normal">Delete</button>
                                        @endif
                                    </div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($modules as $moduleName => $perms)
                            <tr class="bg-bv-elevated/80">
                                <td class="px-3 py-2 font-semibold text-bv-text">{{ $moduleName }}</td>
                                @foreach($roles as $role)
                                    <td class="px-3 py-2 text-center">
                                        <button wire:click="bulkToggleModule({{ $role->id }}, '{{ $moduleName }}', true)" class="text-[10px] text-bv-accent hover:underline">All</button>
                                        <span class="text-bv-subtle">/</span>
                                        <button wire:click="bulkToggleModule({{ $role->id }}, '{{ $moduleName }}', false)" class="text-[10px] text-bv-subtle hover:underline">None</button>
                                    </td>
                                @endforeach
                            </tr>
                            @foreach($perms as $permKey => $permLabel)
                                <tr class="hover:bg-bv-elevated/40">
                                    <td class="bv-table-td">
                                        <span class="font-mono text-[11px] text-bv-accent block">{{ $permKey }}</span>
                                        <span class="text-[11px] text-bv-muted">{{ $permLabel }}</span>
                                    </td>
                                    @foreach($roles as $role)
                                        <td class="bv-table-td text-center">
                                            <input type="checkbox"
                                                   wire:click="togglePermission({{ $role->id }}, '{{ $permKey }}')"
                                                   @checked($role->permissions->contains('name', $permKey))
                                                   class="rounded border-bv-border text-bv-accent focus:ring-bv-accent cursor-pointer">
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endscopedcan
    @endif

    {{-- Settings Tab --}}
    @if($tab === 'settings')
        @scopedcan('admin.settings')
        <form wire:submit="saveSettings" class="bv-card p-5 max-w-2xl space-y-4">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Attachment &amp; Security Policy</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="bv-label">Max Files Per Ticket</label>
                    <input wire:model="ticketMaxFiles" type="number" min="1" max="20" class="bv-input font-mono">
                </div>
                <div>
                    <label class="bv-label">Ticket Max File Size (MB)</label>
                    <input wire:model="ticketMaxMb" type="number" min="1" max="100" class="bv-input font-mono">
                </div>
                <div class="sm:col-span-2">
                    <label class="bv-label">Ticket Allowed Extensions (comma-separated)</label>
                    <input wire:model="ticketAllowedExt" type="text" class="bv-input font-mono">
                </div>
                <div>
                    <label class="bv-label">Chat Max File Size (MB)</label>
                    <input wire:model="chatMaxMb" type="number" min="1" max="100" class="bv-input font-mono">
                </div>
                <div>
                    <label class="bv-label">Session Timeout (Minutes)</label>
                    <input wire:model="sessionTimeout" type="number" min="15" max="1440" class="bv-input font-mono">
                </div>
                <div class="sm:col-span-2">
                    <label class="bv-label">Chat Allowed Extensions (comma-separated)</label>
                    <input wire:model="chatAllowedExt" type="text" class="bv-input font-mono">
                </div>
            </div>
            <button type="submit" class="bv-btn-primary">Save Settings</button>
        </form>
        @endscopedcan
    @endif

    {{-- Audit Logs Tab --}}
    @if($tab === 'audit')
        @scopedcan('audit.view')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="bv-card overflow-hidden">
                <div class="px-4 py-3 border-b border-bv-border">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Immutable System Audit Log</h2>
                </div>
                <div class="overflow-x-auto max-h-[60vh]">
                    <table class="w-full">
                        <thead>
                            <tr>
                                <th class="bv-table-th">Actor</th>
                                <th class="bv-table-th">Action</th>
                                <th class="bv-table-th">IP</th>
                                <th class="bv-table-th">When</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($auditLogs as $log)
                                <tr>
                                    <td class="bv-table-td font-medium">{{ $log->actor?->name ?? 'System' }}</td>
                                    <td class="bv-table-td font-mono text-[11px] text-bv-accent">{{ $log->action }}</td>
                                    <td class="bv-table-td font-mono text-[11px] text-bv-subtle">{{ $log->ip_address }}</td>
                                    <td class="bv-table-td text-bv-subtle">{{ $log->created_at->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bv-card overflow-hidden">
                <div class="px-4 py-3 border-b border-bv-border">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Login Audit History</h2>
                </div>
                <div class="overflow-x-auto max-h-[60vh]">
                    <table class="w-full">
                        <thead>
                            <tr>
                                <th class="bv-table-th">Email</th>
                                <th class="bv-table-th">Status</th>
                                <th class="bv-table-th">IP</th>
                                <th class="bv-table-th">When</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($loginAudits as $la)
                                <tr>
                                    <td class="bv-table-td">{{ $la->email }}</td>
                                    <td class="bv-table-td font-mono text-[11px] {{ $la->status === 'success' ? 'text-emerald-600' : 'text-rose-600' }}">{{ $la->status }}</td>
                                    <td class="bv-table-td font-mono text-[11px] text-bv-subtle">{{ $la->ip_address }}</td>
                                    <td class="bv-table-td text-bv-subtle">{{ $la->created_at->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endscopedcan
    @endif
</div>
