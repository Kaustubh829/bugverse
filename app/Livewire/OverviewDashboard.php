<?php

namespace App\Livewire;

use App\Models\ApprovalRequest;
use App\Models\Release;
use App\Models\Ticket;
use App\Services\AnalyticsService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'Overview'])]
class OverviewDashboard extends Component
{
    public function render(AnalyticsService $analytics)
    {
        $user = auth()->user();
        $activeProjectId = session('active_project_id');
        $filters = $activeProjectId ? ['project_id' => $activeProjectId] : [];

        $metrics = $analytics->getTurnaroundMetrics($user, $filters);
        $ops = $analytics->getOperationalCounts($user, $filters);
        $trend = $analytics->getTrendSeries($user, $filters, 14);

        $recentTickets = $analytics->applyFilters(Ticket::query(), $user, $filters)
            ->with(['project:id,code,name', 'assignee:id,name,avatar_color', 'raiser:id,name'])
            ->latest()
            ->limit(8)
            ->get();

        $recentReleases = Release::query()
            ->where('status', 'published')
            ->when($activeProjectId, fn ($q) => $q->where('project_id', $activeProjectId))
            ->when(! $user->hasScopedPermission('project.manage_all'), fn ($q) => $q->whereIn('project_id', $user->projectMemberships()->pluck('project_id')))
            ->with(['project:id,code,name', 'developer:id,name'])
            ->latest('published_at')
            ->limit(4)
            ->get();

        $pendingApprovalsCount = $user->hasScopedPermission('approval.view', $activeProjectId)
            ? ApprovalRequest::where('status', 'pending')->count()
            : 0;

        return view('livewire.overview-dashboard', [
            'metrics' => $metrics,
            'ops' => $ops,
            'trend' => $trend,
            'recentTickets' => $recentTickets,
            'recentReleases' => $recentReleases,
            'pendingApprovalsCount' => $pendingApprovalsCount,
        ]);
    }
}
