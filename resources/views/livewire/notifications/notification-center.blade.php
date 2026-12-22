<div class="max-w-4xl space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-bv-text tracking-tight">Activity &amp; Notification Center</h1>
            <p class="text-xs text-bv-muted">Consolidated feed for required actions, mentions, assignments, approvals, and releases.</p>
        </div>
        <div class="flex items-center gap-2">
            <label class="inline-flex items-center gap-1.5 text-xs text-bv-muted cursor-pointer">
                <input type="checkbox" wire:model.live="onlyUnread" class="rounded border-bv-border"> Unread ({{ $unreadTotal }})
            </label>
            <button wire:click="markAllRead" class="bv-btn-secondary">Mark All Read</button>
            <a href="{{ route('settings.index') }}" class="bv-btn-secondary">Preferences</a>
        </div>
    </div>

    <div class="border-b border-bv-border flex flex-wrap gap-3 text-xs">
        @foreach([
            'all' => 'All',
            'requires_action' => 'Requires Action',
            'mentions' => 'Mentions',
            'assignments' => 'Assignments',
            'approvals' => 'Approvals',
            'releases' => 'Releases',
            'discussions' => 'Discussions',
            'system' => 'Status & System',
        ] as $cKey => $cLbl)
            <button wire:click="$set('category', '{{ $cKey }}')"
                    class="pb-2 font-medium border-b-2 transition-colors {{ $category === $cKey ? 'border-bv-accent text-bv-accent' : 'border-transparent text-bv-muted hover:text-bv-text' }}">
                {{ $cLbl }}
            </button>
        @endforeach
    </div>

    <div class="bv-card divide-y divide-bv-border/60 overflow-hidden">
        @forelse($notifications as $n)
            <div class="p-3.5 flex items-start justify-between gap-3 {{ $n->read_at ? 'opacity-75' : 'bg-bv-accent-soft/30' }}">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="px-1.5 py-0.5 rounded bg-bv-elevated border border-bv-border font-mono text-[10px] text-bv-subtle">{{ $n->data['event_key'] ?? 'event' }}</span>
                        <a href="{{ $n->data['url'] ?? '#' }}" wire:click="markRead('{{ $n->id }}')" class="text-xs font-semibold text-bv-text hover:text-bv-accent">
                            {{ $n->data['title'] ?? 'Notification' }}
                        </a>
                    </div>
                    <p class="text-xs text-bv-muted mt-1">{{ $n->data['message'] ?? '' }}</p>
                    <span class="text-[10px] text-bv-subtle mt-1 block">{{ $n->created_at->diffForHumans() }}</span>
                </div>
                @if(!$n->read_at)
                    <button wire:click="markRead('{{ $n->id }}')" class="text-[11px] text-bv-accent hover:underline shrink-0">Mark read</button>
                @endif
            </div>
        @empty
            <x-empty-state icon="bell" title="No activity in this category" description="You're all caught up." />
        @endforelse
    </div>

    {{ $notifications->links() }}
</div>
