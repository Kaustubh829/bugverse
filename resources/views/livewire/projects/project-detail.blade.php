<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-bv-accent-soft text-bv-accent">{{ $project->code }}</span>
                <h1 class="text-lg font-semibold text-bv-text">{{ $project->name }}</h1>
            </div>
            <p class="text-xs text-bv-muted mt-0.5">{{ $project->description }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('tickets.index', ['project' => $project->id]) }}" class="bv-btn-secondary">View Tickets</a>
            @scopedcan('ticket.create', $project)
                <a href="{{ route('tickets.create', ['project_id' => $project->id]) }}" class="bv-btn-primary">Raise Ticket</a>
            @endscopedcan
        </div>
    </div>

    {{-- Tabs --}}
    <div class="border-b border-bv-border flex gap-4 text-xs">
        <button wire:click="$set('tab', 'members')" class="pb-2 font-medium border-b-2 transition-colors {{ $tab === 'members' ? 'border-bv-accent text-bv-accent' : 'border-transparent text-bv-muted hover:text-bv-text' }}">
            Team &amp; Scoped Roles
        </button>
        <button wire:click="$set('tab', 'modules')" class="pb-2 font-medium border-b-2 transition-colors {{ $tab === 'modules' ? 'border-bv-accent text-bv-accent' : 'border-transparent text-bv-muted hover:text-bv-text' }}">
            Modules &amp; Environments
        </button>
        <button wire:click="$set('tab', 'fields')" class="pb-2 font-medium border-b-2 transition-colors {{ $tab === 'fields' ? 'border-bv-accent text-bv-accent' : 'border-transparent text-bv-muted hover:text-bv-text' }}">
            Custom Fields, Tags &amp; Templates
        </button>
        @scopedcan('project.edit', $project)
        <button wire:click="$set('tab', 'settings')" class="pb-2 font-medium border-b-2 transition-colors {{ $tab === 'settings' ? 'border-bv-accent text-bv-accent' : 'border-transparent text-bv-muted hover:text-bv-text' }}">
            Project Settings
        </button>
        @endscopedcan
    </div>

    @if($tab === 'members')
        <div class="bv-card p-4 space-y-4">
            @scopedcan('project.manage_members', $project)
                <form wire:submit="addMember" class="flex flex-col sm:flex-row gap-2 items-end pb-4 border-b border-bv-border">
                    <div class="flex-1 w-full">
                        <label class="bv-label">User</label>
                        <select wire:model="newMemberUserId" class="bv-input">
                            <option value="">Select user...</option>
                            @foreach($allUsers as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-full sm:w-52">
                        <label class="bv-label">Project-Scoped Role</label>
                        <select wire:model="newMemberRoleId" class="bv-input">
                            <option value="">Select role...</option>
                            @foreach($roles as $r)
                                <option value="{{ $r->id }}">{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="bv-btn-primary">Assign Member</button>
                </form>
            @endscopedcan

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr>
                            <th class="bv-table-th">Member</th>
                            <th class="bv-table-th">Project Role</th>
                            <th class="bv-table-th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($members as $m)
                            <tr>
                                <td class="bv-table-td">
                                    <div class="flex items-center gap-2">
                                        <x-avatar :user="$m->user" size="xs" />
                                        <div>
                                            <p class="font-medium text-bv-text">{{ $m->user?->name }}</p>
                                            <p class="text-[11px] text-bv-subtle">{{ $m->user?->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="bv-table-td">
                                    <span class="px-2 py-0.5 rounded bg-bv-elevated border border-bv-border text-[11px] font-medium">
                                        {{ $m->role?->name ?? 'Default' }}
                                    </span>
                                </td>
                                <td class="bv-table-td text-right">
                                    @scopedcan('project.manage_members', $project)
                                        <button wire:click="removeMember({{ $m->id }})" class="text-[11px] text-rose-600 hover:underline">Remove</button>
                                    @endscopedcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif($tab === 'modules')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bv-card p-4 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Modules / Components</h2>
                @scopedcan('project.manage_settings', $project)
                    <form wire:submit="addModule" class="flex gap-2">
                        <input wire:model="newModuleName" type="text" placeholder="Module name..." class="bv-input flex-1">
                        <button type="submit" class="bv-btn-primary">Add</button>
                    </form>
                @endscopedcan
                <div class="flex flex-wrap gap-1.5">
                    @foreach($modules as $mod)
                        <span class="px-2.5 py-1 rounded-md bg-bv-elevated border border-bv-border text-xs">{{ $mod->name }}</span>
                    @endforeach
                </div>
            </div>

            <div class="bv-card p-4 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Environments</h2>
                @scopedcan('project.manage_settings', $project)
                    <form wire:submit="addEnvironment" class="flex gap-2">
                        <input wire:model="newEnvName" type="text" placeholder="Environment name..." class="bv-input flex-1">
                        <button type="submit" class="bv-btn-primary">Add</button>
                    </form>
                @endscopedcan
                <div class="flex flex-wrap gap-1.5">
                    @foreach($environments as $env)
                        <span class="px-2.5 py-1 rounded-md bg-bv-elevated border border-bv-border text-xs">{{ $env->name }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    @elseif($tab === 'fields')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 text-xs">
            <div class="bv-card p-4 space-y-3">
                <h2 class="font-semibold uppercase tracking-wider text-bv-text">Custom Fields</h2>
                @scopedcan('project.manage_settings', $project)
                    <form wire:submit="addCustomField" class="space-y-2 pb-3 border-b border-bv-border">
                        <input wire:model="cfName" type="text" placeholder="Field name (e.g. Browser)" class="bv-input">
                        <select wire:model.live="cfType" class="bv-input">
                            <option value="text">Text</option>
                            <option value="number">Number</option>
                            <option value="select">Dropdown</option>
                            <option value="date">Date</option>
                        </select>
                        @if($cfType === 'select')
                            <input wire:model="cfOptions" type="text" placeholder="Options (comma-separated)" class="bv-input">
                        @endif
                        <label class="flex items-center gap-1.5"><input type="checkbox" wire:model="cfRequired" class="rounded border-bv-border"> Required</label>
                        <button type="submit" class="bv-btn-primary w-full">Add Field</button>
                    </form>
                @endscopedcan
                <div class="space-y-1.5">
                    @forelse($customFields as $cf)
                        <div class="flex justify-between px-2.5 py-1.5 rounded bg-bv-elevated border border-bv-border">
                            <span class="font-medium">{{ $cf->name }}</span>
                            <span class="font-mono text-bv-subtle">{{ $cf->field_type }}{{ $cf->is_required ? '*' : '' }}</span>
                        </div>
                    @empty
                        <p class="text-bv-subtle">No custom fields.</p>
                    @endforelse
                </div>
            </div>

            <div class="bv-card p-4 space-y-3">
                <h2 class="font-semibold uppercase tracking-wider text-bv-text">Project Tags</h2>
                @scopedcan('project.manage_settings', $project)
                    <form wire:submit="addTag" class="flex gap-2 pb-3 border-b border-bv-border">
                        <input wire:model="newTagName" type="text" placeholder="Tag name..." class="bv-input flex-1">
                        <input wire:model="newTagColor" type="color" class="w-9 h-8 rounded border border-bv-border">
                        <button type="submit" class="bv-btn-primary">Add</button>
                    </form>
                @endscopedcan
                <div class="flex flex-wrap gap-1.5">
                    @forelse($tags as $tag)
                        <span style="border-color: {{ $tag->color }}; color: {{ $tag->color }}" class="px-2 py-0.5 rounded-full border text-[11px] font-medium">{{ $tag->name }}</span>
                    @empty
                        <p class="text-bv-subtle">No tags configured.</p>
                    @endforelse
                </div>
            </div>

            <div class="bv-card p-4 space-y-3">
                <h2 class="font-semibold uppercase tracking-wider text-bv-text">Ticket Templates</h2>
                @scopedcan('project.manage_settings', $project)
                    <form wire:submit="addTemplate" class="space-y-2 pb-3 border-b border-bv-border">
                        <input wire:model="tplName" type="text" placeholder="Template name..." class="bv-input">
                        <select wire:model="tplSeverity" class="bv-input">
                            <option value="critical">Critical</option>
                            <option value="high">High</option>
                            <option value="medium">Medium</option>
                            <option value="low">Low</option>
                        </select>
                        <textarea wire:model="tplDescription" rows="2" placeholder="Default description..." class="bv-input"></textarea>
                        <button type="submit" class="bv-btn-primary w-full">Save Template</button>
                    </form>
                @endscopedcan
                <div class="space-y-1.5">
                    @forelse($templates as $tpl)
                        <div class="px-2.5 py-1.5 rounded bg-bv-elevated border border-bv-border">
                            <p class="font-medium">{{ $tpl->name }}</p>
                            <p class="text-[11px] text-bv-subtle">Default: {{ $tpl->default_severity }}</p>
                        </div>
                    @empty
                        <p class="text-bv-subtle">No templates.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @elseif($tab === 'settings')
        @scopedcan('project.edit', $project)
            <form wire:submit="saveProject" class="bv-card p-4 max-w-2xl space-y-3">
                <div>
                    <label class="bv-label">Project Name</label>
                    <input wire:model="editName" type="text" class="bv-input">
                </div>
                <div>
                    <label class="bv-label">Status</label>
                    <select wire:model="editStatus" class="bv-input">
                        <option value="active">Active</option>
                        <option value="on_hold">On Hold</option>
                        <option value="archived">Archived</option>
                    </select>
                </div>
                <div>
                    <label class="bv-label">Description</label>
                    <textarea wire:model="editDescription" rows="3" class="bv-input"></textarea>
                </div>
                <label class="flex items-center gap-2 text-xs text-bv-text">
                    <input type="checkbox" wire:model="requireReassignReason" class="rounded border-bv-border text-bv-accent">
                    <span>Require mandatory reason when reassigning tickets</span>
                </label>
                <button type="submit" class="bv-btn-primary">Save Settings</button>
            </form>
        @endscopedcan
    @endif
</div>
