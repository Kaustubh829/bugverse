<div class="space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-semibold text-bv-text tracking-tight">Dynamic Approval Workflow Builder</h1>
            <p class="text-xs text-bv-muted">Configure versioned approval chains, conditions, modes, and SLA escalations.</p>
        </div>
        <a href="{{ route('admin.index') }}" class="bv-btn-secondary">Back to Admin</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Builder Form --}}
        <form wire:submit="saveWorkflow" class="bv-card p-4 space-y-4 lg:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">
                    {{ $editingWorkflowId ? 'Edit Workflow (Creates New Version)' : 'Create Workflow' }}
                </h2>
                @if($editingWorkflowId)
                    <button type="button" wire:click="resetForm" class="text-xs text-bv-subtle hover:text-bv-text">New Workflow</button>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="bv-label">Workflow Name *</label>
                    <input wire:model="name" type="text" required class="bv-input" placeholder="e.g. Critical Bug Sign-Off">
                </div>
                <div>
                    <label class="bv-label">Scope (Project)</label>
                    <select wire:model="project_id" class="bv-input">
                        <option value="">Global (All Projects)</option>
                        @foreach($projects as $p)
                            <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="bv-label">Trigger Event *</label>
                    <select wire:model="trigger_event" class="bv-input">
                        <option value="ticket_raised">After Ticket Raised</option>
                        <option value="critical_severity">Critical Severity Ticket</option>
                        <option value="ticket_invalid">On Invalid Mark</option>
                        <option value="ticket_resolved">After Resolve / Before Close</option>
                    </select>
                </div>
                <div>
                    <label class="bv-label">Fallback State on Rejection</label>
                    <select wire:model="fallback_status" class="bv-input">
                        <option value="draft">Draft</option>
                        <option value="open">Open</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="bv-label">Severity Conditions (optional — leave unchecked for all)</label>
                <div class="flex flex-wrap gap-3 text-xs">
                    @foreach(['critical', 'high', 'medium', 'low'] as $sev)
                        <label class="flex items-center gap-1.5">
                            <input type="checkbox" wire:model="condition_severities" value="{{ $sev }}" class="rounded border-bv-border text-bv-accent">
                            <span class="capitalize">{{ $sev }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Ordered Steps --}}
            <div class="space-y-2.5 pt-2 border-t border-bv-border">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-bv-text">Approval Steps</span>
                    <button type="button" wire:click="addStep" class="bv-btn-secondary py-1">+ Add Step</button>
                </div>

                @foreach($steps as $idx => $step)
                    <div class="p-3 rounded-md bg-bv-elevated/60 border border-bv-border space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-[11px] font-semibold text-bv-accent">Step {{ $idx + 1 }}</span>
                            @if(count($steps) > 1)
                                <button type="button" wire:click="removeStep({{ $idx }})" class="text-[11px] text-rose-600 hover:underline">Remove</button>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <div>
                                <label class="bv-label">Step Name</label>
                                <input wire:model="steps.{{ $idx }}.step_name" type="text" class="bv-input">
                            </div>
                            <div>
                                <label class="bv-label">Approver Type</label>
                                <select wire:model.live="steps.{{ $idx }}.approver_type" class="bv-input">
                                    <option value="role">Role</option>
                                    <option value="user">Specific User</option>
                                    <option value="reporting_manager">Reporting Manager</option>
                                </select>
                            </div>
                            <div>
                                <label class="bv-label">Approver Target</label>
                                @if($step['approver_type'] === 'role')
                                    <select wire:model="steps.{{ $idx }}.approver_id" class="bv-input">
                                        <option value="">Select role...</option>
                                        @foreach($roles as $r)
                                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                                        @endforeach
                                    </select>
                                @elseif($step['approver_type'] === 'user')
                                    <select wire:model="steps.{{ $idx }}.approver_id" class="bv-input">
                                        <option value="">Select user...</option>
                                        @foreach($users as $u)
                                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="text" disabled value="Raiser's Reporting Manager" class="bv-input opacity-60">
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <div>
                                <label class="bv-label">Mode</label>
                                <select wire:model="steps.{{ $idx }}.approval_mode" class="bv-input">
                                    <option value="sequential">Sequential</option>
                                    <option value="any_one_of">Any-One-Of</option>
                                    <option value="all_of">All-Of</option>
                                </select>
                            </div>
                            <div>
                                <label class="bv-label">SLA (Hours)</label>
                                <input wire:model="steps.{{ $idx }}.sla_hours" type="number" min="1" class="bv-input font-mono">
                            </div>
                            <div>
                                <label class="bv-label">Escalate To</label>
                                <select wire:model="steps.{{ $idx }}.escalate_to_user_id" class="bv-input">
                                    <option value="">Default Approvers</option>
                                    @foreach($users as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <button type="submit" class="bv-btn-primary">Save &amp; Publish Workflow Version</button>
        </form>

        {{-- Existing Workflows --}}
        <div class="space-y-3">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Configured Workflows</h2>
            @foreach($workflows as $wf)
                <div class="bv-card p-3.5 space-y-2 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold text-bv-text">{{ $wf->name }}</p>
                            <p class="text-[11px] text-bv-subtle">
                                {{ $wf->project ? $wf->project->code : 'Global' }} &middot;
                                Trigger: <span class="font-mono">{{ $wf->trigger_event }}</span> &middot;
                                v{{ $wf->current_version }}
                            </p>
                        </div>
                        <button wire:click="toggleActive({{ $wf->id }})"
                                class="px-2 py-0.5 rounded text-[10px] font-medium {{ $wf->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-zinc-100 text-zinc-600' }}">
                            {{ $wf->is_active ? 'Active' : 'Paused' }}
                        </button>
                    </div>
                    <div class="flex items-center justify-between pt-1 border-t border-bv-border">
                        <span class="text-[11px] text-bv-muted">{{ $wf->latestVersion()?->steps->count() ?? 0 }} step(s)</span>
                        <button wire:click="editWorkflow({{ $wf->id }})" class="text-bv-accent hover:underline font-medium">Edit (New Version)</button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
