<div x-data="{
        open: false,
        activeIndex: -1,
        move(delta) {
            const items = this.$el.querySelectorAll('[data-cmd-item]');
            if (!items.length) return;
            this.activeIndex = (this.activeIndex + delta + items.length) % items.length;
            items[this.activeIndex]?.scrollIntoView({ block: 'nearest' });
        },
        activate() {
            const items = this.$el.querySelectorAll('[data-cmd-item]');
            if (this.activeIndex >= 0 && items[this.activeIndex]) {
                items[this.activeIndex].click();
            }
        }
     }"
     @keydown.window.ctrl.k.prevent="open = !open; activeIndex = -1; $nextTick(() => $refs.cmdInput?.focus())"
     @keydown.window.meta.k.prevent="open = !open; activeIndex = -1; $nextTick(() => $refs.cmdInput?.focus())"
     @open-command-palette.window="open = true; activeIndex = -1; $nextTick(() => $refs.cmdInput?.focus())"
     @keydown.escape.window="open = false">
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-start justify-center pt-16 px-4 bg-black/50 backdrop-blur-[1px]">
        <div @click.outside="open = false"
             @keydown.down.prevent="move(1)"
             @keydown.up.prevent="move(-1)"
             @keydown.enter.prevent="activate()"
             class="w-full max-w-2xl bg-bv-surface border border-bv-border rounded-xl shadow-bv-md overflow-hidden">
            <div class="flex items-center gap-2.5 px-3.5 py-2.5 border-b border-bv-border">
                <i data-lucide="search" class="w-4 h-4 text-bv-subtle"></i>
                <input x-ref="cmdInput"
                       wire:model.live.debounce.150ms="query"
                       type="text"
                       placeholder="Search #BVX-101, status:open severity:critical, assignee:me, releases, groups..."
                       class="w-full bg-transparent border-0 text-sm text-bv-text placeholder:text-bv-subtle focus:ring-0 p-0">
                <kbd class="px-1.5 py-0.5 text-[10px] font-mono text-bv-subtle bg-bv-elevated border border-bv-border rounded">ESC</kbd>
            </div>

            <div class="max-h-96 overflow-y-auto p-2 space-y-3 text-xs">
                @if(strlen(trim($query)) < 2 && $recentSearches->isNotEmpty())
                    <div>
                        <div class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-bv-subtle">Recent Searches</div>
                        <div class="flex flex-wrap gap-1.5 px-2">
                            @foreach($recentSearches as $rs)
                                <button type="button" wire:click="$set('query', '{{ addslashes($rs) }}')" class="px-2 py-0.5 rounded bg-bv-elevated border border-bv-border text-[11px] hover:text-bv-accent">{{ $rs }}</button>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($tickets->isNotEmpty())
                    <div>
                        <div class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-bv-subtle">Tickets</div>
                        @foreach($tickets as $t)
                            <a data-cmd-item href="{{ route('tickets.show', $t) }}" @click="$wire.recordSearch('{{ addslashes($query) }}'); open = false"
                               class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-md hover:bg-bv-elevated transition-colors">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="font-mono text-[11px] font-semibold text-bv-accent shrink-0">{{ $t->ticket_no }}</span>
                                    <span class="truncate text-bv-text">{{ $t->title }}</span>
                                </div>
                                <x-status-badge :status="$t->status" class="shrink-0 whitespace-nowrap" />
                            </a>
                        @endforeach
                    </div>
                @endif

                @if($projects->isNotEmpty())
                    <div>
                        <div class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-bv-subtle">Projects</div>
                        @foreach($projects as $p)
                            <a data-cmd-item href="{{ route('projects.show', $p) }}" @click="open = false"
                               class="flex items-center justify-between px-2.5 py-2 rounded-md hover:bg-bv-elevated">
                                <span class="text-bv-text font-medium">{{ $p->name }}</span>
                                <span class="font-mono text-[11px] text-bv-subtle">{{ $p->code }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if($releases->isNotEmpty())
                    <div>
                        <div class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-bv-subtle">Releases</div>
                        @foreach($releases as $r)
                            <a data-cmd-item href="{{ route('releases.show', $r) }}" @click="open = false"
                               class="flex items-center justify-between px-2.5 py-2 rounded-md hover:bg-bv-elevated">
                                <span class="text-bv-text">{{ $r->title }}</span>
                                <span class="font-mono text-[11px] text-bv-accent">{{ $r->project?->code }} {{ $r->version }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if($groups->isNotEmpty())
                    <div>
                        <div class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-bv-subtle">Discussion Groups</div>
                        @foreach($groups as $g)
                            <a data-cmd-item href="{{ route('discussions.index', ['group' => $g->id]) }}" @click="open = false"
                               class="flex items-center justify-between px-2.5 py-2 rounded-md hover:bg-bv-elevated">
                                <span class="text-bv-text">{{ $g->name }}</span>
                                <span class="text-[11px] text-bv-subtle">Chat</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if($testCases->isNotEmpty())
                    <div>
                        <div class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-bv-subtle">Release Test Cases</div>
                        @foreach($testCases as $tc)
                            <a data-cmd-item href="{{ route('releases.show', $tc->release_id) }}" @click="open = false"
                               class="flex items-center justify-between px-2.5 py-2 rounded-md hover:bg-bv-elevated">
                                <span class="text-bv-text truncate">{{ $tc->title }}</span>
                                <span class="font-mono text-[11px] text-bv-subtle">{{ $tc->release?->version }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                <div>
                    <div class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-bv-subtle">Quick Navigation</div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-1">
                        <a data-cmd-item href="{{ route('overview') }}" @click="open = false" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md hover:bg-bv-elevated text-bv-text">Overview</a>
                        <a data-cmd-item href="{{ route('workspace') }}" @click="open = false" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md hover:bg-bv-elevated text-bv-text">My Workspace</a>
                        <a data-cmd-item href="{{ route('tickets.index') }}" @click="open = false" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md hover:bg-bv-elevated text-bv-text">All Tickets</a>
                        <a data-cmd-item href="{{ route('tickets.kanban') }}" @click="open = false" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md hover:bg-bv-elevated text-bv-text">Kanban Board</a>
                        <a data-cmd-item href="{{ route('settings.index') }}" @click="open = false" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md hover:bg-bv-elevated text-bv-text">Settings</a>
                        @scopedcan('ticket.create')
                        <a data-cmd-item href="{{ route('tickets.create') }}" @click="open = false" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md hover:bg-bv-elevated text-bv-accent font-medium">+ Raise Ticket</a>
                        @endscopedcan
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
