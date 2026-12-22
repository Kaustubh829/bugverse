<?php

namespace App\Livewire;

use App\Models\ApprovalRequest;
use App\Models\AutomationLog;
use App\Models\LoginAudit;
use App\Models\Project;
use App\Models\RecentlyViewedTicket;
use App\Models\Release;
use App\Models\ReleaseTestCase;
use App\Models\Ticket;
use App\Services\TicketLifecycleService;
use App\Services\WorkflowEngineService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'My Workspace'])]
class MyWorkspace extends Component
{
    public string $shortcutLabel = '';
    public string $shortcutUrl = '';
    public bool $showAddShortcut = false;

    public function togglePinProject(int $projectId): void
    {
        $user = auth()->user();
        if (! $user->canAccessProject($projectId)) {
            abort(403);
        }

        $prefs = $user->preferences ?? [];
        $pinned = collect($prefs['pinned_projects'] ?? [])->map(fn ($id) => (int) $id);
        $pinned = $pinned->contains($projectId)
            ? $pinned->reject(fn ($id) => $id === $projectId)
            : $pinned->push($projectId);

        $prefs['pinned_projects'] = $pinned->values()->all();
        $user->update(['preferences' => $prefs]);
    }

    public function addShortcut(): void
    {
        $this->validate([
            'shortcutLabel' => ['required', 'string', 'max:40'],
            'shortcutUrl' => ['required', 'string', 'max:200', 'starts_with:/'],
        ]);

        $user = auth()->user();
        $prefs = $user->preferences ?? [];
        $shortcuts = $prefs['personal_shortcuts'] ?? [];
        $shortcuts[] = ['label' => $this->shortcutLabel, 'url' => $this->shortcutUrl];
        $prefs['personal_shortcuts'] = array_slice($shortcuts, 0, 8);
        $user->update(['preferences' => $prefs]);

        $this->reset(['shortcutLabel', 'shortcutUrl', 'showAddShortcut']);
        $this->dispatch('toast', message: 'Shortcut added.');
    }

    public function removeShortcut(int $index): void
    {
        $user = auth()->user();
        $prefs = $user->preferences ?? [];
        $shortcuts = $prefs['personal_shortcuts'] ?? [];
        unset($shortcuts[$index]);
        $prefs['personal_shortcuts'] = array_values($shortcuts);
        $user->update(['preferences' => $prefs]);
    }

    public function quickApprove(int $requestId, WorkflowEngineService $engine): void
    {
        $req = ApprovalRequest::with(['ticket', 'currentStep'])->findOrFail($requestId);
        if (! $engine->canUserActOnRequest(auth()->user(), $req)) {
            abort(403);
        }
        $engine->act($req, auth()->user(), 'approved', 'Quick approved from My Workspace');
        $this->dispatch('toast', message: "{$req->ticket->ticket_no} approved.");
    }

    public function quickPick(int $ticketId, TicketLifecycleService $lifecycle): void
    {
        $ticket = Ticket::findOrFail($ticketId);
        $user = auth()->user();
        if (! $user->canAccessProject($ticket->project_id) || ! $user->hasScopedPermission('ticket.pick', $ticket->project_id)) {
            abort(403);
        }
        try {
            $lifecycle->pickTicket($ticket, $user);
            $this->dispatch('toast', message: "Picked {$ticket->ticket_no}.");
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function quickReverifyPass(int $ticketId, TicketLifecycleService $lifecycle): void
    {
        $ticket = Ticket::findOrFail($ticketId);
        $user = auth()->user();
        if (! $user->canAccessProject($ticket->project_id) || ! $user->hasScopedPermission('ticket.reverify', $ticket->project_id)) {
            abort(403);
        }
        try {
            $lifecycle->reverifyTicket($ticket, $user, true, 'Quick verified from My Workspace');
            $this->dispatch('toast', message: "{$ticket->ticket_no} verified and closed.");
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function quickInvalidDecision(int $ticketId, string $decision, TicketLifecycleService $lifecycle): void
    {
        $ticket = Ticket::findOrFail($ticketId);
        $user = auth()->user();
        if (! $user->canAccessProject($ticket->project_id) || ! $user->hasScopedPermission('ticket.invalid_decision', $ticket->project_id)) {
            abort(403);
        }
        try {
            $lifecycle->qaHeadInvalidDecision($ticket, $user, $decision, 'Quick decision from My Workspace');
            $this->dispatch('toast', message: "{$ticket->ticket_no} updated.");
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function render(WorkflowEngineService $workflowEngine)
    {
        $user = auth()->user();
        $accessibleIds = $user->hasScopedPermission('project.manage_all')
            ? Project::pluck('id')
            : $user->projectMemberships()->pluck('project_id');

        // Permission-driven capability flags (never hardcoded role names)
        $isDevFocus = $user->hasScopedPermission('ticket.pick') || $user->hasScopedPermission('ticket.resolve');
        $isQaFocus = $user->hasScopedPermission('ticket.create') || $user->hasScopedPermission('ticket.reverify');
        $isApproverFocus = $user->hasScopedPermission('approval.act') || $user->hasScopedPermission('ticket.invalid_decision');
        $isAdminFocus = $user->hasScopedPermission('user.manage') || $user->hasScopedPermission('audit.view');

        $assignedToMe = Ticket::query()
            ->where('current_assignee_id', $user->id)
            ->where('status', '!=', Ticket::STATUS_CLOSED)
            ->with('project:id,code,name')
            ->orderByRaw("FIELD(severity, 'critical', 'high', 'medium', 'low')")
            ->latest('updated_at')
            ->limit(10)
            ->get();

        $immediateAttention = $assignedToMe->filter(fn (Ticket $t) => in_array($t->severity, ['critical', 'high'], true) || $t->isSlaBreached());

        $unpickedTickets = $isDevFocus
            ? Ticket::query()
                ->whereIn('project_id', $accessibleIds)
                ->whereIn('status', [Ticket::STATUS_OPEN, Ticket::STATUS_REOPENED])
                ->whereNull('current_assignee_id')
                ->with('project:id,code')
                ->orderByRaw("FIELD(severity, 'critical', 'high', 'medium', 'low')")
                ->limit(6)
                ->get()
            : collect();

        $draftReleases = $isDevFocus
            ? Release::where('developer_id', $user->id)->where('status', 'draft')->with('project:id,code')->limit(4)->get()
            : collect();

        $reverificationQueue = $isQaFocus
            ? Ticket::query()
                ->whereIn('project_id', $accessibleIds)
                ->where('status', Ticket::STATUS_REVERIFICATION)
                ->with(['project:id,code,name', 'assignee:id,name'])
                ->latest('resolved_at')
                ->limit(8)
                ->get()
            : collect();

        $failedTestCases = $isQaFocus
            ? ReleaseTestCase::query()
                ->where('status', 'failed')
                ->whereHas('release', fn ($q) => $q->whereIn('project_id', $accessibleIds))
                ->with('release:id,version')
                ->latest('updated_at')
                ->limit(5)
                ->get()
            : collect();

        $invalidDecisions = $user->hasScopedPermission('ticket.invalid_decision')
            ? Ticket::query()
                ->whereIn('project_id', $accessibleIds)
                ->where('status', Ticket::STATUS_INVALID)
                ->with(['project:id,code', 'assignee:id,name'])
                ->limit(6)
                ->get()
            : collect();

        $pendingApprovals = $isApproverFocus
            ? ApprovalRequest::query()
                ->where('status', 'pending')
                ->with(['ticket.project', 'currentStep'])
                ->get()
                ->filter(fn ($req) => $workflowEngine->canUserActOnRequest($user, $req))
            : collect();

        $upcomingSla = Ticket::query()
            ->where(fn ($q) => $q->where('current_assignee_id', $user->id)->orWhere('raised_by', $user->id))
            ->where('status', '!=', Ticket::STATUS_CLOSED)
            ->whereNotNull('sla_due_at')
            ->with('project:id,code')
            ->orderBy('sla_due_at')
            ->limit(6)
            ->get();

        $recentlyViewed = RecentlyViewedTicket::query()
            ->where('user_id', $user->id)
            ->with('ticket.project:id,code')
            ->latest('viewed_at')
            ->limit(6)
            ->get()
            ->pluck('ticket')
            ->filter();

        $unreadMentions = $user->unreadNotifications()
            ->whereIn('data->event_key', ['group_mention', 'ticket_reopened', 'ticket_invalid'])
            ->latest()
            ->limit(5)
            ->get();

        $recentReleases = Release::query()
            ->where('status', 'published')
            ->whereIn('project_id', $accessibleIds)
            ->with('project:id,code,name')
            ->latest('published_at')
            ->limit(4)
            ->get();

        $adminOps = $isAdminFocus ? [
            'failed_jobs' => DB::table('failed_jobs')->count(),
            'failed_logins_24h' => LoginAudit::whereIn('status', ['failed', 'locked', '2fa_failed'])->where('created_at', '>=', now()->subDay())->count(),
            'automation_failures_24h' => AutomationLog::where('status', 'failed')->where('executed_at', '>=', now()->subDay())->count(),
        ] : null;

        $accessibleProjects = $user->hasScopedPermission('project.manage_all')
            ? Project::orderBy('name')->get(['id', 'code', 'name'])
            : $user->projects()->orderBy('name')->get(['projects.id', 'projects.code', 'projects.name']);

        $pinnedProjectIds = (array) $user->pref('pinned_projects', []);

        return view('livewire.my-workspace', [
            'isDevFocus' => $isDevFocus,
            'isQaFocus' => $isQaFocus,
            'isApproverFocus' => $isApproverFocus,
            'isAdminFocus' => $isAdminFocus,
            'immediateAttention' => $immediateAttention,
            'assignedToMe' => $assignedToMe,
            'unpickedTickets' => $unpickedTickets,
            'draftReleases' => $draftReleases,
            'reverificationQueue' => $reverificationQueue,
            'failedTestCases' => $failedTestCases,
            'invalidDecisions' => $invalidDecisions,
            'pendingApprovals' => $pendingApprovals,
            'upcomingSla' => $upcomingSla,
            'recentlyViewed' => $recentlyViewed,
            'unreadMentions' => $unreadMentions,
            'recentReleases' => $recentReleases,
            'adminOps' => $adminOps,
            'accessibleProjects' => $accessibleProjects,
            'pinnedProjects' => $accessibleProjects->whereIn('id', $pinnedProjectIds),
            'pinnedProjectIds' => $pinnedProjectIds,
            'shortcuts' => (array) $user->pref('personal_shortcuts', []),
        ]);
    }
}
