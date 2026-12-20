<?php

namespace App\Livewire;

use App\Models\ApprovalRequest;
use App\Models\Project;
use App\Models\RecentlyViewedTicket;
use App\Models\Release;
use App\Models\Ticket;
use App\Services\WorkflowEngineService;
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

    public function render(WorkflowEngineService $workflowEngine)
    {
        $user = auth()->user();

        $assignedToMe = Ticket::query()
            ->where('current_assignee_id', $user->id)
            ->where('status', '!=', Ticket::STATUS_CLOSED)
            ->with('project:id,code,name')
            ->orderByRaw("FIELD(severity, 'critical', 'high', 'medium', 'low')")
            ->latest('updated_at')
            ->limit(12)
            ->get();

        $immediateAttention = $assignedToMe->filter(fn (Ticket $t) => in_array($t->severity, ['critical', 'high'], true) || $t->isSlaBreached());

        $upcomingSla = Ticket::query()
            ->where(fn ($q) => $q->where('current_assignee_id', $user->id)->orWhere('raised_by', $user->id))
            ->where('status', '!=', Ticket::STATUS_CLOSED)
            ->whereNotNull('sla_due_at')
            ->with('project:id,code')
            ->orderBy('sla_due_at')
            ->limit(6)
            ->get();

        $reverificationQueue = Ticket::query()
            ->where('raised_by', $user->id)
            ->where('status', Ticket::STATUS_REVERIFICATION)
            ->with(['project:id,code,name', 'assignee:id,name,avatar_color'])
            ->latest('resolved_at')
            ->limit(8)
            ->get();

        $raisedByMe = Ticket::query()
            ->where('raised_by', $user->id)
            ->where('status', '!=', Ticket::STATUS_CLOSED)
            ->with('project:id,code,name')
            ->latest()
            ->limit(8)
            ->get();

        $pendingApprovals = ApprovalRequest::query()
            ->where('status', 'pending')
            ->with(['ticket.project', 'currentStep'])
            ->get()
            ->filter(fn ($req) => $workflowEngine->canUserActOnRequest($user, $req));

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
            ->when(! $user->hasScopedPermission('project.manage_all'), fn ($q) => $q->whereIn('project_id', $user->projectMemberships()->pluck('project_id')))
            ->with('project:id,code,name')
            ->latest('published_at')
            ->limit(4)
            ->get();

        $accessibleProjects = $user->hasScopedPermission('project.manage_all')
            ? Project::orderBy('name')->get(['id', 'code', 'name'])
            : $user->projects()->orderBy('name')->get(['projects.id', 'projects.code', 'projects.name']);

        $pinnedProjectIds = (array) $user->pref('pinned_projects', []);
        $pinnedProjects = $accessibleProjects->whereIn('id', $pinnedProjectIds);
        $shortcuts = (array) $user->pref('personal_shortcuts', []);

        return view('livewire.my-workspace', [
            'immediateAttention' => $immediateAttention,
            'assignedToMe' => $assignedToMe,
            'upcomingSla' => $upcomingSla,
            'reverificationQueue' => $reverificationQueue,
            'raisedByMe' => $raisedByMe,
            'pendingApprovals' => $pendingApprovals,
            'recentlyViewed' => $recentlyViewed,
            'unreadMentions' => $unreadMentions,
            'recentReleases' => $recentReleases,
            'accessibleProjects' => $accessibleProjects,
            'pinnedProjects' => $pinnedProjects,
            'pinnedProjectIds' => $pinnedProjectIds,
            'shortcuts' => $shortcuts,
        ]);
    }
}
