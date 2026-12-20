<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-bv-text tracking-tight">Analytics &amp; Dashboards</h1>
            <p class="text-xs text-bv-muted">Real-time turnaround percentiles, release quality, and operational metrics.</p>
        </div>
        @scopedcan('dashboard.export')
            <div class="flex items-center gap-2">
                <a href="{{ route('analytics.export', ['format' => 'csv']).($exportQuery ? '?'.$exportQuery : '') }}" class="bv-btn-secondary">Export CSV</a>
                <a href="{{ route('analytics.export', ['format' => 'xlsx']).($exportQuery ? '?'.$exportQuery : '') }}" class="bv-btn-secondary">Export Excel</a>
                <a href="{{ route('analytics.export', ['format' => 'pdf']).($exportQuery ? '?'.$exportQuery : '') }}" class="bv-btn-primary">Export PDF</a>
            </div>
        @endscopedcan
    </div>

    {{-- Filter Bar --}}
    <div class="bv-card p-3 space-y-2 text-xs">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            <select wire:model.live="projectId" class="bv-input">
                <option value="">All Projects</option>
                @foreach($projects as $p)
                    <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="developerId" class="bv-input">
                <option value="">All Developers</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="testerId" class="bv-input">
                <option value="">All QA Testers</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="severity" class="bv-input">
                <option value="">All Severities</option>
                <option value="critical">Critical</option>
                <option value="high">High</option>
                <option value="medium">Medium</option>
                <option value="low">Low</option>
            </select>
            <select wire:model.live="moduleId" class="bv-input">
                <option value="">All Modules</option>
                @foreach($modules as $m)
                    <option value="{{ $m->id }}">{{ $m->name }}</option>
                @endforeach
            </select>
            <input wire:model.live="dateFrom" type="date" class="bv-input" title="From date">
            <div class="flex items-center gap-1.5 min-w-0">
                <input wire:model.live="dateTo" type="date" class="bv-input min-w-0 flex-1" title="To date">
                <button wire:click="resetFilters" class="bv-btn-secondary px-2.5 shrink-0" title="Reset filters">Reset</button>
            </div>
        </div>
    </div>

    {{-- Turnaround Summary Table --}}
    <div class="bv-card overflow-hidden">
        <div class="px-4 py-3 border-b border-bv-border flex items-center justify-between">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Turnaround Metrics (Hours)</h2>
            <div class="flex items-center gap-4 text-xs">
                <span>Reopen Rate: <strong class="font-mono text-bv-text">{{ $metrics['reopen_rate'] }}%</strong></span>
                <span>Invalid Rate: <strong class="font-mono text-bv-text">{{ $metrics['invalid_rate'] }}%</strong></span>
                <span>SLA Breaches: <strong class="font-mono text-rose-600">{{ $metrics['sla_breaches'] }}</strong></span>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="bv-table-th">Stage</th>
                        <th class="bv-table-th">Definition</th>
                        <th class="bv-table-th text-right">Average</th>
                        <th class="bv-table-th text-right">Median (P50)</th>
                        <th class="bv-table-th text-right">P90</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach([
                        ['Time to Pick', 'Raised to Picked', $metrics['time_to_pick']],
                        ['Time to Validate', 'Picked to Valid/Invalid', $metrics['time_to_validate']],
                        ['Time to Resolve', 'Valid to Resolved', $metrics['time_to_resolve']],
                        ['Time to Reverify', 'Resolved to Closed/Reopened', $metrics['time_to_reverify']],
                        ['Total Cycle Time', 'Raised to Closed', $metrics['total_cycle_time']],
                    ] as [$name, $def, $stat])
                        <tr>
                            <td class="bv-table-td font-medium">{{ $name }}</td>
                            <td class="bv-table-td text-bv-muted">{{ $def }}</td>
                            <td class="bv-table-td text-right font-mono">{{ $stat['avg'] }}h</td>
                            <td class="bv-table-td text-right font-mono">{{ $stat['median'] }}h</td>
                            <td class="bv-table-td text-right font-mono font-semibold">{{ $stat['p90'] }}h</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Charts Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="bv-card p-4">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-bv-text mb-3">Aging Buckets (Active)</h3>
            <div class="space-y-2.5 text-xs">
                @foreach(['0-2d' => '0–2 Days', '3-7d' => '3–7 Days', '8+d' => '8+ Days'] as $k => $lbl)
                    <div class="flex items-center justify-between">
                        <span class="text-bv-muted">{{ $lbl }}</span>
                        <span class="font-mono font-semibold text-bv-text">{{ $metrics['aging'][$k] ?? 0 }}</span>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 pt-3 border-t border-bv-border space-y-1.5 text-xs">
                <h4 class="text-[11px] font-semibold uppercase text-bv-subtle">Operational</h4>
                <div class="flex justify-between"><span>Pending Approvals</span><span class="font-mono">{{ $ops['pending_approvals'] }}</span></div>
                <div class="flex justify-between"><span>Overdue SLA</span><span class="font-mono text-rose-600">{{ $ops['overdue_tickets'] }}</span></div>
                <div class="flex justify-between"><span>Unpicked &gt; 4h</span><span class="font-mono">{{ $ops['unpicked_over_4h'] }}</span></div>
            </div>
        </div>

        <div class="bv-card p-4">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-bv-text mb-3">Severity Distribution</h3>
            <div class="relative h-52 w-full" wire:ignore><canvas id="severityChart"></canvas></div>
        </div>

        <div class="bv-card p-4">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-bv-text mb-3">Status Funnel</h3>
            <div class="relative h-52 w-full" wire:ignore><canvas id="funnelChart"></canvas></div>
        </div>
    </div>

    {{-- Developer-wise Performance --}}
    <div class="bv-card overflow-hidden">
        <div class="px-4 py-3 border-b border-bv-border">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Developer Performance</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="bv-table-th">Developer</th>
                        <th class="bv-table-th text-right">Assigned</th>
                        <th class="bv-table-th text-right">Resolved</th>
                        <th class="bv-table-th text-right">Avg Resolve</th>
                        <th class="bv-table-th text-right">Median</th>
                        <th class="bv-table-th text-right">P90</th>
                        <th class="bv-table-th text-right">Reopens</th>
                        <th class="bv-table-th text-right">SLA Breaches</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($devPerformance as $row)
                        <tr>
                            <td class="bv-table-td font-medium">{{ $row['name'] }}</td>
                            <td class="bv-table-td text-right font-mono">{{ $row['assigned'] }}</td>
                            <td class="bv-table-td text-right font-mono">{{ $row['resolved'] }}</td>
                            <td class="bv-table-td text-right font-mono">{{ $row['avg_hours'] }}h</td>
                            <td class="bv-table-td text-right font-mono">{{ $row['median_hours'] }}h</td>
                            <td class="bv-table-td text-right font-mono">{{ $row['p90_hours'] }}h</td>
                            <td class="bv-table-td text-right font-mono">{{ $row['reopen_count'] }}</td>
                            <td class="bv-table-td text-right font-mono {{ $row['sla_breaches'] > 0 ? 'text-rose-600 font-semibold' : '' }}">{{ $row['sla_breaches'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="bv-table-td text-center py-6 text-bv-subtle">No developer data for current filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Release-wise Quality & QA Stats --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bv-card overflow-hidden">
            <div class="px-4 py-3 border-b border-bv-border">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Release-Wise Bug Density</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr>
                            <th class="bv-table-th">Release</th>
                            <th class="bv-table-th text-right">Bugs</th>
                            <th class="bv-table-th text-right">Time to 1st Bug</th>
                            <th class="bv-table-th text-right">24h / 48h / 7d</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($releaseStats as $r)
                            <tr>
                                <td class="bv-table-td">
                                    <span class="font-mono font-semibold text-bv-accent">{{ $r['version'] }}</span>
                                    <span class="block text-[11px] text-bv-subtle">{{ $r['project'] }} &middot; {{ $r['developer'] }}</span>
                                </td>
                                <td class="bv-table-td text-right font-mono">{{ $r['bugs_total'] }}</td>
                                <td class="bv-table-td text-right font-mono">{{ $r['time_to_first_bug_hours'] !== null ? $r['time_to_first_bug_hours'].'h' : '—' }}</td>
                                <td class="bv-table-td text-right font-mono">{{ $r['within_24h'] }} / {{ $r['within_48h'] }} / {{ $r['within_7d'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="bv-table-td text-center py-6 text-bv-subtle">No published releases.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bv-card overflow-hidden">
            <div class="px-4 py-3 border-b border-bv-border">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">QA Tester Statistics</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr>
                            <th class="bv-table-th">QA Tester</th>
                            <th class="bv-table-th text-right">Raised</th>
                            <th class="bv-table-th text-right">Invalid Rate</th>
                            <th class="bv-table-th text-right">Reverify Queue</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($qaStats as $q)
                            <tr>
                                <td class="bv-table-td font-medium">{{ $q['name'] }}</td>
                                <td class="bv-table-td text-right font-mono">{{ $q['raised'] }}</td>
                                <td class="bv-table-td text-right font-mono">{{ $q['invalid_rate'] }}%</td>
                                <td class="bv-table-td text-right font-mono">{{ $q['reverify_pending'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="bv-table-td text-center py-6 text-bv-subtle">No QA data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Bugverse 2.0: Severity Turnaround, Module Concentration & Approval Bottlenecks (Drill-Down) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="bv-card overflow-hidden">
            <div class="px-4 py-3 border-b border-bv-border">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Severity Turnaround (Drill-Down)</h2>
            </div>
            <table class="w-full">
                <thead>
                    <tr><th class="bv-table-th">Severity</th><th class="bv-table-th text-right">Count</th><th class="bv-table-th text-right">Avg Cycle</th><th class="bv-table-th text-right">P90</th></tr>
                </thead>
                <tbody>
                    @foreach($severityTurnaround as $st)
                        <tr class="hover:bg-bv-elevated/50 cursor-pointer" wire:click="$set('severity', '{{ $st['severity'] }}')">
                            <td class="bv-table-td"><x-severity-badge :severity="$st['severity']" /></td>
                            <td class="bv-table-td text-right font-mono">{{ $st['count'] }}</td>
                            <td class="bv-table-td text-right font-mono">{{ $st['avg'] }}h</td>
                            <td class="bv-table-td text-right font-mono">{{ $st['p90'] }}h</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="bv-card overflow-hidden">
            <div class="px-4 py-3 border-b border-bv-border">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Module Bug Concentration</h2>
            </div>
            <table class="w-full">
                <thead>
                    <tr><th class="bv-table-th">Module</th><th class="bv-table-th text-right">Total</th><th class="bv-table-th text-right">Open</th><th class="bv-table-th text-right">Crit/High</th></tr>
                </thead>
                <tbody>
                    @foreach($moduleConcentration as $mc)
                        <tr>
                            <td class="bv-table-td font-medium">{{ $mc['module_name'] }}</td>
                            <td class="bv-table-td text-right font-mono">{{ $mc['total'] }}</td>
                            <td class="bv-table-td text-right font-mono">{{ $mc['open'] }}</td>
                            <td class="bv-table-td text-right font-mono text-rose-600">{{ $mc['critical_high'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="bv-card overflow-hidden">
            <div class="px-4 py-3 border-b border-bv-border">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Approval Bottlenecks</h2>
            </div>
            <table class="w-full">
                <thead>
                    <tr><th class="bv-table-th">Step</th><th class="bv-table-th text-right">Total</th><th class="bv-table-th text-right">Pending</th><th class="bv-table-th text-right">Avg Wait</th></tr>
                </thead>
                <tbody>
                    @forelse($approvalBottlenecks as $ab)
                        <tr>
                            <td class="bv-table-td font-medium">{{ $ab['step_name'] }}</td>
                            <td class="bv-table-td text-right font-mono">{{ $ab['total'] }}</td>
                            <td class="bv-table-td text-right font-mono">{{ $ab['pending'] }}</td>
                            <td class="bv-table-td text-right font-mono">{{ $ab['avg_wait_hours'] }}h</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="bv-table-td text-center py-6 text-bv-subtle">No approval data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function() {
    function initAnalyticsCharts() {
        if (!window.Chart) {
            setTimeout(initAnalyticsCharts, 100);
            return;
        }
        const sevCtx = document.getElementById('severityChart');
        if (sevCtx) {
            const existingSev = Chart.getChart(sevCtx);
            if (existingSev) existingSev.destroy();
            const sevData = @json($metrics['severity_distribution']);
            new Chart(sevCtx, {
                type: 'doughnut',
                data: {
                    labels: Object.keys(sevData),
                    datasets: [{ data: Object.values(sevData), backgroundColor: ['#DC2626', '#EA580C', '#D97706', '#5B5BD6'], borderWidth: 0 }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } } }
            });
        }

        const funCtx = document.getElementById('funnelChart');
        if (funCtx) {
            const existingFun = Chart.getChart(funCtx);
            if (existingFun) existingFun.destroy();
            const funData = @json($metrics['status_funnel']);
            const statusLabels = @json(\App\Models\Ticket::STATUS_LABELS);
            new Chart(funCtx, {
                type: 'bar',
                data: {
                    labels: Object.keys(funData).map(k => statusLabels[k] || k),
                    datasets: [{ label: 'Tickets', data: Object.values(funData), backgroundColor: '#5B5BD6', borderRadius: 4 }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } } }, x: { ticks: { font: { size: 9 } } } }
                }
            });
        }
    }
    document.addEventListener('DOMContentLoaded', initAnalyticsCharts);
    document.addEventListener('livewire:navigated', initAnalyticsCharts);
})();
</script>
@endpush
