<div class="space-y-5">
    {{-- Top Ticket Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-bv-accent-soft text-bv-accent">{{ $ticket->ticket_no }}</span>
                <x-status-badge :status="$ticket->status" />
                <x-severity-badge :severity="$ticket->severity" />
                @if($ticket->reopen_count > 0)
                    <span class="bv-badge bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300">
                        Reopened &times;{{ $ticket->reopen_count }}
                    </span>
                @endif
            </div>
            <h1 class="text-lg font-semibold text-bv-text leading-snug">{{ $ticket->title }}</h1>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            @scopedcan('group.view', $ticket->project_id)
                <button wire:click="discussInGroup" class="bv-btn-secondary">
                    <i data-lucide="message-square" class="w-3.5 h-3.5"></i> Discuss in Group
                </button>
            @endscopedcan
            <a href="{{ route('tickets.index') }}" class="bv-btn-secondary">All Tickets</a>
        </div>
    </div>

    {{-- 2-Column Main + Sidebar --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Center Content --}}
        <div class="lg:col-span-2 space-y-4">
            <div class="bv-card p-5 space-y-4">
                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-subtle mb-2">Description</h2>
                    <div class="prose prose-sm dark:prose-invert max-w-none text-bv-text text-xs leading-relaxed">
                        {!! $ticket->description !!}
                    </div>
                </div>

                @if($ticket->steps_to_reproduce)
                    <div class="pt-3 border-t border-bv-border">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-bv-subtle mb-1.5">Steps to Reproduce</h3>
                        <div class="prose prose-sm dark:prose-invert max-w-none text-xs">{!! $ticket->steps_to_reproduce !!}</div>
                    </div>
                @endif

                @if($ticket->expected_result || $ticket->actual_result)
                    <div class="pt-3 border-t border-bv-border grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-bv-subtle mb-1">Expected Result</h3>
                            <div class="text-xs text-bv-text prose prose-sm dark:prose-invert">{!! $ticket->expected_result ?: '—' !!}</div>
                        </div>
                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-bv-subtle mb-1">Actual Result</h3>
                            <div class="text-xs text-bv-text prose prose-sm dark:prose-invert">{!! $ticket->actual_result ?: '—' !!}</div>
                        </div>
                    </div>
                @endif

                @if($ticket->resolution_note)
                    <div class="p-3 rounded-md bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60">
                        <h3 class="text-xs font-semibold text-emerald-800 dark:text-emerald-300 mb-1">
                            Resolution Note @if($ticket->fix_build_version) <span class="font-mono">({{ $ticket->fix_build_version }})</span> @endif
                        </h3>
                        <div class="text-xs text-emerald-900 dark:text-emerald-100 prose prose-sm">{!! $ticket->resolution_note !!}</div>
                    </div>
                @endif

                @if($ticket->invalid_reason && $ticket->status === 'invalid')
                    <div class="p-3 rounded-md bg-rose-50/70 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/60">
                        <h3 class="text-xs font-semibold text-rose-800 dark:text-rose-300 mb-1">Developer Marked Invalid</h3>
                        <p class="text-xs text-rose-900 dark:text-rose-100">{{ $ticket->invalid_reason }}</p>
                    </div>
                @endif

                @if($ticket->attachments->isNotEmpty())
                    <div class="pt-3 border-t border-bv-border">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-bv-subtle mb-2">Attachments ({{ $ticket->attachments->count() }})</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach($ticket->attachments as $att)
                                <a href="{{ route('attachments.ticket.download', $att) }}"
                                   class="flex items-center justify-between px-3 py-2 rounded-md border border-bv-border bg-bv-elevated/50 hover:bg-bv-elevated text-xs">
                                    <span class="truncate font-medium text-bv-text">{{ $att->original_name }}</span>
                                    <span class="text-[11px] text-bv-subtle ml-2 shrink-0">{{ $att->humanSize() }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Comments --}}
            <div class="bv-card p-5 space-y-4">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Comments ({{ $ticket->comments->count() }})</h2>
                <div class="space-y-3">
                    @forelse($ticket->comments as $c)
                        <div class="flex gap-2.5">
                            <x-avatar :user="$c->user" size="sm" />
                            <div class="flex-1 bg-bv-elevated/60 border border-bv-border rounded-lg p-3">
                                <div class="flex items-center justify-between gap-2 mb-1">
                                    <span class="text-xs font-medium text-bv-text">{{ $c->user?->name }}</span>
                                    <span class="text-[10px] text-bv-subtle">{{ $c->created_at->diffForHumans() }}</span>
                                </div>
                                <div class="text-xs text-bv-text prose prose-sm dark:prose-invert max-w-none">{!! $c->body !!}</div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-bv-subtle">No comments yet.</p>
                    @endforelse
                </div>

                @scopedcan('ticket.comment', $ticket->project_id)
                    @if(!$ticket->isClosed())
                        <form wire:submit="addComment" class="pt-2 border-t border-bv-border space-y-2">
                            <textarea wire:model="commentBody" rows="2" placeholder="Add a comment or @mention a teammate..." class="bv-input"></textarea>
                            <div class="flex justify-end">
                                <button type="submit" class="bv-btn-primary">Post Comment</button>
                            </div>
                        </form>
                    @endif
                @endscopedcan
            </div>

            {{-- Immutable Activity Timeline --}}
            <div class="bv-card p-5">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text mb-3">Activity &amp; Status Timeline</h2>
                <div class="space-y-3 border-l border-bv-border ml-2 pl-4">
                    @foreach($ticket->statusHistory as $h)
                        <div class="relative text-xs">
                            <span class="absolute -left-[21px] top-1 w-2.5 h-2.5 rounded-full bg-bv-accent border-2 border-bv-surface"></span>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-medium text-bv-text">
                                    {{ $h->actor?->name }}
                                    <span class="text-bv-muted font-normal">
                                        @if($h->from_status)
                                            moved from <span class="font-mono">{{ $h->from_status }}</span> to
                                        @else
                                            set status
                                        @endif
                                        <span class="font-mono font-semibold text-bv-text">{{ $h->to_status }}</span>
                                    </span>
                                </span>
                                <span class="text-[10px] font-mono text-bv-subtle">{{ $h->created_at->format('Y-m-d H:i') }}</span>
                            </div>
                            @if($h->comment)
                                <p class="text-[11px] text-bv-muted mt-0.5">{{ $h->comment }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Right Actions & Metadata Sidebar --}}
        <div class="space-y-4">
            {{-- Permission-gated Action Panel --}}
            <div class="bv-card p-4 space-y-2.5">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-subtle">Actions</h2>

                @if($ticket->status === 'draft')
                    @scopedcan('ticket.create', $ticket->project_id)
                        <button wire:click="submitDraft" class="bv-btn-primary w-full">Submit Ticket</button>
                    @endscopedcan
                @endif

                @if(in_array($ticket->status, ['open', 'reopened']))
                    @scopedcan('ticket.pick', $ticket->project_id)
                        <button wire:click="pick" class="bv-btn-primary w-full">Pick Ticket (Self-Assign)</button>
                    @endscopedcan
                @endif

                @if(in_array($ticket->status, ['picked', 'reopened']))
                    @scopedcan('ticket.mark_valid', $ticket->project_id)
                        <button wire:click="markValid" class="bv-btn-primary w-full">Mark Valid (In Progress)</button>
                    @endscopedcan
                    @scopedcan('ticket.mark_invalid', $ticket->project_id)
                        <button wire:click="$set('showInvalidModal', true)" class="bv-btn-danger w-full">Mark Invalid</button>
                    @endscopedcan
                @endif

                @if($ticket->status === 'in_progress')
                    @scopedcan('ticket.resolve', $ticket->project_id)
                        <button wire:click="$set('showResolveModal', true)" class="bv-btn-primary w-full">Resolve Fix</button>
                    @endscopedcan
                    @scopedcan('ticket.mark_invalid', $ticket->project_id)
                        <button wire:click="$set('showInvalidModal', true)" class="bv-btn-secondary text-rose-600 w-full">Mark Invalid</button>
                    @endscopedcan
                @endif

                @if($ticket->status === 'invalid')
                    @scopedcan('ticket.invalid_decision', $ticket->project_id)
                        <div class="p-2.5 rounded-md bg-bv-elevated border border-bv-border space-y-2">
                            <p class="text-[11px] font-semibold text-bv-text">QA Head Invalid Decision</p>
                            <textarea wire:model="qaHeadComment" rows="2" placeholder="Optional decision note..." class="bv-input text-xs"></textarea>
                            <div class="grid grid-cols-2 gap-1.5">
                                <button wire:click="qaHeadDecision('accepted_invalid')" class="bv-btn-danger text-[11px]">Accept Invalid</button>
                                <button wire:click="qaHeadDecision('sent_back')" class="bv-btn-secondary text-[11px]">Send Back</button>
                            </div>
                        </div>
                    @endscopedcan
                @endif

                @if($ticket->status === 'reverification')
                    @scopedcan('ticket.reverify', $ticket->project_id)
                        <button wire:click="reverifyPass" class="bv-btn-primary w-full bg-emerald-600 hover:bg-emerald-700">Reverify Pass &amp; Close</button>
                    @endscopedcan
                    @scopedcan('ticket.reopen', $ticket->project_id)
                        <button wire:click="$set('showReverifyFailModal', true)" class="bv-btn-danger w-full">Reverify Fail (Reopen)</button>
                    @endscopedcan
                @endif

                @if(!$ticket->isClosed() && in_array($ticket->status, ['picked', 'in_progress', 'reopened']))
                    @scopedcan('ticket.assign', $ticket->project_id)
                        <button wire:click="$set('showReassignModal', true)" class="bv-btn-secondary w-full">Reassign Developer</button>
                    @endscopedcan
                @endif

                @if($ticket->isClosed())
                    @scopedcan('ticket.reopen_closed', $ticket->project_id)
                        <button wire:click="$set('showReopenClosedModal', true)" class="bv-btn-secondary w-full">Reopen Closed Ticket</button>
                    @endscopedcan
                @endif

                {{-- Inline Action Modals --}}
                @if($showInvalidModal)
                    <div class="p-3 rounded-md bg-bv-elevated border border-bv-border space-y-2">
                        <label class="bv-label">Mandatory Invalid Reason</label>
                        <textarea wire:model="invalidReason" rows="2" class="bv-input"></textarea>
                        @error('invalidReason') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                        <div class="flex gap-2">
                            <button wire:click="markInvalid" class="bv-btn-danger flex-1">Confirm Invalid</button>
                            <button wire:click="$set('showInvalidModal', false)" class="bv-btn-secondary">Cancel</button>
                        </div>
                    </div>
                @endif

                @if($showReassignModal)
                    <div class="p-3 rounded-md bg-bv-elevated border border-bv-border space-y-2">
                        <label class="bv-label">Reassign To</label>
                        <select wire:model="reassignUserId" class="bv-input">
                            <option value="">Select developer...</option>
                            @foreach($developers as $dev)
                                <option value="{{ $dev->id }}">{{ $dev->name }}</option>
                            @endforeach
                        </select>
                        <label class="bv-label">Reason {{ $ticket->project->require_reassign_reason ? '*' : '(optional)' }}</label>
                        <input wire:model="reassignReason" type="text" class="bv-input">
                        @error('reassignReason') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                        <div class="flex gap-2">
                            <button wire:click="reassign" class="bv-btn-primary flex-1">Reassign</button>
                            <button wire:click="$set('showReassignModal', false)" class="bv-btn-secondary">Cancel</button>
                        </div>
                    </div>
                @endif

                @if($showResolveModal)
                    <div class="p-3 rounded-md bg-bv-elevated border border-bv-border space-y-2">
                        <label class="bv-label">Resolution Note *</label>
                        <textarea wire:model="resolutionNote" rows="3" class="bv-input" placeholder="Describe the fix..."></textarea>
                        <label class="bv-label">Fix Build Version</label>
                        <input wire:model="fixBuildVersion" type="text" class="bv-input font-mono" placeholder="e.g. 2026.12.20.5">
                        <div class="flex gap-2">
                            <button wire:click="resolve" class="bv-btn-primary flex-1">Submit Fix</button>
                            <button wire:click="$set('showResolveModal', false)" class="bv-btn-secondary">Cancel</button>
                        </div>
                    </div>
                @endif

                @if($showReverifyFailModal)
                    <div class="p-3 rounded-md bg-bv-elevated border border-bv-border space-y-2">
                        <label class="bv-label">Failure Evidence / Comment *</label>
                        <textarea wire:model="reverifyComment" rows="2" class="bv-input"></textarea>
                        <div class="flex gap-2">
                            <button wire:click="reverifyFail" class="bv-btn-danger flex-1">Reopen Ticket</button>
                            <button wire:click="$set('showReverifyFailModal', false)" class="bv-btn-secondary">Cancel</button>
                        </div>
                    </div>
                @endif

                @if($showReopenClosedModal)
                    <div class="p-3 rounded-md bg-bv-elevated border border-bv-border space-y-2">
                        <label class="bv-label">Reason to Reopen Closed Ticket *</label>
                        <input wire:model="reopenClosedReason" type="text" class="bv-input">
                        <div class="flex gap-2">
                            <button wire:click="reopenClosed" class="bv-btn-primary flex-1">Reopen</button>
                            <button wire:click="$set('showReopenClosedModal', false)" class="bv-btn-secondary">Cancel</button>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Metadata Card --}}
            <div class="bv-card p-4 space-y-2.5 text-xs">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-subtle">Details</h2>
                <dl class="space-y-2">
                    <div class="flex justify-between gap-2">
                        <dt class="text-bv-subtle">Project</dt>
                        <dd class="font-medium text-bv-text">{{ $ticket->project->name }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-bv-subtle">Module</dt>
                        <dd class="font-medium text-bv-text">{{ $ticket->module?->name }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-bv-subtle">Environment</dt>
                        <dd class="text-bv-text">{{ $ticket->environment?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-bv-subtle">Priority</dt>
                        <dd class="uppercase font-mono text-bv-text">{{ $ticket->priority }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-bv-subtle">Reporter</dt>
                        <dd class="text-bv-text">{{ $ticket->raiser?->name }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-bv-subtle">Assignee</dt>
                        <dd class="text-bv-text font-medium">{{ $ticket->assignee?->name ?? 'Unassigned' }}</dd>
                    </div>
                    @if($ticket->release)
                        <div class="flex justify-between gap-2">
                            <dt class="text-bv-subtle">Release</dt>
                            <dd><a href="{{ route('releases.show', $ticket->release) }}" class="font-mono text-bv-accent hover:underline">{{ $ticket->release->version }}</a></dd>
                        </div>
                    @endif
                    @if($ticket->sla_due_at)
                        <div class="flex justify-between gap-2">
                            <dt class="text-bv-subtle">SLA Due</dt>
                            <dd class="font-mono {{ $ticket->isSlaBreached() ? 'text-rose-600 font-semibold' : 'text-bv-text' }}">
                                {{ $ticket->sla_due_at->format('M d, H:i') }}
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>
    </div>
</div>
