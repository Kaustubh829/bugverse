<div class="space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-semibold text-bv-text tracking-tight">Automation Studio</h1>
            <p class="text-xs text-bv-muted">Define WHEN / IF / THEN rules with loop protection and execution audit logs.</p>
        </div>
        <a href="{{ route('admin.index') }}" class="bv-btn-secondary">Back to Admin</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <form wire:submit="createRule" class="bv-card p-4 space-y-3 text-xs">
            <h2 class="font-semibold uppercase tracking-wider text-bv-text">New Automation Rule</h2>
            <div>
                <label class="bv-label">Rule Name *</label>
                <input wire:model="name" type="text" required placeholder="e.g. Escalate Critical Reopens" class="bv-input">
            </div>
            <div>
                <label class="bv-label">Project Scope</label>
                <select wire:model="project_id" class="bv-input">
                    <option value="">Global (All Projects)</option>
                    @foreach($projects as $p)
                        <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="bv-label">WHEN (Trigger Event)</label>
                <select wire:model="trigger_event" class="bv-input">
                    <option value="ticket_created">Ticket Created</option>
                    <option value="ticket_assigned">Ticket Assigned / Picked</option>
                    <option value="ticket_resolved">Ticket Resolved</option>
                    <option value="ticket_reopened">Ticket Reopened</option>
                    <option value="sla_breached">SLA Breached</option>
                    <option value="release_published">Release Published</option>
                </select>
            </div>
            <div>
                <label class="bv-label">IF Severity Matches (optional)</label>
                <div class="flex flex-wrap gap-2">
                    @foreach(['critical', 'high', 'medium', 'low'] as $sev)
                        <label class="flex items-center gap-1"><input type="checkbox" wire:model="condition_severities" value="{{ $sev }}" class="rounded border-bv-border"> <span class="capitalize">{{ $sev }}</span></label>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="bv-label">THEN (Action)</label>
                <select wire:model.live="action_type" class="bv-input">
                    <option value="change_priority">Change Priority (target: p0/p1/p2)</option>
                    <option value="add_tag">Add Tag (target: tag name)</option>
                    <option value="assign_developer">Assign Developer (target: user ID)</option>
                    <option value="notify_user">Notify User (target: user ID)</option>
                    <option value="escalate_manager">Escalate to Reporting Manager</option>
                </select>
            </div>
            @if($action_type !== 'escalate_manager')
                <div>
                    <label class="bv-label">Action Target Value</label>
                    @if(in_array($action_type, ['assign_developer', 'notify_user']))
                        <select wire:model="action_target" class="bv-input">
                            <option value="">Select user...</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    @else
                        <input wire:model="action_target" type="text" placeholder="e.g. p0 or Regression" class="bv-input">
                    @endif
                </div>
            @endif
            <button type="submit" class="bv-btn-primary w-full">Save Automation Rule</button>
        </form>

        <div class="lg:col-span-2 space-y-4">
            <div class="bv-card overflow-hidden">
                <div class="px-4 py-3 border-b border-bv-border">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Configured Rules ({{ $rules->count() }})</h2>
                </div>
                <div class="divide-y divide-bv-border/60">
                    @forelse($rules as $r)
                        <div class="px-4 py-3 space-y-2 text-xs">
                            <div class="flex items-center justify-between gap-3">
                                <p class="font-semibold text-bv-text">{{ $r->name }}</p>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button wire:click="dryRun({{ $r->id }})" class="bv-btn-secondary py-0.5 px-2 text-[11px]">Dry Run</button>
                                    <button wire:click="duplicateRule({{ $r->id }})" class="bv-btn-secondary py-0.5 px-2 text-[11px]">Duplicate</button>
                                    <button wire:click="toggleRule({{ $r->id }})" class="px-2 py-0.5 rounded text-[11px] {{ $r->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-zinc-100 text-zinc-600' }}">
                                        {{ $r->is_active ? 'Active' : 'Paused' }}
                                    </button>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                <span class="px-2 py-0.5 rounded bg-bv-elevated border border-bv-border font-mono">WHEN: {{ $r->trigger_event }}</span>
                                <span class="text-bv-subtle">&rarr;</span>
                                <span class="px-2 py-0.5 rounded bg-bv-elevated border border-bv-border">IF: {{ !empty($r->conditions['severities']) ? implode(',', $r->conditions['severities']) : 'All severities' }} ({{ $r->project?->code ?? 'Global' }})</span>
                                <span class="text-bv-subtle">&rarr;</span>
                                <span class="px-2 py-0.5 rounded bg-bv-accent-soft text-bv-accent font-medium">THEN: {{ collect($r->actions)->pluck('type')->join(', ') }}</span>
                                <span class="text-bv-subtle">&rarr;</span>
                                <span class="text-bv-muted font-mono">Ran {{ $r->execution_count }}&times;</span>
                            </div>
                        </div>
                    @empty
                        <p class="px-4 py-6 text-center text-xs text-bv-subtle">No automation rules configured yet.</p>
                    @endforelse
                </div>
            </div>

            @if($dryRunResult)
                <div class="bv-card p-4 border-bv-accent/60 space-y-2 text-xs">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-bv-text">Dry-Run Preview: {{ $dryRunResult['rule_name'] }} ({{ $dryRunResult['count'] }} matching active ticket(s), 0 modified)</h3>
                        <button wire:click="$set('dryRunResult', null)" class="text-bv-subtle hover:text-bv-text">&times;</button>
                    </div>
                    @forelse($dryRunResult['tickets'] as $line)
                        <p class="font-mono text-[11px] text-bv-muted">{{ $line }}</p>
                    @empty
                        <p class="text-bv-subtle">No active tickets currently match this rule's conditions.</p>
                    @endforelse
                </div>
            @endif

            <div class="bv-card overflow-hidden">
                <div class="px-4 py-3 border-b border-bv-border">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Execution History &amp; Logs</h2>
                </div>
                <table class="w-full">
                    <thead>
                        <tr>
                            <th class="bv-table-th">Rule</th>
                            <th class="bv-table-th">Ticket</th>
                            <th class="bv-table-th">Status</th>
                            <th class="bv-table-th">When</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr>
                                <td class="bv-table-td font-medium">{{ $log->rule?->name }}</td>
                                <td class="bv-table-td font-mono text-bv-accent">{{ $log->ticket?->ticket_no ?? '—' }}</td>
                                <td class="bv-table-td font-mono text-[11px] {{ $log->status === 'success' ? 'text-emerald-600' : 'text-rose-600' }}">{{ $log->status }}</td>
                                <td class="bv-table-td text-bv-subtle">{{ $log->executed_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="bv-table-td text-center py-6 text-bv-subtle">No automation executions yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
