<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-bv-text tracking-tight">{{ $onlyMine ? 'My Tickets' : 'All Tickets' }}</h1>
            <p class="text-xs text-bv-muted">Track, filter, and triage bugs across authorized projects.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('tickets.kanban') }}" class="bv-btn-secondary">
                <i data-lucide="kanban" class="w-3.5 h-3.5"></i> Kanban
            </a>
            @scopedcan('ticket.create')
                <a href="{{ route('tickets.create') }}" class="bv-btn-primary">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i> Raise Ticket
                </a>
            @endscopedcan
        </div>
    </div>

    {{-- Saved Filters Bar --}}
    @if($savedFilters->isNotEmpty() || $showSaveFilter)
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="text-bv-subtle text-[11px]">Saved:</span>
            @foreach($savedFilters as $sf)
                <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-bv-surface border border-bv-border">
                    <button wire:click="applySavedFilter({{ $sf->id }})" class="hover:text-bv-accent font-medium">{{ $sf->name }}</button>
                    <button wire:click="deleteSavedFilter({{ $sf->id }})" class="text-bv-subtle hover:text-rose-600 ml-1">&times;</button>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Filter Toolbar --}}
    <div class="bv-card p-3 space-y-2.5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2">
            <input wire:model.live.debounce.250ms="search" type="text" placeholder="Search #ID or title..." class="bv-input lg:col-span-2">

            <select wire:model.live="projectId" class="bv-input">
                <option value="">All Projects</option>
                @foreach($projects as $p)
                    <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                @endforeach
            </select>

            <select wire:model.live="status" class="bv-input">
                <option value="">All Statuses</option>
                @foreach(\App\Models\Ticket::STATUS_LABELS as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>

            <select wire:model.live="severity" class="bv-input">
                <option value="">All Severities</option>
                <option value="critical">Critical</option>
                <option value="high">High</option>
                <option value="medium">Medium</option>
                <option value="low">Low</option>
            </select>

            <select wire:model.live="sortBy" class="bv-input">
                <option value="newest">Newest First</option>
                <option value="oldest">Oldest First</option>
                <option value="severity">Highest Severity</option>
                <option value="sla">SLA Due Soonest</option>
            </select>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs">
            <div class="flex flex-wrap items-center gap-2">
                <select wire:model.live="assigneeId" class="bv-input w-40 py-1 text-xs">
                    <option value="">Any Assignee</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
                <select wire:model.live="raiserId" class="bv-input w-40 py-1 text-xs">
                    <option value="">Any Reporter</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
                <div class="flex items-center gap-1.5">
                    <span class="text-[11px] text-bv-subtle">From</span>
                    <input wire:model.live="dateFrom" type="date" class="bv-input w-36 py-1 text-xs" title="From date">
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="text-[11px] text-bv-subtle">To</span>
                    <input wire:model.live="dateTo" type="date" class="bv-input w-36 py-1 text-xs" title="To date">
                </div>
                <label class="inline-flex items-center gap-1 text-[11px] text-bv-muted cursor-pointer">
                    <input type="checkbox" wire:model.live="onlyBookmarked" class="rounded border-bv-border text-bv-accent"> Bookmarked
                </label>
                <label class="inline-flex items-center gap-1 text-[11px] text-bv-muted cursor-pointer">
                    <input type="checkbox" wire:model.live="onlyWatched" class="rounded border-bv-border text-bv-accent"> Watching
                </label>
                <button wire:click="clearFilters" class="text-[11px] text-bv-subtle hover:text-bv-text">Reset</button>
            </div>

            <div class="flex items-center gap-2">
                @if($showSaveFilter)
                    <form wire:submit="saveFilter" class="flex items-center gap-1.5">
                        <input wire:model="newFilterName" type="text" placeholder="Filter name..." class="bv-input w-36 py-1 text-xs">
                        <button type="submit" class="bv-btn-primary py-1">Save</button>
                        <button type="button" wire:click="$set('showSaveFilter', false)" class="text-[11px] text-bv-subtle">Cancel</button>
                    </form>
                @else
                    <button wire:click="$set('showSaveFilter', true)" class="bv-btn-secondary py-1">
                        <i data-lucide="bookmark" class="w-3 h-3"></i> Save Filter
                    </button>
                @endif
            </div>
        </div>
    </div>

    @if(!empty($selectedIds))
        <div class="bv-card px-3.5 py-2 flex flex-wrap items-center justify-between gap-2 bg-bv-accent-soft/50 border-bv-accent/40 text-xs">
            <span class="font-medium text-bv-text">{{ count($selectedIds) }} selected</span>
            <div class="flex items-center gap-2">
                @scopedcan('ticket.pick')
                    <button wire:click="bulkPick" class="bv-btn-secondary py-1">Bulk Pick</button>
                @endscopedcan
                @scopedcan('ticket.reverify')
                    <button wire:click="bulkClose" class="bv-btn-primary py-1">Bulk Verify &amp; Close</button>
                @endscopedcan
                <button wire:click="$set('selectedIds', [])" class="text-bv-subtle hover:text-bv-text">Clear</button>
            </div>
        </div>
    @endif

    {{-- Mobile Card List --}}
    <div class="md:hidden space-y-2.5">
        @forelse($tickets as $t)
            <a href="{{ route('tickets.show', $t) }}" class="bv-card p-3.5 block space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-mono text-xs font-semibold text-bv-accent">{{ $t->ticket_no }}</span>
                    <div class="flex items-center gap-1.5">
                        <x-severity-badge :severity="$t->severity" />
                        <x-status-badge :status="$t->status" />
                    </div>
                </div>
                <p class="text-xs font-medium text-bv-text line-clamp-2">{{ $t->title }}</p>
                <div class="flex items-center justify-between text-[11px] text-bv-subtle">
                    <span>{{ $t->project->code }} &middot; {{ $t->module?->name }}</span>
                    <span>{{ $t->assignee?->name ?? 'Unassigned' }}</span>
                </div>
            </a>
        @empty
            <div class="bv-card">
                <x-empty-state icon="ticket" title="No matching tickets" description="Try adjusting your filters or raise a new bug ticket." />
            </div>
        @endforelse
    </div>

    {{-- Compact Ticket Table (Desktop) --}}
    <div class="hidden md:block bv-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="bv-table-th w-8"></th>
                        <th class="bv-table-th">Ticket</th>
                        <th class="bv-table-th">Title &amp; Module</th>
                        <th class="bv-table-th">Status</th>
                        <th class="bv-table-th">Severity</th>
                        <th class="bv-table-th">Assignee</th>
                        <th class="bv-table-th">Reporter</th>
                        <th class="bv-table-th">Raised</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tickets as $t)
                        <tr class="hover:bg-bv-elevated/50 transition-colors">
                            <td class="bv-table-td">
                                <input type="checkbox" wire:model.live="selectedIds" value="{{ $t->id }}" class="rounded border-bv-border text-bv-accent">
                            </td>
                            <td class="bv-table-td font-mono font-semibold text-bv-accent whitespace-nowrap">
                                <a href="{{ route('tickets.show', $t) }}" class="hover:underline">{{ $t->ticket_no }}</a>
                                @if($t->isSlaBreached())
                                    <span class="ml-1 text-[10px] text-rose-600 font-sans font-semibold" title="SLA Breached">!</span>
                                @endif
                            </td>
                            <td class="bv-table-td max-w-md">
                                <a href="{{ route('tickets.show', $t) }}" class="font-medium text-bv-text hover:text-bv-accent block truncate">{{ $t->title }}</a>
                                <span class="text-[11px] text-bv-subtle">{{ $t->project->code }} &middot; {{ $t->module?->name }}</span>
                            </td>
                            <td class="bv-table-td whitespace-nowrap"><x-status-badge :status="$t->status" /></td>
                            <td class="bv-table-td whitespace-nowrap"><x-severity-badge :severity="$t->severity" /></td>
                            <td class="bv-table-td whitespace-nowrap">
                                @if($t->assignee)
                                    <div class="flex items-center gap-1.5">
                                        <x-avatar :user="$t->assignee" size="xs" />
                                        <span class="text-bv-muted">{{ $t->assignee->name }}</span>
                                    </div>
                                @else
                                    <span class="text-bv-subtle">Unassigned</span>
                                @endif
                            </td>
                            <td class="bv-table-td text-bv-muted whitespace-nowrap">{{ $t->raiser?->name }}</td>
                            <td class="bv-table-td text-bv-subtle whitespace-nowrap">{{ ($t->raised_at ?? $t->created_at)->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-empty-state icon="ticket" title="No matching tickets" description="Try adjusting your filters or raise a new bug ticket." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($tickets->hasPages())
            <div class="px-4 py-3 border-t border-bv-border">
                {{ $tickets->links() }}
            </div>
        @endif
    </div>
</div>
