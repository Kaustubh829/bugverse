<div class="space-y-6">
    <div>
        <h1 class="text-lg font-semibold text-bv-text tracking-tight">My Workspace</h1>
        <p class="text-xs text-bv-muted">Your assigned bugs, reverification queue, and pending approvals.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        {{-- Assigned to Me --}}
        <div class="bv-card overflow-hidden">
            <div class="px-4 py-3 border-b border-bv-border flex items-center justify-between">
                <h2 class="text-xs font-semibold text-bv-text uppercase tracking-wider">Assigned to Me ({{ $assignedToMe->count() }})</h2>
                <a href="{{ route('tickets.mine') }}" class="text-[11px] text-bv-accent hover:underline">View all</a>
            </div>
            <div class="divide-y divide-bv-border/60">
                @forelse($assignedToMe as $t)
                    <a href="{{ route('tickets.show', $t) }}" class="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-bv-elevated/50">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-[11px] font-semibold text-bv-accent">{{ $t->ticket_no }}</span>
                                <x-severity-badge :severity="$t->severity" />
                            </div>
                            <p class="text-xs font-medium text-bv-text truncate mt-0.5">{{ $t->title }}</p>
                        </div>
                        <x-status-badge :status="$t->status" />
                    </a>
                @empty
                    <p class="px-4 py-6 text-center text-xs text-bv-subtle">No active tickets assigned to you.</p>
                @endforelse
            </div>
        </div>

        {{-- Awaiting My Reverification --}}
        <div class="bv-card overflow-hidden">
            <div class="px-4 py-3 border-b border-bv-border flex items-center justify-between">
                <h2 class="text-xs font-semibold text-bv-text uppercase tracking-wider">Awaiting My Reverification ({{ $reverificationQueue->count() }})</h2>
            </div>
            <div class="divide-y divide-bv-border/60">
                @forelse($reverificationQueue as $t)
                    <a href="{{ route('tickets.show', $t) }}" class="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-bv-elevated/50">
                        <div class="min-w-0">
                            <span class="font-mono text-[11px] font-semibold text-bv-accent">{{ $t->ticket_no }}</span>
                            <p class="text-xs font-medium text-bv-text truncate">{{ $t->title }}</p>
                        </div>
                        <span class="text-[11px] text-cyan-600 font-medium shrink-0">Verify Fix &rarr;</span>
                    </a>
                @empty
                    <p class="px-4 py-6 text-center text-xs text-bv-subtle">No fixes waiting for your verification.</p>
                @endforelse
            </div>
        </div>

        {{-- Pending Approvals --}}
        <div class="bv-card overflow-hidden">
            <div class="px-4 py-3 border-b border-bv-border flex items-center justify-between">
                <h2 class="text-xs font-semibold text-bv-text uppercase tracking-wider">Pending My Approval ({{ $pendingApprovals->count() }})</h2>
                @scopedcan('approval.view')
                    <a href="{{ route('approvals.index') }}" class="text-[11px] text-bv-accent hover:underline">Open Inbox</a>
                @endscopedcan
            </div>
            <div class="divide-y divide-bv-border/60">
                @forelse($pendingApprovals as $req)
                    <a href="{{ route('approvals.index') }}" class="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-bv-elevated/50">
                        <div class="min-w-0">
                            <span class="font-mono text-[11px] font-semibold text-bv-accent">{{ $req->ticket->ticket_no }}</span>
                            <p class="text-xs font-medium text-bv-text truncate">{{ $req->ticket->title }}</p>
                            <span class="text-[10px] text-bv-subtle">Step: {{ $req->currentStep?->step_name }}</span>
                        </div>
                        <span class="text-[11px] text-amber-600 font-medium shrink-0">Review &rarr;</span>
                    </a>
                @empty
                    <p class="px-4 py-6 text-center text-xs text-bv-subtle">No pending approvals assigned to you.</p>
                @endforelse
            </div>
        </div>

        {{-- Raised by Me --}}
        <div class="bv-card overflow-hidden">
            <div class="px-4 py-3 border-b border-bv-border">
                <h2 class="text-xs font-semibold text-bv-text uppercase tracking-wider">Active Tickets Raised by Me</h2>
            </div>
            <div class="divide-y divide-bv-border/60">
                @forelse($raisedByMe as $t)
                    <a href="{{ route('tickets.show', $t) }}" class="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-bv-elevated/50">
                        <div class="min-w-0">
                            <span class="font-mono text-[11px] font-semibold text-bv-accent">{{ $t->ticket_no }}</span>
                            <p class="text-xs font-medium text-bv-text truncate">{{ $t->title }}</p>
                        </div>
                        <x-status-badge :status="$t->status" />
                    </a>
                @empty
                    <p class="px-4 py-6 text-center text-xs text-bv-subtle">No active tickets raised by you.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
