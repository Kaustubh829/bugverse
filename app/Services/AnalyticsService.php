<?php

namespace App\Services;

use App\Models\ApprovalRequest;
use App\Models\Release;
use App\Models\Ticket;
use App\Models\TicketStatusHistory;
use App\Models\TicketValidation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Computes real-time analytics from actual ticket, status-history, validation, and release records.
 *
 * Calculation & Edge-Case Rules:
 * - Zero denominators: All rates (reopen_rate, invalid_rate) return 0.0 when denominator is 0.
 * - Reopened tickets / repeated resolution cycles:
 *   - Time to Resolve uses the latest `validated_at` (or `picked_at` if skipped) to `resolved_at` (or latest resolution timestamp in history).
 *   - Reopen Rate = count of tickets with `reopen_count > 0` (or total reopen events) / total resolved+closed tickets * 100.
 *   - Invalid Rate = tickets marked invalid / total raised tickets * 100.
 * - Percentiles (Average, Median/P50, P90): computed in hours on non-null durations.
 */
class AnalyticsService
{
    public function applyFilters(Builder $query, User $user, array $filters = []): Builder
    {
        if (! $user->hasScopedPermission('project.manage_all')) {
            $projectIds = $user->projectMemberships()->pluck('project_id');
            $query->whereIn('project_id', $projectIds);
        }

        if (! $user->hasScopedPermission('dashboard.view_all')) {
            $query->where(function ($q) use ($user) {
                $q->where('raised_by', $user->id)
                    ->orWhere('current_assignee_id', $user->id);
            });
        }

        if (! empty($filters['project_id'])) {
            $query->where('project_id', (int) $filters['project_id']);
        }
        if (! empty($filters['developer_id'])) {
            $query->where('current_assignee_id', (int) $filters['developer_id']);
        }
        if (! empty($filters['tester_id'])) {
            $query->where('raised_by', (int) $filters['tester_id']);
        }
        if (! empty($filters['severity'])) {
            $query->where('severity', $filters['severity']);
        }
        if (! empty($filters['module_id'])) {
            $query->where('module_id', (int) $filters['module_id']);
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query;
    }

    public function getTurnaroundMetrics(User $user, array $filters = []): array
    {
        $tickets = $this->applyFilters(Ticket::query(), $user, $filters)
            ->where('status', '!=', Ticket::STATUS_DRAFT)
            ->get([
                'id', 'status', 'severity', 'raised_by', 'current_assignee_id',
                'reopen_count', 'raised_at', 'picked_at', 'validated_at',
                'resolved_at', 'closed_at', 'sla_due_at', 'created_at',
            ]);

        $pickHours = [];
        $validateHours = [];
        $resolveHours = [];
        $reverifyHours = [];
        $cycleHours = [];

        $reopenedTickets = 0;
        $resolvedOrClosed = 0;
        $invalidCount = 0;
        $slaBreaches = 0;
        $aging = ['0-2d' => 0, '3-7d' => 0, '8+d' => 0];

        foreach ($tickets as $t) {
            $raised = $t->raised_at ?? $t->created_at;
            if ($t->picked_at && $raised) {
                $pickHours[] = max(0, $raised->diffInMinutes($t->picked_at) / 60);
            }
            if ($t->validated_at && $t->picked_at) {
                $validateHours[] = max(0, $t->picked_at->diffInMinutes($t->validated_at) / 60);
            }
            $resolveStart = $t->validated_at ?? $t->picked_at;
            if ($t->resolved_at && $resolveStart) {
                $resolveHours[] = max(0, $resolveStart->diffInMinutes($t->resolved_at) / 60);
            }
            if ($t->closed_at && $t->resolved_at) {
                $reverifyHours[] = max(0, $t->resolved_at->diffInMinutes($t->closed_at) / 60);
            }
            if ($t->closed_at && $raised) {
                $cycleHours[] = max(0, $raised->diffInMinutes($t->closed_at) / 60);
            }

            if ($t->reopen_count > 0) {
                $reopenedTickets++;
            }
            if (in_array($t->status, [Ticket::STATUS_RESOLVED, Ticket::STATUS_REVERIFICATION, Ticket::STATUS_CLOSED], true) || $t->resolved_at) {
                $resolvedOrClosed++;
            }
            if ($t->status === Ticket::STATUS_INVALID) {
                $invalidCount++;
            }
            if ($t->isSlaBreached()) {
                $slaBreaches++;
            }

            if ($t->status !== Ticket::STATUS_CLOSED && $raised) {
                $days = $raised->diffInDays(now());
                if ($days <= 2) {
                    $aging['0-2d']++;
                } elseif ($days <= 7) {
                    $aging['3-7d']++;
                } else {
                    $aging['8+d']++;
                }
            }
        }

        $total = $tickets->count();
        $invalidValidations = TicketValidation::whereIn('ticket_id', $tickets->pluck('id'))
            ->where('result', 'invalid')
            ->distinct('ticket_id')
            ->count('ticket_id');
        $totalInvalid = max($invalidCount, $invalidValidations);

        return [
            'total' => $total,
            'open_active' => $tickets->whereNotIn('status', [Ticket::STATUS_CLOSED])->count(),
            'resolved_or_closed' => $resolvedOrClosed,
            'closed' => $tickets->where('status', Ticket::STATUS_CLOSED)->count(),
            'reopened_tickets' => $reopenedTickets,
            'reopen_rate' => $resolvedOrClosed > 0 ? round(($reopenedTickets / $resolvedOrClosed) * 100, 1) : 0.0,
            'invalid_count' => $totalInvalid,
            'invalid_rate' => $total > 0 ? round(($totalInvalid / $total) * 100, 1) : 0.0,
            'sla_breaches' => $slaBreaches,
            'time_to_pick' => $this->stats($pickHours),
            'time_to_validate' => $this->stats($validateHours),
            'time_to_resolve' => $this->stats($resolveHours),
            'time_to_reverify' => $this->stats($reverifyHours),
            'total_cycle_time' => $this->stats($cycleHours),
            'aging' => $aging,
            'status_funnel' => $tickets->groupBy('status')->map->count()->toArray(),
            'severity_distribution' => $tickets->groupBy('severity')->map->count()->toArray(),
        ];
    }

    public function getDeveloperPerformance(User $user, array $filters = []): Collection
    {
        $tickets = $this->applyFilters(Ticket::query(), $user, $filters)
            ->whereNotNull('current_assignee_id')
            ->with('assignee:id,name,email,avatar_color')
            ->get();

        return $tickets->groupBy('current_assignee_id')->map(function (Collection $devTickets) {
            $dev = $devTickets->first()->assignee;
            $resolveHours = [];
            $slaBreaches = 0;
            $resolved = 0;
            $reopens = 0;

            foreach ($devTickets as $t) {
                if ($t->resolved_at && ($t->validated_at ?? $t->picked_at)) {
                    $start = $t->validated_at ?? $t->picked_at;
                    $resolveHours[] = max(0, $start->diffInMinutes($t->resolved_at) / 60);
                }
                if ($t->resolved_at || in_array($t->status, [Ticket::STATUS_RESOLVED, Ticket::STATUS_REVERIFICATION, Ticket::STATUS_CLOSED], true)) {
                    $resolved++;
                }
                $reopens += $t->reopen_count;
                if ($t->isSlaBreached()) {
                    $slaBreaches++;
                }
            }

            $stats = $this->stats($resolveHours);

            return [
                'developer_id' => $dev?->id,
                'name' => $dev?->name ?? 'Unknown',
                'assigned' => $devTickets->count(),
                'resolved' => $resolved,
                'avg_hours' => $stats['avg'],
                'median_hours' => $stats['median'],
                'p90_hours' => $stats['p90'],
                'reopen_count' => $reopens,
                'sla_breaches' => $slaBreaches,
            ];
        })->sortByDesc('assigned')->values();
    }

    public function getQaStats(User $user, array $filters = []): Collection
    {
        $tickets = $this->applyFilters(Ticket::query(), $user, $filters)
            ->with('raiser:id,name,email')
            ->get();

        return $tickets->groupBy('raised_by')->map(function (Collection $qaTickets) {
            $qa = $qaTickets->first()->raiser;
            $total = $qaTickets->count();
            $invalid = $qaTickets->where('status', Ticket::STATUS_INVALID)->count();
            $reverifyPending = $qaTickets->where('status', Ticket::STATUS_REVERIFICATION)->count();

            return [
                'tester_id' => $qa?->id,
                'name' => $qa?->name ?? 'Unknown',
                'raised' => $total,
                'invalid' => $invalid,
                'invalid_rate' => $total > 0 ? round(($invalid / $total) * 100, 1) : 0.0,
                'reverify_pending' => $reverifyPending,
                'closed' => $qaTickets->where('status', Ticket::STATUS_CLOSED)->count(),
            ];
        })->sortByDesc('raised')->values();
    }

    public function getReleaseAnalytics(User $user, array $filters = []): Collection
    {
        $query = Release::query()->where('status', 'published')->with(['project:id,name,code', 'developer:id,name', 'raisedTickets']);

        if (! $user->hasScopedPermission('project.manage_all')) {
            $query->whereIn('project_id', $user->projectMemberships()->pluck('project_id'));
        }
        if (! empty($filters['project_id'])) {
            $query->where('project_id', (int) $filters['project_id']);
        }
        if (! empty($filters['developer_id'])) {
            $query->where('developer_id', (int) $filters['developer_id']);
        }

        return $query->orderByDesc('published_at')->limit(20)->get()->map(function (Release $r) {
            $pub = $r->published_at ?? $r->created_at;
            $tickets = $r->raisedTickets;
            $firstBug = $tickets->sortBy('raised_at')->first();
            $firstBugHours = ($firstBug && ($firstBug->raised_at ?? $firstBug->created_at) && $pub)
                ? round(max(0, $pub->diffInMinutes($firstBug->raised_at ?? $firstBug->created_at) / 60), 1)
                : null;

            $within24h = $tickets->filter(fn ($t) => ($t->raised_at ?? $t->created_at)->lte($pub->copy()->addHours(24)))->count();
            $within48h = $tickets->filter(fn ($t) => ($t->raised_at ?? $t->created_at)->lte($pub->copy()->addHours(48)))->count();
            $within7d = $tickets->filter(fn ($t) => ($t->raised_at ?? $t->created_at)->lte($pub->copy()->addDays(7)))->count();

            return [
                'release_id' => $r->id,
                'version' => $r->version,
                'title' => $r->title,
                'project' => $r->project?->name,
                'developer' => $r->developer?->name,
                'published_at' => $pub?->format('Y-m-d H:i'),
                'bugs_total' => $tickets->count(),
                'time_to_first_bug_hours' => $firstBugHours,
                'within_24h' => $within24h,
                'within_48h' => $within48h,
                'within_7d' => $within7d,
            ];
        });
    }

    public function getTrendSeries(User $user, array $filters = [], int $days = 14): array
    {
        $start = now()->subDays($days - 1)->startOfDay();
        $tickets = $this->applyFilters(Ticket::query(), $user, $filters)
            ->where('created_at', '>=', $start)
            ->get(['created_at', 'closed_at', 'status']);

        $labels = [];
        $raised = [];
        $closed = [];

        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i);
            $key = $day->format('Y-m-d');
            $labels[] = $day->format('M d');
            $raised[] = $tickets->filter(fn ($t) => $t->created_at->format('Y-m-d') === $key)->count();
            $closed[] = $tickets->filter(fn ($t) => $t->closed_at && $t->closed_at->format('Y-m-d') === $key)->count();
        }

        return ['labels' => $labels, 'raised' => $raised, 'closed' => $closed];
    }

    public function getOperationalCounts(User $user, array $filters = []): array
    {
        $base = $this->applyFilters(Ticket::query(), $user, $filters);

        return [
            'pending_approvals' => ApprovalRequest::where('status', 'pending')->count(),
            'overdue_tickets' => (clone $base)->where('status', '!=', Ticket::STATUS_CLOSED)
                ->whereNotNull('sla_due_at')->where('sla_due_at', '<', now())->count(),
            'unpicked_over_4h' => (clone $base)->where('status', Ticket::STATUS_OPEN)
                ->where('raised_at', '<', now()->subHours(4))->count(),
            'reverification_pending' => (clone $base)->where('status', Ticket::STATUS_REVERIFICATION)->count(),
        ];
    }

    public function getSeverityTurnaround(User $user, array $filters = []): Collection
    {
        $tickets = $this->applyFilters(Ticket::query(), $user, $filters)
            ->where('status', '!=', Ticket::STATUS_DRAFT)
            ->get(['severity', 'raised_at', 'closed_at', 'created_at']);

        return $tickets->groupBy('severity')->map(function (Collection $group, string $severity) {
            $cycle = [];
            foreach ($group as $t) {
                $raised = $t->raised_at ?? $t->created_at;
                if ($t->closed_at && $raised) {
                    $cycle[] = max(0, $raised->diffInMinutes($t->closed_at) / 60);
                }
            }

            return array_merge(['severity' => $severity, 'count' => $group->count()], $this->stats($cycle));
        })->values();
    }

    public function getModuleConcentration(User $user, array $filters = []): Collection
    {
        return $this->applyFilters(Ticket::query(), $user, $filters)
            ->with('module:id,name')
            ->get(['module_id', 'status', 'severity'])
            ->groupBy('module_id')
            ->map(function (Collection $group) {
                $mod = $group->first()->module;

                return [
                    'module_id' => $mod?->id,
                    'module_name' => $mod?->name ?? 'Unassigned',
                    'total' => $group->count(),
                    'open' => $group->whereNotIn('status', [Ticket::STATUS_CLOSED])->count(),
                    'critical_high' => $group->whereIn('severity', ['critical', 'high'])->count(),
                ];
            })
            ->sortByDesc('total')
            ->take(10)
            ->values();
    }

    public function getApprovalBottlenecks(): Collection
    {
        return ApprovalRequest::query()
            ->with('currentStep:id,step_name')
            ->get(['id', 'current_step_id', 'status', 'created_at', 'completed_at'])
            ->groupBy('current_step_id')
            ->map(function (Collection $group) {
                $step = $group->first()->currentStep;
                $waitHours = $group->map(fn ($r) => $r->created_at->diffInMinutes($r->completed_at ?? now()) / 60)->all();

                return [
                    'step_name' => $step?->step_name ?? 'Approval Step',
                    'total' => $group->count(),
                    'pending' => $group->where('status', 'pending')->count(),
                    'avg_wait_hours' => $this->stats($waitHours)['avg'],
                ];
            })
            ->values();
    }

    private function stats(array $values): array
    {
        if (empty($values)) {
            return ['avg' => 0.0, 'median' => 0.0, 'p90' => 0.0];
        }

        sort($values);
        $count = count($values);
        $avg = round(array_sum($values) / $count, 1);

        $mid = intdiv($count, 2);
        $median = $count % 2 === 0
            ? round(($values[$mid - 1] + $values[$mid]) / 2, 1)
            : round($values[$mid], 1);

        $p90Index = (int) ceil(0.9 * $count) - 1;
        $p90 = round($values[max(0, min($count - 1, $p90Index))], 1);

        return ['avg' => $avg, 'median' => $median, 'p90' => $p90];
    }
}
