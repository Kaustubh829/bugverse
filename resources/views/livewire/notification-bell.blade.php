<div x-data="{ open: false }" class="relative" wire:poll.20s>
    <button @click="open = !open" type="button"
            class="relative p-1.5 rounded-md text-bv-muted hover:text-bv-text hover:bg-bv-elevated transition-colors"
            title="Notifications">
        <i data-lucide="bell" class="w-4 h-4"></i>
        @if($unreadCount > 0)
            <span class="absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 rounded-full bg-bv-accent text-white text-[10px] font-semibold flex items-center justify-center">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    <div x-show="open" x-cloak @click.outside="open = false"
         class="absolute right-0 mt-2 w-80 bg-bv-surface border border-bv-border rounded-lg shadow-bv-md z-40 overflow-hidden">
        <div class="flex items-center justify-between px-3 py-2 border-b border-bv-border">
            <span class="text-xs font-semibold text-bv-text">Notifications</span>
            @if($unreadCount > 0)
                <button wire:click="markAllRead" class="text-[11px] text-bv-accent hover:underline">Mark all read</button>
            @endif
        </div>
        <div class="max-h-72 overflow-y-auto divide-y divide-bv-border/60">
            @forelse($recent as $n)
                <a href="{{ $n->data['url'] ?? route('notifications.index') }}"
                   wire:click="markAsRead('{{ $n->id }}')"
                   class="block px-3 py-2.5 hover:bg-bv-elevated/70 transition-colors {{ $n->read_at ? 'opacity-70' : 'bg-bv-accent-soft/40' }}">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-medium text-bv-text leading-snug">{{ $n->data['title'] ?? 'Notification' }}</p>
                        @if(!$n->read_at)
                            <span class="w-1.5 h-1.5 rounded-full bg-bv-accent shrink-0 mt-1"></span>
                        @endif
                    </div>
                    <p class="text-[11px] text-bv-muted mt-0.5 line-clamp-2">{{ $n->data['message'] ?? '' }}</p>
                    <span class="text-[10px] text-bv-subtle mt-1 block">{{ $n->created_at->diffForHumans() }}</span>
                </a>
            @empty
                <div class="px-3 py-6 text-center text-xs text-bv-subtle">No notifications yet.</div>
            @endforelse
        </div>
        <a href="{{ route('notifications.index') }}" class="block text-center py-2 text-[11px] font-medium text-bv-accent border-t border-bv-border hover:bg-bv-elevated">
            View all notifications
        </a>
    </div>
</div>
