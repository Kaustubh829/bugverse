<div class="max-w-3xl space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-semibold text-bv-text tracking-tight">Notifications</h1>
            <p class="text-xs text-bv-muted">Real-time alerts for ticket transitions, approvals, releases, and mentions.</p>
        </div>
        <div class="flex items-center gap-2">
            <select wire:model.live="filter" class="bv-input w-32 text-xs">
                <option value="all">All</option>
                <option value="unread">Unread only</option>
            </select>
            <button wire:click="markAllRead" class="bv-btn-secondary">Mark All Read</button>
        </div>
    </div>

    <div class="bv-card divide-y divide-bv-border/60 overflow-hidden">
        @forelse($notifications as $n)
            <div class="p-3.5 flex items-start justify-between gap-3 {{ $n->read_at ? 'opacity-75' : 'bg-bv-accent-soft/30' }}">
                <div class="min-w-0">
                    <a href="{{ $n->data['url'] ?? '#' }}" wire:click="markRead('{{ $n->id }}')" class="text-xs font-semibold text-bv-text hover:text-bv-accent">
                        {{ $n->data['title'] ?? 'Notification' }}
                    </a>
                    <p class="text-xs text-bv-muted mt-0.5">{{ $n->data['message'] ?? '' }}</p>
                    <span class="text-[10px] text-bv-subtle mt-1 block">{{ $n->created_at->diffForHumans() }}</span>
                </div>
                @if(!$n->read_at)
                    <button wire:click="markRead('{{ $n->id }}')" class="text-[11px] text-bv-accent hover:underline shrink-0">Mark read</button>
                @endif
            </div>
        @empty
            <x-empty-state icon="bell" title="No notifications" description="You're all caught up." />
        @endforelse
    </div>

    {{ $notifications->links() }}
</div>
