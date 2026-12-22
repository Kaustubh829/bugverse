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

            {{-- Interactive QA Test Cases Workspace --}}
            <div class="bv-card p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">QA Test Cases ({{ $readiness['total_cases'] }})</h2>
                        <p class="text-[11px] text-bv-muted">Pass rate: <strong class="font-mono">{{ $readiness['pass_rate'] }}%</strong> &middot; Passed {{ $readiness['passed'] }} &middot; Failed {{ $readiness['failed'] }} &middot; Blocked {{ $readiness['blocked'] }}</p>
                        @if($readiness['total_cases'] > 0)
                            <div class="mt-1.5 w-64 h-1.5 rounded-full bg-bv-elevated overflow-hidden flex">
                                <div style="width: {{ ($readiness['passed'] / $readiness['total_cases']) * 100 }}%" class="bg-emerald-500"></div>
                                <div style="width: {{ ($readiness['failed'] / $readiness['total_cases']) * 100 }}%" class="bg-rose-500"></div>
                                <div style="width: {{ ($readiness['blocked'] / $readiness['total_cases']) * 100 }}%" class="bg-amber-500"></div>
                            </div>
                        @endif
                    </div>
                    @scopedcan('release.edit', $release->project_id)
                        <button wire:click="$toggle('showAddTestCase')" class="bv-btn-secondary py-1">+ Add Test Case</button>
                    @endscopedcan
                </div>

                @if($showAddTestCase)
                    <form wire:submit="addTestCase" class="p-3.5 rounded-md bg-bv-elevated border border-bv-border space-y-2.5 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <input wire:model="tcTitle" type="text" placeholder="Test case title *" class="bv-input sm:col-span-2">
                            <select wire:model="tcPriority" class="bv-input">
                                <option value="p0">P0 - Blocker</option>
                                <option value="p1">P1 - Urgent</option>
                                <option value="p2">P2 - Normal</option>
                            </select>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <textarea wire:model="tcSteps" rows="2" placeholder="Steps *" class="bv-input"></textarea>
                            <textarea wire:model="tcExpected" rows="2" placeholder="Expected result *" class="bv-input"></textarea>
                        </div>
                        <div class="flex justify-between items-center gap-2">
                            <select wire:model="tcTesterId" class="bv-input w-48">
                                <option value="">Assign tester (optional)</option>
                                @foreach($testers as $tst)
                                    <option value="{{ $tst->id }}">{{ $tst->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="bv-btn-primary">Save Test Case</button>
                        </div>
                    </form>
                @endif

                <div class="space-y-3">
                    @forelse($release->testCases as $tc)
                        <div class="p-3 rounded-md border border-bv-border bg-bv-elevated/40 space-y-2 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-[11px] uppercase px-1.5 py-0.5 rounded bg-bv-surface border border-bv-border">{{ $tc->priority }}</span>
                                    <span class="font-semibold text-bv-text">{{ $tc->title }}</span>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[11px] font-medium capitalize {{ match($tc->status) {
                                    'passed' => 'bg-emerald-50 text-emerald-700',
                                    'failed' => 'bg-rose-50 text-rose-700',
                                    'blocked' => 'bg-amber-50 text-amber-700',
                                    default => 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300',
                                } }}">{{ str_replace('_', ' ', $tc->status) }}</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px] text-bv-muted">
                                <div><strong class="text-bv-text">Steps:</strong> {{ $tc->steps }}</div>
                                <div><strong class="text-bv-text">Expected:</strong> {{ $tc->expected_result }}</div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-bv-border/60">
                                <input wire:model="tcActuals.{{ $tc->id }}" type="text" placeholder="Actual result / notes..." class="bv-input py-1 text-[11px] flex-1 min-w-[180px]">
                                <div class="flex flex-wrap items-center gap-1">
                                    @foreach(['passed' => 'Pass', 'failed' => 'Fail', 'blocked' => 'Block', 'skipped' => 'Skip'] as $stKey => $stLbl)
                                        <button wire:click="updateTestCaseStatus({{ $tc->id }}, '{{ $stKey }}')" class="bv-btn-secondary py-1 px-2 text-[11px]">{{ $stLbl }}</button>
                                    @endforeach
                                    @if($tc->status === 'failed' && !$tc->linked_ticket_id)
                                        @scopedcan('ticket.create', $release->project_id)
                                            <button wire:click="createBugFromTestCase({{ $tc->id }})" class="bv-btn-danger py-1 px-2 text-[11px]">Raise Bug</button>
                                        @endscopedcan
                                    @elseif($tc->linkedTicket)
                                        <a href="{{ route('tickets.show', $tc->linkedTicket) }}" class="font-mono text-[11px] text-bv-accent hover:underline ml-1">{{ $tc->linkedTicket->ticket_no }}</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-bv-subtle">No structured test cases added to this release yet.</p>
                    @endforelse
                </div>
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

        {{-- Readiness, Sign-off & Revision History --}}
        <div class="space-y-4">
            <div class="bv-card p-4 space-y-2.5 text-xs">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-subtle">Release Readiness</h2>
                    <span class="px-2 py-0.5 rounded font-medium {{ $readiness['is_ready'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                        {{ $readiness['is_ready'] ? 'Ready to Ship' : 'Not Ready' }}
                    </span>
                </div>
                <dl class="space-y-1.5">
                    <div class="flex justify-between"><dt class="text-bv-subtle">Test Pass Rate</dt><dd class="font-mono font-semibold">{{ $readiness['pass_rate'] }}%</dd></div>
                    <div class="flex justify-between"><dt class="text-bv-subtle">Untested / Pending</dt><dd class="font-mono">{{ $readiness['untested'] }}</dd></div>
                    <div class="flex justify-between"><dt class="text-bv-subtle">Open Critical/High Bugs</dt><dd class="font-mono {{ $readiness['open_critical_or_high_bugs'] > 0 ? 'text-rose-600 font-semibold' : '' }}">{{ $readiness['open_critical_or_high_bugs'] }}</dd></div>
                </dl>

                @if(auth()->user()->hasScopedPermission('approval.act', $release->project_id) || auth()->user()->hasScopedPermission('release.publish', $release->project_id))
                    <div class="pt-3 border-t border-bv-border space-y-2">
                        <input wire:model="signoffComment" type="text" placeholder="Sign-off note..." class="bv-input py-1 text-xs">
                        <div class="grid grid-cols-2 gap-1.5">
                            <button wire:click="signOff('approved')" class="bv-btn-primary bg-emerald-600 hover:bg-emerald-700 py-1">Sign Off</button>
                            <button wire:click="signOff('rejected')" class="bv-btn-danger py-1">Hold Release</button>
                        </div>
                    </div>
                @endif

                @if($release->signoffs->isNotEmpty())
                    <div class="pt-2 border-t border-bv-border space-y-1">
                        @foreach($release->signoffs->take(3) as $so)
                            <div class="text-[11px] flex justify-between">
                                <span>{{ $so->signer?->name }}: <strong class="{{ $so->decision === 'approved' ? 'text-emerald-600' : 'text-rose-600' }}">{{ ucfirst($so->decision) }}</strong></span>
                                <span class="text-bv-subtle">{{ $so->signed_at->diffForHumans() }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="bv-card p-4 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-subtle">Revision History</h2>
                <div class="space-y-2.5 text-xs">
                    @forelse($release->revisions as $rev)
                        <div class="pb-2 border-b border-bv-border/60 last:border-0">
                            <div class="flex items-center justify-between">
                                <span class="font-mono font-semibold text-bv-accent">Rev #{{ $rev->revision_number }}</span>
                                <span class="text-[10px] text-bv-subtle">{{ $rev->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-bv-text mt-0.5">{{ $rev->change_summary }}</p>
                            <p class="text-[10px] text-bv-subtle">by {{ $rev->editor?->name }}</p>
                        </div>
                    @empty
                        <p class="text-bv-subtle">No revisions recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
