<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-bv-text tracking-tight">Kanban Board</h1>
            <p class="text-xs text-bv-muted">Drag cards across workflow stages. All transitions enforce backend rules and permissions.</p>
        </div>
        <div class="flex items-center gap-2">
            <select wire:model.live="projectId" class="bv-input w-48">
                <option value="">All Projects</option>
                @foreach($projects as $p)
                    <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                @endforeach
            </select>
            <a href="{{ route('tickets.index') }}" class="bv-btn-secondary">List View</a>
        </div>
    </div>

    <div class="flex gap-3 overflow-x-auto pb-4"
         x-data="{
             draggingId: null,
             onDrop(targetStatus) {
                 if (this.draggingId) {
                     $wire.transitionCard(this.draggingId, targetStatus);
                     this.draggingId = null;
                 }
             }
         }">
        @foreach($columns as $statusKey => $label)
            @php $colTickets = $grouped->get($statusKey, collect()); @endphp
            <div @dragover.prevent
                 @drop.prevent="onDrop('{{ $statusKey }}')"
                 class="w-72 shrink-0 bg-bv-elevated/60 border border-bv-border rounded-lg flex flex-col max-h-[75vh]">
                <div class="px-3 py-2.5 border-b border-bv-border flex items-center justify-between">
                    <span class="text-xs font-semibold text-bv-text">{{ $label }}</span>
                    <span class="text-[11px] font-mono px-1.5 py-0.5 rounded bg-bv-surface border border-bv-border text-bv-muted">
                        {{ $colTickets->count() }}
                    </span>
                </div>

                <div class="p-2 space-y-2 overflow-y-auto flex-1">
                    @forelse($colTickets as $t)
                        <div draggable="true"
                             @dragstart="draggingId = {{ $t->id }}"
                             class="bv-card p-3 cursor-grab active:cursor-grabbing hover:border-bv-accent/60 transition-colors">
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <a href="{{ route('tickets.show', $t) }}" class="font-mono text-[11px] font-semibold text-bv-accent hover:underline">
                                    {{ $t->ticket_no }}
                                </a>
                                <x-severity-badge :severity="$t->severity" />
                            </div>
                            <a href="{{ route('tickets.show', $t) }}" class="text-xs font-medium text-bv-text line-clamp-2 hover:text-bv-accent">
                                {{ $t->title }}
                            </a>
                            <div class="mt-2.5 flex items-center justify-between text-[11px] text-bv-subtle">
                                @if($t->assignee)
                                    <div class="flex items-center gap-1.5">
                                        <x-avatar :user="$t->assignee" size="xs" />
                                        <span class="truncate max-w-[120px]">{{ $t->assignee->name }}</span>
                                    </div>
                                @else
                                    <span>Unassigned</span>
                                @endif
                                @if($t->reopen_count > 0)
                                    <span class="text-orange-600 font-mono">R{{ $t->reopen_count }}</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-[11px] text-bv-subtle">No tickets</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</div>
