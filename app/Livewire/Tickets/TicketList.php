<?php

namespace App\Livewire\Tickets;

use App\Models\Project;
use App\Models\SavedFilter;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketLifecycleService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['title' => 'Tickets'])]
class TicketList extends Component
{
    use WithPagination;

    public bool $onlyMine = false;
    public string $search = '';
    public string $projectId = '';
    public string $status = '';
    public string $severity = '';
    public string $assigneeId = '';
    public string $raiserId = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public string $sortBy = 'newest';
    public bool $onlyBookmarked = false;
    public bool $onlyWatched = false;

    public array $selectedIds = [];
    public ?int $previewTicketId = null;
    public array $visibleColumns = ['status', 'severity', 'assignee', 'reporter', 'raised'];
    public string $newFilterName = '';
    public bool $showSaveFilter = false;

    public function openPreview(int $ticketId): void
    {
        $ticket = Ticket::findOrFail($ticketId);
        if (! auth()->user()->canAccessProject($ticket->project_id)) {
            abort(403);
        }
        $this->previewTicketId = $ticketId;
    }

    public function closePreview(): void
    {
        $this->previewTicketId = null;
    }

    public function toggleColumn(string $col): void
    {
        if (in_array($col, $this->visibleColumns, true)) {
            $this->visibleColumns = array_values(array_diff($this->visibleColumns, [$col]));
        } else {
            $this->visibleColumns[] = $col;
        }
    }

    public function mount(): void
    {
        $this->onlyMine = request()->routeIs('tickets.mine');
        $this->projectId = (string) (request()->query('project') ?? session('active_project_id') ?? '');
    }

    public function updating($property): void
    {
        if (in_array($property, ['search', 'projectId', 'status', 'severity', 'assigneeId', 'raiserId', 'dateFrom', 'dateTo', 'sortBy'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'status', 'severity', 'assigneeId', 'raiserId', 'dateFrom', 'dateTo']);
        $this->sortBy = 'newest';
        $this->resetPage();
    }

    public function saveFilter(): void
    {
        $this->validate(['newFilterName' => ['required', 'string', 'max:60']]);

        SavedFilter::create([
            'user_id' => auth()->id(),
            'name' => $this->newFilterName,
            'scope' => 'tickets',
            'filters' => [
                'search' => $this->search,
                'projectId' => $this->projectId,
                'status' => $this->status,
                'severity' => $this->severity,
                'assigneeId' => $this->assigneeId,
                'raiserId' => $this->raiserId,
            ],
        ]);

        $this->reset(['newFilterName', 'showSaveFilter']);
        $this->dispatch('toast', message: 'Filter saved.');
    }

    public function applySavedFilter(int $id): void
    {
        $filter = SavedFilter::where('user_id', auth()->id())->findOrFail($id);
        $data = $filter->filters ?? [];
        $this->search = (string) ($data['search'] ?? '');
        $this->projectId = (string) ($data['projectId'] ?? '');
        $this->status = (string) ($data['status'] ?? '');
        $this->severity = (string) ($data['severity'] ?? '');
        $this->assigneeId = (string) ($data['assigneeId'] ?? '');
        $this->raiserId = (string) ($data['raiserId'] ?? '');
        $this->resetPage();
    }

    public function deleteSavedFilter(int $id): void
    {
        SavedFilter::where('user_id', auth()->id())->where('id', $id)->delete();
    }

    public function bulkPick(TicketLifecycleService $lifecycle): void
    {
        $user = auth()->user();
        $count = 0;
        foreach (Ticket::whereIn('id', array_map('intval', $this->selectedIds))->get() as $ticket) {
            if ($user->canAccessProject($ticket->project_id) && $user->hasScopedPermission('ticket.pick', $ticket->project_id)) {
                try {
                    $lifecycle->pickTicket($ticket, $user);
                    $count++;
                } catch (\Throwable) {
                }
            }
        }
        $this->selectedIds = [];
        $this->dispatch('toast', message: "Picked {$count} eligible ticket(s).");
    }

    public function bulkClose(TicketLifecycleService $lifecycle): void
    {
        $user = auth()->user();
        $count = 0;
        foreach (Ticket::whereIn('id', array_map('intval', $this->selectedIds))->get() as $ticket) {
            if ($user->canAccessProject($ticket->project_id) && $user->hasScopedPermission('ticket.reverify', $ticket->project_id)) {
                try {
                    $lifecycle->reverifyTicket($ticket, $user, true, 'Bulk verified & closed');
                    $count++;
                } catch (\Throwable) {
                }
            }
        }
        $this->selectedIds = [];
        $this->dispatch('toast', message: "Closed {$count} reverification ticket(s).");
    }

    public function render()
    {
        $user = auth()->user();
        if (! $user->hasScopedPermission('ticket.view')) {
            abort(403);
        }

        $query = Ticket::query()
            ->with(['project:id,code,name', 'module:id,name', 'assignee:id,name,avatar_color', 'raiser:id,name']);

        if (! $user->hasScopedPermission('project.manage_all')) {
            $query->whereIn('project_id', $user->projectMemberships()->pluck('project_id'));
        }

        if ($this->onlyMine) {
            $query->where(fn ($q) => $q->where('current_assignee_id', $user->id)->orWhere('raised_by', $user->id));
        }

        if ($this->search !== '') {
            $q = trim($this->search);
            $query->where(fn ($sub) => $sub->where('ticket_no', 'like', "%{$q}%")->orWhere('title', 'like', "%{$q}%"));
        }
        if ($this->projectId !== '') {
            $query->where('project_id', (int) $this->projectId);
        }
        if ($this->status !== '') {
            $query->where('status', $this->status);
        }
        if ($this->severity !== '') {
            $query->where('severity', $this->severity);
        }
        if ($this->assigneeId !== '') {
            $query->where('current_assignee_id', (int) $this->assigneeId);
        }
        if ($this->raiserId !== '') {
            $query->where('raised_by', (int) $this->raiserId);
        }
        if ($this->dateFrom !== '') {
            $query->whereDate('created_at', '>=', $this->dateFrom);
        }
        if ($this->dateTo !== '') {
            $query->whereDate('created_at', '<=', $this->dateTo);
        }
        if ($this->onlyBookmarked) {
            $query->whereHas('bookmarkers', fn ($q) => $q->where('user_id', $user->id));
        }
        if ($this->onlyWatched) {
            $query->whereHas('watchers', fn ($q) => $q->where('user_id', $user->id));
        }

        match ($this->sortBy) {
            'oldest' => $query->oldest(),
            'sla' => $query->orderByRaw('sla_due_at IS NULL, sla_due_at ASC'),
            'severity' => $query->orderByRaw("FIELD(severity, 'critical', 'high', 'medium', 'low')"),
            default => $query->latest(),
        };

        $projects = $user->hasScopedPermission('project.manage_all')
            ? Project::orderBy('name')->get(['id', 'code', 'name'])
            : $user->projects()->orderBy('name')->get(['projects.id', 'projects.code', 'projects.name']);

        $previewTicket = $this->previewTicketId
            ? Ticket::with(['project', 'module', 'assignee', 'raiser', 'comments.user'])->find($this->previewTicketId)
            : null;

        $selectedTickets = ! empty($this->selectedIds)
            ? Ticket::whereIn('id', array_map('intval', $this->selectedIds))->get(['id', 'project_id', 'status', 'current_assignee_id'])
            : collect();

        $eligiblePickCount = $selectedTickets->filter(fn ($t) => in_array($t->status, [Ticket::STATUS_OPEN, Ticket::STATUS_REOPENED], true) && $user->hasScopedPermission('ticket.pick', $t->project_id))->count();
        $eligibleCloseCount = $selectedTickets->filter(fn ($t) => $t->status === Ticket::STATUS_REVERIFICATION && $user->hasScopedPermission('ticket.reverify', $t->project_id))->count();

        return view('livewire.tickets.ticket-list', [
            'tickets' => $query->paginate(25),
            'projects' => $projects,
            'users' => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'savedFilters' => SavedFilter::where('user_id', $user->id)->where('scope', 'tickets')->get(),
            'previewTicket' => $previewTicket,
            'eligiblePickCount' => $eligiblePickCount,
            'eligibleCloseCount' => $eligibleCloseCount,
        ]);
    }
}
