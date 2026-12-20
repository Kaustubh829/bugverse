<?php

namespace App\Livewire\Tickets;

use App\Models\Project;
use App\Models\Ticket;
use App\Services\TicketLifecycleService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'Kanban Board'])]
class TicketKanban extends Component
{
    public string $projectId = '';

    public function mount(): void
    {
        $this->projectId = (string) (session('active_project_id') ?? '');
    }

    public function transitionCard(int $ticketId, string $targetStatus, TicketLifecycleService $lifecycle): void
    {
        $user = auth()->user();
        $ticket = Ticket::findOrFail($ticketId);

        if (! $user->canAccessProject($ticket->project_id)) {
            abort(403);
        }

        if ($ticket->status === $targetStatus) {
            return;
        }

        try {
            if ($targetStatus === Ticket::STATUS_PICKED) {
                if (! $user->hasScopedPermission('ticket.pick', $ticket->project_id)) {
                    throw new \RuntimeException('You lack permission (ticket.pick) to pick tickets.');
                }
                $lifecycle->pickTicket($ticket, $user);
            } elseif ($targetStatus === Ticket::STATUS_IN_PROGRESS) {
                if (! $user->hasScopedPermission('ticket.mark_valid', $ticket->project_id)) {
                    throw new \RuntimeException('You lack permission (ticket.mark_valid) to validate tickets.');
                }
                $lifecycle->markValid($ticket, $user, 'Moved via Kanban board');
            } elseif ($targetStatus === Ticket::STATUS_REVERIFICATION) {
                if (! $user->hasScopedPermission('ticket.resolve', $ticket->project_id)) {
                    throw new \RuntimeException('You lack permission (ticket.resolve) to resolve tickets.');
                }
                $lifecycle->resolveTicket($ticket, $user, 'Resolved via Kanban board');
            } elseif ($targetStatus === Ticket::STATUS_CLOSED) {
                if (! $user->hasScopedPermission('ticket.reverify', $ticket->project_id)) {
                    throw new \RuntimeException('You lack permission (ticket.reverify) to close tickets.');
                }
                $lifecycle->reverifyTicket($ticket, $user, true, 'Verified & closed via Kanban board');
            } else {
                throw new \RuntimeException("Direct drag to [{$targetStatus}] is not permitted. Open the ticket to provide required details.");
            }

            $this->dispatch('toast', message: "{$ticket->ticket_no} moved to ".(Ticket::STATUS_LABELS[$targetStatus] ?? $targetStatus).'.');
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function render()
    {
        $user = auth()->user();
        if (! $user->hasScopedPermission('ticket.view')) {
            abort(403);
        }

        $query = Ticket::query()
            ->where('status', '!=', Ticket::STATUS_DRAFT)
            ->with(['project:id,code', 'assignee:id,name,avatar_color']);

        if (! $user->hasScopedPermission('project.manage_all')) {
            $query->whereIn('project_id', $user->projectMemberships()->pluck('project_id'));
        }
        if ($this->projectId !== '') {
            $query->where('project_id', (int) $this->projectId);
        }

        $tickets = $query->latest('updated_at')->get()->groupBy('status');

        $columns = [
            Ticket::STATUS_OPEN => 'Open',
            Ticket::STATUS_PICKED => 'Picked',
            Ticket::STATUS_IN_PROGRESS => 'In Progress',
            Ticket::STATUS_REVERIFICATION => 'Reverification',
            Ticket::STATUS_REOPENED => 'Reopened',
            Ticket::STATUS_INVALID => 'Invalid',
            Ticket::STATUS_CLOSED => 'Closed',
        ];

        $projects = $user->hasScopedPermission('project.manage_all')
            ? Project::orderBy('name')->get(['id', 'code', 'name'])
            : $user->projects()->orderBy('name')->get(['projects.id', 'projects.code', 'projects.name']);

        return view('livewire.tickets.ticket-kanban', [
            'columns' => $columns,
            'grouped' => $tickets,
            'projects' => $projects,
        ]);
    }
}
