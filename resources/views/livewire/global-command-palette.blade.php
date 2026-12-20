<div x-data="{ open: false }"
     @keydown.window.ctrl.k.prevent="open = !open; $nextTick(() => $refs.cmdInput?.focus())"
     @keydown.window.meta.k.prevent="open = !open; $nextTick(() => $refs.cmdInput?.focus())"
     @open-command-palette.window="open = true; $nextTick(() => $refs.cmdInput?.focus())"
     @keydown.escape.window="open = false">
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-start justify-center pt-20 px-4 bg-black/50 backdrop-blur-[1px]">
        <div @click.outside="open = false"
             class="w-full max-w-xl bg-bv-surface border border-bv-border rounded-xl shadow-bv-md overflow-hidden">
            <div class="flex items-center gap-2.5 px-3.5 py-2.5 border-b border-bv-border">
                <i data-lucide="search" class="w-4 h-4 text-bv-subtle"></i>
                <input x-ref="cmdInput"
                       wire:model.live.debounce.150ms="query"
                       type="text"
                       placeholder="Search tickets (#BVX-101), projects, or jump to a view..."
                       class="w-full bg-transparent border-0 text-sm text-bv-text placeholder:text-bv-subtle focus:ring-0 p-0">
                <kbd class="px-1.5 py-0.5 text-[10px] font-mono text-bv-subtle bg-bv-elevated border border-bv-border rounded">ESC</kbd>
            </div>

            <div class="max-h-80 overflow-y-auto p-2 space-y-3 text-xs">
                @if($tickets->isNotEmpty())
                    <div>
                        <div class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-bv-subtle">Tickets</div>
                        @foreach($tickets as $t)
                            <a href="{{ route('tickets.show', $t) }}" @click="open = false"
                               class="flex items-center justify-between px-2.5 py-2 rounded-md hover:bg-bv-elevated transition-colors">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="font-mono text-[11px] font-semibold text-bv-accent">{{ $t->ticket_no }}</span>
                                    <span class="truncate text-bv-text">{{ $t->title }}</span>
                                </div>
                                <x-status-badge :status="$t->status" />
                            </a>
                        @endforeach
                    </div>
                @endif

                @if($projects->isNotEmpty())
                    <div>
                        <div class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-bv-subtle">Projects</div>
                        @foreach($projects as $p)
                            <a href="{{ route('projects.show', $p) }}" @click="open = false"
                               class="flex items-center justify-between px-2.5 py-2 rounded-md hover:bg-bv-elevated transition-colors">
                                <span class="text-bv-text font-medium">{{ $p->name }}</span>
                                <span class="font-mono text-[11px] text-bv-subtle">{{ $p->code }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                <div>
                    <div class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-bv-subtle">Quick Navigation</div>
                    <div class="grid grid-cols-2 gap-1">
                        <a href="{{ route('overview') }}" @click="open = false" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md hover:bg-bv-elevated text-bv-text">
                            <i data-lucide="layout-dashboard" class="w-3.5 h-3.5 text-bv-subtle"></i> Overview
                        </a>
                        <a href="{{ route('tickets.index') }}" @click="open = false" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md hover:bg-bv-elevated text-bv-text">
                            <i data-lucide="ticket" class="w-3.5 h-3.5 text-bv-subtle"></i> All Tickets
                        </a>
                        <a href="{{ route('tickets.kanban') }}" @click="open = false" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md hover:bg-bv-elevated text-bv-text">
                            <i data-lucide="kanban" class="w-3.5 h-3.5 text-bv-subtle"></i> Kanban Board
                        </a>
                        @scopedcan('ticket.create')
                        <a href="{{ route('tickets.create') }}" @click="open = false" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md hover:bg-bv-elevated text-bv-accent font-medium">
                            <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i> Raise New Ticket
                        </a>
                        @endscopedcan
                        @scopedcan('approval.view')
                        <a href="{{ route('approvals.index') }}" @click="open = false" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md hover:bg-bv-elevated text-bv-text">
                            <i data-lucide="check-square" class="w-3.5 h-3.5 text-bv-subtle"></i> Approvals Inbox
                        </a>
                        @endscopedcan
                        @scopedcan('group.view')
                        <a href="{{ route('discussions.index') }}" @click="open = false" class="flex items-center gap-2 px-2.5 py-1.5 rounded-md hover:bg-bv-elevated text-bv-text">
                            <i data-lucide="message-square" class="w-3.5 h-3.5 text-bv-subtle"></i> Discussions
                        </a>
                        @endscopedcan
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
