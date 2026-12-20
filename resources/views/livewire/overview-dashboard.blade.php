<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-bv-text tracking-tight">Overview</h1>
            <p class="text-xs text-bv-muted">Live operational pulse across your authorized projects.</p>
        </div>
        <div class="flex items-center gap-2">
            @scopedcan('dashboard.view')
                <a href="{{ route('analytics.index') }}" class="bv-btn-secondary">
                    <i data-lucide="bar-chart-3" class="w-3.5 h-3.5"></i> Full Analytics
                </a>
            @endscopedcan
            @scopedcan('ticket.create')
                <a href="{{ route('tickets.create') }}" class="bv-btn-primary">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i> Raise Ticket
                </a>
            @endscopedcan
        </div>
    </div>

    {{-- KPI Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="bv-card p-3.5">
            <div class="text-[11px] font-medium text-bv-subtle">Active Tickets</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-semibold font-mono text-bv-text">{{ $metrics['open_active'] }}</span>
                <span class="text-[11px] text-bv-muted">of {{ $metrics['total'] }}</span>
            </div>
        </div>
        <div class="bv-card p-3.5">
            <div class="text-[11px] font-medium text-bv-subtle">Avg Cycle Time</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-semibold font-mono text-bv-text">{{ $metrics['total_cycle_time']['avg'] }}h</span>
                <span class="text-[11px] text-bv-muted">P90 {{ $metrics['total_cycle_time']['p90'] }}h</span>
            </div>
        </div>
        <div class="bv-card p-3.5">
            <div class="text-[11px] font-medium text-bv-subtle">Reopen Rate</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-semibold font-mono text-bv-text">{{ $metrics['reopen_rate'] }}%</span>
                <span class="text-[11px] text-bv-muted">{{ $metrics['reopened_tickets'] }} reopened</span>
            </div>
        </div>
        <div class="bv-card p-3.5">
            <div class="text-[11px] font-medium text-bv-subtle">SLA Breaches</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-semibold font-mono {{ $ops['overdue_tickets'] > 0 ? 'text-rose-600' : 'text-bv-text' }}">{{ $ops['overdue_tickets'] }}</span>
                <span class="text-[11px] text-bv-muted">{{ $ops['unpicked_over_4h'] }} unpicked &gt;4h</span>
            </div>
        </div>
        <div class="bv-card p-3.5 col-span-2 lg:col-span-1">
            <div class="text-[11px] font-medium text-bv-subtle">Reverification Queue</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-semibold font-mono text-bv-accent">{{ $ops['reverification_pending'] }}</span>
                @if($pendingApprovalsCount > 0)
                    <a href="{{ route('approvals.index') }}" class="text-[11px] text-amber-600 hover:underline">{{ $pendingApprovalsCount }} {{ \Illuminate\Support\Str::plural('approval', $pendingApprovalsCount) }}</a>
                @endif
            </div>
        </div>
    </div>

    {{-- Chart + Releases --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="bv-card p-4 lg:col-span-2">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-xs font-semibold text-bv-text uppercase tracking-wider">14-Day Ticket Flow</h2>
                <span class="text-[11px] text-bv-subtle">Raised vs Closed</span>
            </div>
            <div class="h-52">
                <canvas id="overviewTrendChart"></canvas>
            </div>
        </div>

        <div class="bv-card p-4 flex flex-col">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-xs font-semibold text-bv-text uppercase tracking-wider">Latest Releases</h2>
                @scopedcan('release.view')
                    <a href="{{ route('releases.index') }}" class="text-[11px] text-bv-accent hover:underline">View all</a>
                @endscopedcan
            </div>
            <div class="space-y-2.5 flex-1">
                @forelse($recentReleases as $rel)
                    <a href="{{ route('releases.show', $rel) }}" class="block p-2.5 rounded-md border border-bv-border hover:bg-bv-elevated/60 transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-[11px] font-semibold text-bv-accent">{{ $rel->project->code }} {{ $rel->version }}</span>
                            <span class="text-[10px] text-bv-subtle">{{ $rel->published_at?->diffForHumans() }}</span>
                        </div>
                        <p class="text-xs font-medium text-bv-text mt-1 truncate">{{ $rel->title }}</p>
                    </a>
                @empty
                    <p class="text-xs text-bv-subtle py-6 text-center">No published releases yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Recent Tickets Table --}}
    <div class="bv-card overflow-hidden">
        <div class="px-4 py-3 border-b border-bv-border flex items-center justify-between">
            <h2 class="text-xs font-semibold text-bv-text uppercase tracking-wider">Recent Activity</h2>
            <a href="{{ route('tickets.index') }}" class="text-[11px] text-bv-accent hover:underline">All tickets &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="bv-table-th">ID</th>
                        <th class="bv-table-th">Title</th>
                        <th class="bv-table-th">Status</th>
                        <th class="bv-table-th">Severity</th>
                        <th class="bv-table-th">Assignee</th>
                        <th class="bv-table-th">Updated</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentTickets as $t)
                        <tr class="hover:bg-bv-elevated/50 transition-colors">
                            <td class="bv-table-td font-mono font-medium text-bv-accent whitespace-nowrap">
                                <a href="{{ route('tickets.show', $t) }}" class="hover:underline">{{ $t->ticket_no }}</a>
                            </td>
                            <td class="bv-table-td max-w-md truncate">
                                <a href="{{ route('tickets.show', $t) }}" class="text-bv-text hover:text-bv-accent font-medium">{{ $t->title }}</a>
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
                            <td class="bv-table-td text-bv-subtle whitespace-nowrap">{{ $t->updated_at->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="bv-table-td text-center py-8 text-bv-subtle">No tickets found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('overviewTrendChart');
    if (!ctx || !window.Chart) return;
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: @json($trend['labels']),
            datasets: [
                {
                    label: 'Raised',
                    data: @json($trend['raised']),
                    borderColor: '#5B5BD6',
                    backgroundColor: 'rgba(91, 91, 214, 0.12)',
                    tension: 0.3,
                    fill: true,
                    borderWidth: 2,
                    pointRadius: 2,
                },
                {
                    label: 'Closed',
                    data: @json($trend['closed']),
                    borderColor: '#10B981',
                    backgroundColor: 'rgba(16, 185, 129, 0.08)',
                    tension: 0.3,
                    fill: true,
                    borderWidth: 2,
                    pointRadius: 2,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: true, labels: { boxWidth: 10, font: { size: 11 } } } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } }, grid: { color: 'rgba(128,128,128,0.12)' } },
                x: { ticks: { font: { size: 10 } }, grid: { display: false } }
            }
        }
    });
});
</script>
@endpush
