<div class="max-w-5xl space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-bv-accent-soft text-bv-accent">{{ $release->project->code }} {{ $release->version }}</span>
                <span class="text-[11px] px-2 py-0.5 rounded {{ $release->status === 'published' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-zinc-100 text-zinc-700' }}">
                    {{ ucfirst($release->status) }} (Rev {{ $release->revision_number }})
                </span>
            </div>
            <h1 class="text-lg font-semibold text-bv-text">{{ $release->title }}</h1>
            <p class="text-xs text-bv-muted">By {{ $release->developer?->name }} &middot; Build {{ $release->build_number ?? '—' }} &middot; {{ $release->published_at?->format('M d, Y H:i') ?? 'Unpublished' }}</p>
        </div>

        <div class="flex items-center gap-2">
            @scopedcan('ticket.create', $release->project_id)
                <a href="{{ route('tickets.create', ['release_id' => $release->id]) }}" class="bv-btn-primary">
                    <i data-lucide="bug" class="w-3.5 h-3.5"></i> Raise Ticket from Release
                </a>
            @endscopedcan
            @scopedcan('release.edit', $release->project_id)
                <button wire:click="$toggle('editing')" class="bv-btn-secondary">Edit</button>
            @endscopedcan
            @if($release->status === 'draft')
                @scopedcan('release.publish', $release->project_id)
                    <button wire:click="publish" class="bv-btn-primary bg-emerald-600 hover:bg-emerald-700">Publish</button>
                @endscopedcan
            @endif
        </div>
    </div>

    @if($editing)
        <form wire:submit="saveEdit" class="bv-card p-5 space-y-3">
            <div>
                <label class="bv-label">Title</label>
                <input wire:model="title" type="text" class="bv-input">
            </div>
            <div>
                <label class="bv-label">Change Log</label>
                <textarea wire:model="change_log" rows="4" class="bv-input"></textarea>
            </div>
            <div>
                <label class="bv-label">QA Test Guide</label>
                <textarea wire:model="test_guide" rows="4" class="bv-input"></textarea>
            </div>
            <div>
                <label class="bv-label">Revision Summary</label>
                <input wire:model="change_summary" type="text" placeholder="What changed in this revision?" class="bv-input">
            </div>
            <button type="submit" class="bv-btn-primary">Save Revision</button>
        </form>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 space-y-4">
            <div class="bv-card p-5 space-y-4">
                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-subtle mb-2">Change Log</h2>
                    <div class="prose prose-sm dark:prose-invert max-w-none text-xs">{!! $release->change_log !!}</div>
                </div>
                <div class="pt-4 border-t border-bv-border">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-subtle mb-2">QA Test Guide</h2>
                    <div class="prose prose-sm dark:prose-invert max-w-none text-xs">{!! $release->test_guide !!}</div>
                </div>
                @if($release->test_data || $release->expected_results || $release->known_limitations)
                    <div class="pt-4 border-t border-bv-border grid grid-cols-1 gap-3 text-xs">
                        @if($release->test_data)
                            <div><strong class="text-bv-text">Test Data:</strong> <span class="text-bv-muted">{{ $release->test_data }}</span></div>
                        @endif
                        @if($release->expected_results)
                            <div><strong class="text-bv-text">Expected Results:</strong> <span class="text-bv-muted">{{ $release->expected_results }}</span></div>
                        @endif
                        @if($release->known_limitations)
                            <div><strong class="text-bv-text">Known Limitations:</strong> <span class="text-bv-muted">{{ $release->known_limitations }}</span></div>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Tickets Raised Against This Release --}}
            <div class="bv-card overflow-hidden">
                <div class="px-4 py-3 border-b border-bv-border">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Bugs Raised Against {{ $release->version }} ({{ $release->raisedTickets->count() }})</h2>
                </div>
                <div class="divide-y divide-bv-border/60">
                    @forelse($release->raisedTickets as $t)
                        <a href="{{ route('tickets.show', $t) }}" class="flex items-center justify-between px-4 py-2.5 hover:bg-bv-elevated/50 text-xs">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="font-mono font-semibold text-bv-accent">{{ $t->ticket_no }}</span>
                                <span class="truncate text-bv-text">{{ $t->title }}</span>
                            </div>
                            <x-status-badge :status="$t->status" />
                        </a>
                    @empty
                        <p class="px-4 py-6 text-center text-xs text-bv-subtle">No bugs raised against this release yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Revision History --}}
        <div class="space-y-4">
            <div class="bv-card p-4 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-subtle">Revision History</h2>
                <div class="space-y-2.5 text-xs">
                    @foreach($release->revisions as $rev)
                        <div class="pb-2 border-b border-bv-border/60 last:border-0">
                            <div class="flex items-center justify-between">
                                <span class="font-mono font-semibold text-bv-accent">Rev #{{ $rev->revision_number }}</span>
                                <span class="text-[10px] text-bv-subtle">{{ $rev->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-bv-text mt-0.5">{{ $rev->change_summary }}</p>
                            <p class="text-[10px] text-bv-subtle">by {{ $rev->editor?->name }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
