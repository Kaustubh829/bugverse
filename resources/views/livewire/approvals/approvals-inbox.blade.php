<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-bv-text tracking-tight">Approvals Inbox</h1>
            <p class="text-xs text-bv-muted">Review versioned workflow gates, SLA deadlines, and leave delegations.</p>
        </div>
        @scopedcan('approval.delegate')
            <button wire:click="$toggle('showDelegateForm')" class="bv-btn-secondary">
                <i data-lucide="user-plus" class="w-3.5 h-3.5"></i> Delegate Approvals
            </button>
        @endscopedcan
    </div>

    @if($showDelegateForm)
        <form wire:submit="saveDelegation" class="bv-card p-4 space-y-3">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Delegate Approvals (On Leave)</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="bv-label">Delegate To</label>
                    <select wire:model="delegate_id" class="bv-input">
                        <option value="">Select user...</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="bv-label">Starts At</label>
                    <input wire:model="starts_at" type="datetime-local" class="bv-input">
                </div>
                <div>
                    <label class="bv-label">Ends At</label>
                    <input wire:model="ends_at" type="datetime-local" class="bv-input">
                </div>
            </div>
            <button type="submit" class="bv-btn-primary">Activate Delegation</button>
        </form>
    @endif

    @if($delegations->isNotEmpty())
        <div class="bv-card p-3 flex flex-wrap items-center gap-3 text-xs">
            <span class="font-medium text-bv-muted">Active Delegations:</span>
            @foreach($delegations as $d)
                <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded bg-bv-elevated border border-bv-border">
                    {{ $d->delegate?->name }} ({{ $d->starts_at->format('M d') }}–{{ $d->ends_at->format('M d') }})
                    <button wire:click="revokeDelegation({{ $d->id }})" class="text-rose-600 hover:underline">Revoke</button>
                </span>
            @endforeach
        </div>
    @endif

    <div class="border-b border-bv-border flex gap-4 text-xs">
        <button wire:click="$set('tab', 'pending')" class="pb-2 font-medium border-b-2 {{ $tab === 'pending' ? 'border-bv-accent text-bv-accent' : 'border-transparent text-bv-muted' }}">
            Pending ({{ $pending->count() }})
        </button>
        <button wire:click="$set('tab', 'history')" class="pb-2 font-medium border-b-2 {{ $tab === 'history' ? 'border-bv-accent text-bv-accent' : 'border-transparent text-bv-muted' }}">
            Decision History
        </button>
    </div>

    @if($tab === 'pending')
        <div class="space-y-3">
            @forelse($pending as $req)
                <div class="bv-card p-4 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('tickets.show', $req->ticket) }}" class="font-mono text-xs font-semibold text-bv-accent hover:underline">{{ $req->ticket->ticket_no }}</a>
                                <x-severity-badge :severity="$req->ticket->severity" />
                                <span class="text-[11px] px-2 py-0.5 rounded bg-bv-elevated text-bv-muted">
                                    {{ $req->workflowVersion->workflow->name }} (v{{ $req->workflowVersion->version }})
                                </span>
                            </div>
                            <h3 class="text-sm font-semibold text-bv-text mt-1">{{ $req->ticket->title }}</h3>
                            <p class="text-[11px] text-bv-subtle mt-0.5">
                                Step: <strong class="text-bv-text">{{ $req->currentStep?->step_name }}</strong> &middot;
                                Raised by {{ $req->ticket->raiser?->name }} &middot;
                                SLA Due: <span class="font-mono">{{ $req->due_at?->diffForHumans() ?? '—' }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-2 items-stretch sm:items-center pt-2 border-t border-bv-border">
                        <input wire:model="comments.{{ $req->id }}" type="text" placeholder="Comment (mandatory for Reject)..." class="bv-input flex-1">
                        <div class="flex items-center gap-2 shrink-0">
                            <button wire:click="act({{ $req->id }}, 'approved')" class="bv-btn-primary bg-emerald-600 hover:bg-emerald-700">Approve</button>
                            <button wire:click="act({{ $req->id }}, 'sent_back')" class="bv-btn-secondary">Send Back</button>
                            <button wire:click="act({{ $req->id }}, 'rejected')" class="bv-btn-danger">Reject</button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="bv-card">
                    <x-empty-state icon="check-square" title="Inbox clear" description="No approval requests are currently awaiting your decision." />
                </div>
            @endforelse
        </div>
    @else
        <div class="bv-card overflow-hidden">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="bv-table-th">Ticket</th>
                        <th class="bv-table-th">Workflow</th>
                        <th class="bv-table-th">Outcome</th>
                        <th class="bv-table-th">Completed</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($history as $h)
                        <tr>
                            <td class="bv-table-td font-mono text-bv-accent"><a href="{{ route('tickets.show', $h->ticket) }}">{{ $h->ticket?->ticket_no }}</a></td>
                            <td class="bv-table-td">{{ $h->workflowVersion?->workflow?->name }} (v{{ $h->workflowVersion?->version }})</td>
                            <td class="bv-table-td capitalize font-medium">{{ str_replace('_', ' ', $h->status) }}</td>
                            <td class="bv-table-td text-bv-subtle">{{ $h->completed_at?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="bv-table-td text-center py-8 text-bv-subtle">No completed approvals yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
