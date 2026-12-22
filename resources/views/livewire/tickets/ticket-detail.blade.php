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
            @if($editingInline)
                <form wire:submit="saveInlineEdit" class="mt-2 p-3 rounded-md bv-card space-y-2 text-xs">
                    <input wire:model="inlineTitle" type="text" maxlength="200" class="bv-input font-medium">
                    <div class="flex flex-wrap gap-2 items-center">
                        <select wire:model="inlineSeverity" class="bv-input w-32 py-1 text-xs">
                            <option value="critical">Critical</option>
                            <option value="high">High</option>
                            <option value="medium">Medium</option>
                            <option value="low">Low</option>
                        </select>
                        <select wire:model="inlinePriority" class="bv-input w-32 py-1 text-xs">
                            <option value="p0">P0</option>
                            <option value="p1">P1</option>
                            <option value="p2">P2</option>
                            <option value="p3">P3</option>
                        </select>
                        <button type="submit" class="bv-btn-primary py-1">Save</button>
                        <button type="button" wire:click="$set('editingInline', false)" class="bv-btn-secondary py-1">Cancel</button>
                    </div>
                </form>
            @else
                <div class="flex items-center gap-2">
                    <h1 class="text-lg font-semibold text-bv-text leading-snug">{{ $ticket->title }}</h1>
                    @if(!$ticket->isClosed())
                        @scopedcan('ticket.edit', $ticket->project_id)
                            <button wire:click="$set('editingInline', true)" class="p-1 rounded text-bv-subtle hover:text-bv-accent" title="Inline edit">
                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            </button>
                        @endscopedcan
                    @endif
                </div>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button wire:click="toggleWatch" class="bv-btn-secondary" title="Watch ticket">
                <i data-lucide="eye" class="w-3.5 h-3.5"></i> {{ $isWatching ? 'Watching' : 'Watch' }} ({{ $ticket->watchers->count() }})
            </button>
            <button wire:click="toggleBookmark" class="bv-btn-secondary" title="Bookmark">
                <i data-lucide="bookmark" class="w-3.5 h-3.5 {{ $isBookmarked ? 'text-bv-accent fill-current' : '' }}"></i>
            </button>
            <button type="button"
                    onclick="navigator.clipboard.writeText(window.location.href); window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'Ticket link copied!' } }))"
                    class="bv-btn-secondary" title="Copy shareable link">
                <i data-lucide="link" class="w-3.5 h-3.5"></i>
            </button>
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

                @if($ticket->attachments->isNotEmpty() || auth()->user()->hasScopedPermission('ticket.edit', $ticket->project_id))
                    <div class="pt-3 border-t border-bv-border space-y-2.5">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-bv-subtle">Attachments ({{ $ticket->attachments->count() }})</h3>
                            @scopedcan('ticket.edit', $ticket->project_id)
                                <label class="text-[11px] text-bv-accent hover:underline cursor-pointer">
                                    + Upload / Drop
                                    <input wire:model="extraAttachments" type="file" multiple class="hidden">
                                </label>
                            @endscopedcan
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach($ticket->attachments as $att)
                                <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-md border border-bv-border bg-bv-elevated/50 text-xs">
                                    <div class="min-w-0">
                                        <span class="truncate font-medium text-bv-text block">{{ $att->original_name }}</span>
                                        <span class="text-[10px] text-bv-subtle">
                                            {{ $att->humanSize() }}
                                            @if($att->is_annotated) &middot; <span class="text-bv-accent font-medium">Annotated</span> @endif
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        @if($att->isImage())
                                            <button type="button" wire:click="$set('previewAttachmentId', {{ $att->id }})" class="text-[11px] text-bv-text hover:text-bv-accent">Preview</button>
                                            <button type="button"
                                                    onclick="window.dispatchEvent(new CustomEvent('open-annotator', { detail: { id: {{ $att->id }}, url: '{{ route('attachments.ticket.preview', $att) }}' } }))"
                                                    class="text-[11px] text-bv-accent hover:underline">Annotate</button>
                                        @endif
                                        <a href="{{ route('attachments.ticket.download', $att) }}" class="text-[11px] text-bv-muted hover:text-bv-text">Download</a>
                                    </div>
                                </div>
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

            {{-- Immutable Activity Timeline with Filters --}}
            <div class="bv-card p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Activity &amp; Status Timeline</h2>
                    <div class="flex items-center gap-1 text-[11px]">
                        @foreach(['all' => 'Human', 'assignments' => 'Assignments', 'approvals' => 'Approvals', 'automated' => 'Automated'] as $afKey => $afLabel)
                            <button wire:click="$set('activityFilter', '{{ $afKey }}')"
                                    class="px-2 py-0.5 rounded {{ $activityFilter === $afKey ? 'bg-bv-accent text-white' : 'bg-bv-elevated text-bv-muted' }}">
                                {{ $afLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>
                @if($activityFilter === 'assignments')
                    <div class="space-y-2 text-xs">
                        @forelse($ticket->assignments as $a)
                            <div class="flex justify-between py-1.5 border-b border-bv-border/60">
                                <span><span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] mr-1">Assign</span> {{ $a->fromUser?->name ?? 'Unassigned' }} &rarr; <strong>{{ $a->toUser?->name }}</strong> ({{ $a->reason ?: 'No reason' }})</span>
                                <span class="font-mono text-[10px] text-bv-subtle">{{ $a->assigned_at->format('Y-m-d H:i') }}</span>
                            </div>
                        @empty
                            <p class="text-xs text-bv-subtle">No assignment changes yet.</p>
                        @endforelse
                    </div>
                @elseif($activityFilter === 'approvals')
                    <div class="space-y-2 text-xs">
                        @forelse($approvalActions as $aa)
                            <div class="flex justify-between py-1.5 border-b border-bv-border/60">
                                <span><span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 text-[10px] mr-1">Approval</span> <strong>{{ $aa->approver?->name }}</strong> {{ $aa->action }} ({{ $aa->step?->step_name }}) @if($aa->comment)— {{ $aa->comment }}@endif</span>
                                <span class="font-mono text-[10px] text-bv-subtle">{{ $aa->acted_at->format('Y-m-d H:i') }}</span>
                            </div>
                        @empty
                            <p class="text-xs text-bv-subtle">No approval decisions recorded.</p>
                        @endforelse
                    </div>
                @elseif($activityFilter === 'automated')
                    <div class="space-y-2 text-xs">
                        @forelse($automationLogs as $al)
                            <div class="flex justify-between py-1.5 border-b border-bv-border/60">
                                <span><span class="px-1.5 py-0.5 rounded bg-violet-50 text-violet-700 text-[10px] mr-1">Bot</span> <strong>{{ $al->rule?->name }}</strong> ({{ $al->status }})</span>
                                <span class="font-mono text-[10px] text-bv-subtle">{{ $al->executed_at->format('Y-m-d H:i') }}</span>
                            </div>
                        @empty
                            <p class="text-xs text-bv-subtle">No automated rule executions on this ticket.</p>
                        @endforelse
                    </div>
                @else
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
                @endif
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

            {{-- Tags & Relationships --}}
            <div class="bv-card p-4 space-y-3 text-xs">
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-bv-subtle mb-2">Tags</h3>
                    <div class="flex flex-wrap gap-1.5 mb-2">
                        @foreach($ticket->tags as $tag)
                            <span style="border-color: {{ $tag->color }}; color: {{ $tag->color }}" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[11px] font-medium">
                                {{ $tag->name }}
                                @scopedcan('ticket.edit', $ticket->project_id)
                                    <button wire:click="removeTag({{ $tag->id }})" class="hover:opacity-70">&times;</button>
                                @endscopedcan
                            </span>
                        @endforeach
                    </div>
                    @scopedcan('ticket.edit', $ticket->project_id)
                        @if($projectTags->isNotEmpty())
                            <div class="flex gap-1.5">
                                <select wire:model="selectedTagId" class="bv-input py-1 text-xs flex-1">
                                    <option value="">Add tag...</option>
                                    @foreach($projectTags as $pt)
                                        <option value="{{ $pt->id }}">{{ $pt->name }}</option>
                                    @endforeach
                                </select>
                                <button wire:click="addTag" class="bv-btn-secondary py-1">Add</button>
                            </div>
                        @endif
                    @endscopedcan
                </div>

                <div class="pt-3 border-t border-bv-border">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-bv-subtle mb-2">Relationships</h3>
                    @if($ticket->parent)
                        <p class="text-[11px] mb-1">Parent: <a href="{{ route('tickets.show', $ticket->parent) }}" class="font-mono text-bv-accent hover:underline">{{ $ticket->parent->ticket_no }}</a></p>
                    @endif
                    @foreach($ticket->children as $child)
                        <p class="text-[11px] mb-1">Child: <a href="{{ route('tickets.show', $child) }}" class="font-mono text-bv-accent hover:underline">{{ $child->ticket_no }}</a></p>
                    @endforeach
                    @foreach($ticket->relationships as $rel)
                        <p class="text-[11px] mb-1">
                            <span class="text-bv-subtle">{{ str_replace('_', ' ', $rel->type) }}:</span>
                            <a href="{{ route('tickets.show', $rel->relatedTicket) }}" class="font-mono text-bv-accent hover:underline">{{ $rel->relatedTicket?->ticket_no }}</a>
                        </p>
                    @endforeach
                    @scopedcan('ticket.edit', $ticket->project_id)
                        <form wire:submit="addRelationship" class="mt-2 flex gap-1.5">
                            <select wire:model="relType" class="bv-input py-1 text-[11px] w-28">
                                <option value="relates_to">Relates to</option>
                                <option value="duplicate_of">Duplicate of</option>
                                <option value="blocks">Blocks</option>
                                <option value="blocked_by">Blocked by</option>
                            </select>
                            <input wire:model="relTicketNo" type="text" placeholder="#BVX-101" class="bv-input py-1 text-[11px] flex-1 font-mono">
                            <button type="submit" class="bv-btn-secondary py-1">Link</button>
                        </form>
                    @endscopedcan
                </div>
            </div>
        </div>
    </div>

    {{-- Attachment Lightbox Preview --}}
    @if($previewAttachment)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75" wire:click="$set('previewAttachmentId', null)">
            <div class="max-w-4xl max-h-[90vh] bv-card p-3 space-y-2" @click.stop>
                <div class="flex items-center justify-between text-xs">
                    <span class="font-medium">{{ $previewAttachment->original_name }}</span>
                    <button wire:click="$set('previewAttachmentId', null)" class="text-bv-subtle hover:text-bv-text">&times; Close</button>
                </div>
                <img src="{{ route('attachments.ticket.preview', $previewAttachment) }}" alt="{{ $previewAttachment->original_name }}" class="max-h-[80vh] rounded">
            </div>
        </div>
    @endif

    <x-screenshot-annotator />
</div>
