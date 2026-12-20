<?php

namespace App\Livewire\Analytics;

use App\Models\Project;
use App\Models\ProjectModule;
use App\Models\User;
use App\Services\AnalyticsService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'Analytics & Reports'])]
class AnalyticsDashboard extends Component
{
    public string $viewTab = 'turnaround';
    public string $projectId = '';
    public string $developerId = '';
    public string $testerId = '';
    public string $severity = '';
    public string $moduleId = '';
    public string $dateFrom = '';
    public string $dateTo = '';

    public function mount(): void
    {
        if (! auth()->user()->hasScopedPermission('dashboard.view')) {
            abort(403);
        }
        $this->projectId = (string) (session('active_project_id') ?? '');
    }

    public function resetFilters(): void
    {
        $this->reset(['projectId', 'developerId', 'testerId', 'severity', 'moduleId', 'dateFrom', 'dateTo']);
    }

    public function render(AnalyticsService $analytics)
    {
        $user = auth()->user();
        $filters = array_filter([
            'project_id' => $this->projectId,
            'developer_id' => $this->developerId,
            'tester_id' => $this->testerId,
            'severity' => $this->severity,
            'module_id' => $this->moduleId,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
        ]);

        $metrics = $analytics->getTurnaroundMetrics($user, $filters);
        $devPerformance = $analytics->getDeveloperPerformance($user, $filters);
        $qaStats = $analytics->getQaStats($user, $filters);
        $releaseStats = $analytics->getReleaseAnalytics($user, $filters);
        $ops = $analytics->getOperationalCounts($user, $filters);
        $trend = $analytics->getTrendSeries($user, $filters, 14);
        $severityTurnaround = $analytics->getSeverityTurnaround($user, $filters);
        $moduleConcentration = $analytics->getModuleConcentration($user, $filters);
        $approvalBottlenecks = $analytics->getApprovalBottlenecks();

        $projects = $user->hasScopedPermission('project.manage_all')
            ? Project::orderBy('name')->get(['id', 'code', 'name'])
            : $user->projects()->orderBy('name')->get(['projects.id', 'projects.code', 'projects.name']);

        $modules = $this->projectId ? ProjectModule::where('project_id', (int) $this->projectId)->get() : collect();

        return view('livewire.analytics.analytics-dashboard', [
            'metrics' => $metrics,
            'devPerformance' => $devPerformance,
            'qaStats' => $qaStats,
            'releaseStats' => $releaseStats,
            'ops' => $ops,
            'trend' => $trend,
            'severityTurnaround' => $severityTurnaround,
            'moduleConcentration' => $moduleConcentration,
            'approvalBottlenecks' => $approvalBottlenecks,
            'projects' => $projects,
            'modules' => $modules,
            'users' => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'exportQuery' => http_build_query($filters),
        ]);
    }
}
