<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-bv-text tracking-tight">My Workspace</h1>
            <p class="text-xs text-bv-muted">Your personalized command center — immediate attention, SLAs, approvals, and shortcuts.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @foreach($shortcuts as $idx => $sc)
                <div class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-bv-surface border border-bv-border text-xs">
                    <a href="{{ $sc['url'] }}" class="text-bv-text hover:text-bv-accent font-medium">{{ $sc['label'] }}</a>
                    <button wire:click="removeShortcut({{ $idx }})" class="text-bv-subtle hover:text-rose-600 ml-1">&times;</button>
                </div>
            @endforeach
            <button wire:click="$toggle('showAddShortcut')" class="bv-btn-secondary py-1">
                <i data-lucide="bookmark-plus" class="w-3.5 h-3.5"></i> Shortcut
            </button>
        </div>
    </div>

    @if($showAddShortcut)
        <form wire:submit="addShortcut" class="bv-card p-3 flex flex-col sm:flex-row gap-2 items-end text-xs">
            <div class="flex-1 w-full">
                <label class="bv-label">Label</label>
                <input wire:model="shortcutLabel" type="text" placeholder="e.g. Critical Open" class="bv-input">
            </div>
            <div class="flex-1 w-full">
                <label class="bv-label">Internal Path</label>
                <input wire:model="shortcutUrl" type="text" placeholder="/tickets" class="bv-input font-mono">
            </div>
            <button type="submit" class="bv-btn-primary">Save</button>
        </form>
    @endif

    {{-- Pinned Projects Strip --}}
    <div class="bv-card p-3 flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-bv-subtle">Pinned Projects:</span>
            @forelse($pinnedProjects as $pp)
                <a href="{{ route('projects.show', $pp) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-bv-accent-soft text-bv-accent font-medium">
                    <span class="font-mono font-semibold">{{ $pp->code }}</span>
                    <span>{{ $pp->name }}</span>
                </a>
            @empty
                <span class="text-bv-subtle">Pin a project from the dropdown to keep it one click away.</span>
            @endforelse
        </div>
        <div x-data="{ open: false }" class="relative">
            <button @click="open = !open" type="button" class="bv-btn-secondary py-1 text-[11px]">Pin / Unpin</button>
            <div x-show="open" x-cloak @click.outside="open = false" class="absolute right-0 mt-1 w-56 bg-bv-surface border border-bv-border rounded-lg shadow-bv-md z-30 p-1.5 space-y-1">
                @foreach($accessibleProjects as $ap)
                    <button wire:click="togglePinProject({{ $ap->id }})" class="w-full flex items-center justify-between px-2 py-1.5 rounded hover:bg-bv-elevated text-left text-xs">
                        <span class="truncate">{{ $ap->code }} — {{ $ap->name }}</span>
                        <span class="text-bv-accent">{{ in_array($ap->id, $pinnedProjectIds) ? '★' : '☆' }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Immediate Attention Banner --}}
    @if($immediateAttention->isNotEmpty())
        <div class="bv-card border-rose-300/80 dark:border-rose-800/60 overflow-hidden">
            <div class="px-4 py-2.5 bg-rose-50/70 dark:bg-rose-950/30 border-b border-rose-200 dark:border-rose-800/60 flex items-center justify-between">
                <h2 class="text-xs font-semibold text-rose-800 dark:text-rose-200 uppercase tracking-wider">Immediate Attention ({{ $immediateAttention->count() }})</h2>
            </div>
            <div class="divide-y divide-bv-border/60">
                @foreach($immediateAttention->take(5) as $t)
                    <a href="{{ route('tickets.show', $t) }}" class="flex items-center justify-between gap-3 px-4 py-2 hover:bg-bv-elevated/50 text-xs">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="font-mono font-semibold text-bv-accent">{{ $t->ticket_no }}</span>
                            <x-severity-badge :severity="$t->severity" />
                            <span class="truncate font-medium text-bv-text">{{ $t->title }}</span>
                        </div>
                        <span class="text-[11px] font-mono {{ $t->isSlaBreached() ? 'text-rose-600 font-semibold' : 'text-bv-subtle' }}">
                            {{ $t->isSlaBreached() ? 'SLA BREACHED' : $t->sla_due_at?->diffForHumans() }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        {{-- Assigned to Me --}}
        <div class="bv-card overflow-hidden">
            <div class="px-4 py-3 border-b border-bv-border flex items-center justify-between">
                <h2 class="text-xs font-semibold text-bv-text uppercase tracking-wider">Assigned to Me ({{ $assignedToMe->count() }})</h2>
                <a href="{{ route('tickets.mine') }}" class="text-[11px] text-bv-accent hover:underline">View all</a>
            </div>
            <div class="divide-y divide-bv-border/60">
                @forelse($assignedToMe->take(6) as $t)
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

        {{-- Pending Approvals with Quick Approve --}}
        <div class="bv-card overflow-hidden">
            <div class="px-4 py-3 border-b border-bv-border flex items-center justify-between">
                <h2 class="text-xs font-semibold text-bv-text uppercase tracking-wider">Pending My Approval ({{ $pendingApprovals->count() }})</h2>
                @scopedcan('approval.view')
                    <a href="{{ route('approvals.index') }}" class="text-[11px] text-bv-accent hover:underline">Open Inbox</a>
                @endscopedcan
            </div>
            <div class="divide-y divide-bv-border/60">
                @forelse($pendingApprovals as $req)
                    <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                        <a href="{{ route('approvals.index') }}" class="min-w-0 flex-1">
                            <span class="font-mono text-[11px] font-semibold text-bv-accent">{{ $req->ticket->ticket_no }}</span>
                            <p class="text-xs font-medium text-bv-text truncate">{{ $req->ticket->title }}</p>
                            <span class="text-[10px] text-bv-subtle">Step: {{ $req->currentStep?->step_name }}</span>
                        </a>
                        <button wire:click="quickApprove({{ $req->id }})" class="bv-btn-primary py-1 text-[11px] bg-emerald-600 hover:bg-emerald-700 shrink-0">Quick Approve</button>
                    </div>
                @empty
                    <p class="px-4 py-6 text-center text-xs text-bv-subtle">No pending approvals assigned to you.</p>
                @endforelse
            </div>
        </div>

        {{-- Awaiting My Reverification --}}
        <div class="bv-card overflow-hidden">
            <div class="px-4 py-3 border-b border-bv-border">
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

        {{-- Upcoming SLA Deadlines --}}
        <div class="bv-card overflow-hidden">
            <div class="px-4 py-3 border-b border-bv-border">
                <h2 class="text-xs font-semibold text-bv-text uppercase tracking-wider">Upcoming SLA Deadlines ({{ $upcomingSla->count() }})</h2>
            </div>
            <div class="divide-y divide-bv-border/60">
                @forelse($upcomingSla as $t)
                    <a href="{{ route('tickets.show', $t) }}" class="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-bv-elevated/50 text-xs">
                        <div class="min-w-0">
                            <span class="font-mono font-semibold text-bv-accent">{{ $t->ticket_no }}</span>
                            <p class="truncate text-bv-text">{{ $t->title }}</p>
                        </div>
                        <span class="font-mono text-[11px] shrink-0 {{ $t->isSlaBreached() ? 'text-rose-600 font-semibold' : 'text-bv-muted' }}">
                            {{ $t->sla_due_at->diffForHumans() }}
                        </span>
                    </a>
                @empty
                    <p class="px-4 py-6 text-center text-xs text-bv-subtle">No active SLA deadlines.</p>
                @endforelse
            </div>
        </div>

        {{-- Recently Viewed + Unread Mentions --}}
        <div class="bv-card overflow-hidden">
            <div class="px-4 py-3 border-b border-bv-border">
                <h2 class="text-xs font-semibold text-bv-text uppercase tracking-wider">Recently Viewed Tickets ({{ $recentlyViewed->count() }})</h2>
            </div>
            <div class="divide-y divide-bv-border/60">
                @forelse($recentlyViewed as $t)
                    <a href="{{ route('tickets.show', $t) }}" class="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-bv-elevated/50 text-xs">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="font-mono font-semibold text-bv-accent shrink-0 whitespace-nowrap">{{ $t->ticket_no }}</span>
                            <span class="truncate text-bv-text">{{ $t->title }}</span>
                        </div>
                        <x-status-badge :status="$t->status" />
                    </a>
                @empty
                    <p class="px-4 py-6 text-center text-xs text-bv-subtle">Tickets you open will appear here.</p>
                @endforelse
            </div>
        </div>

        {{-- Unread Mentions & New Releases --}}
        <div class="bv-card overflow-hidden">
            <div class="px-4 py-3 border-b border-bv-border">
                <h2 class="text-xs font-semibold text-bv-text uppercase tracking-wider">Unread Mentions &amp; Releases</h2>
            </div>
            <div class="divide-y divide-bv-border/60">
                @foreach($unreadMentions as $n)
                    <a href="{{ $n->data['url'] ?? route('notifications.index') }}" class="block px-4 py-2.5 hover:bg-bv-elevated/50 text-xs bg-bv-accent-soft/30">
                        <p class="font-medium text-bv-text">{{ $n->data['title'] ?? 'Mention' }}</p>
                        <p class="text-[11px] text-bv-muted truncate">{{ $n->data['message'] ?? '' }}</p>
                    </a>
                @endforeach
                @foreach($recentReleases as $rel)
                    <a href="{{ route('releases.show', $rel) }}" class="flex items-center justify-between px-4 py-2.5 hover:bg-bv-elevated/50 text-xs">
                        <div class="min-w-0">
                            <span class="font-mono text-[11px] font-semibold text-bv-accent">{{ $rel->project?->code }} {{ $rel->version }}</span>
                            <p class="truncate text-bv-text">{{ $rel->title }}</p>
                        </div>
                        <span class="text-[10px] text-bv-subtle shrink-0">{{ $rel->published_at?->diffForHumans() }}</span>
                    </a>
                @endforeach
                @if($unreadMentions->isEmpty() && $recentReleases->isEmpty())
                    <p class="px-4 py-6 text-center text-xs text-bv-subtle">No unread mentions or recent releases.</p>
                @endif
            </div>
        </div>
    </div>
</div>
