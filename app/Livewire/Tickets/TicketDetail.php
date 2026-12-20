<?php

namespace App\Livewire\Tickets;

use App\Models\ChatGroup;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketComment;
use App\Models\User;
use App\Services\HtmlSanitizer;
use App\Services\NotificationDispatcher;
use App\Services\TicketLifecycleService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app', ['title' => 'Ticket Detail'])]
class TicketDetail extends Component
{
    use WithFileUploads;

    public Ticket $ticket;

    public string $commentBody = '';
    public string $reassignUserId = '';
    public string $reassignReason = '';
    public string $invalidReason = '';
    public string $qaHeadComment = '';
    public string $resolutionNote = '';
    public string $fixBuildVersion = '';
    public array $resolutionAttachments = [];
    public string $reverifyComment = '';
    public string $reopenClosedReason = '';

    public bool $showInvalidModal = false;
    public bool $showResolveModal = false;
    public bool $showReassignModal = false;
    public bool $showReverifyFailModal = false;
    public bool $showReopenClosedModal = false;

    public function mount(Ticket $ticket): void
    {
        $user = auth()->user();
        if (! $user->canAccessProject($ticket->project_id) || ! $user->hasScopedPermission('ticket.view', $ticket->project_id)) {
            abort(403);
        }

        $this->ticket = $ticket;
    }

    public function submitDraft(TicketLifecycleService $lifecycle): void
    {
        if (! auth()->user()->hasScopedPermission('ticket.create', $this->ticket->project_id)) {
            abort(403);
        }
        $this->ticket = $lifecycle->submitDraft($this->ticket, auth()->user());
        $this->dispatch('toast', message: 'Ticket submitted.');
    }

    public function pick(TicketLifecycleService $lifecycle): void
    {
        if (! auth()->user()->hasScopedPermission('ticket.pick', $this->ticket->project_id)) {
            abort(403);
        }
        try {
            $this->ticket = $lifecycle->pickTicket($this->ticket, auth()->user());
            $this->dispatch('toast', message: "You picked {$this->ticket->ticket_no}.");
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function reassign(TicketLifecycleService $lifecycle): void
    {
        if (! auth()->user()->hasScopedPermission('ticket.assign', $this->ticket->project_id)) {
            abort(403);
        }
        $this->validate(['reassignUserId' => ['required', 'exists:users,id']]);
        try {
            $target = User::findOrFail((int) $this->reassignUserId);
            $this->ticket = $lifecycle->reassignTicket($this->ticket, auth()->user(), $target, $this->reassignReason);
            $this->reset(['showReassignModal', 'reassignUserId', 'reassignReason']);
            $this->dispatch('toast', message: "Reassigned to {$target->name}.");
        } catch (\Throwable $e) {
            $this->addError('reassignReason', $e->getMessage());
        }
    }

    public function markValid(TicketLifecycleService $lifecycle): void
    {
        if (! auth()->user()->hasScopedPermission('ticket.mark_valid', $this->ticket->project_id)) {
            abort(403);
        }
        try {
            $this->ticket = $lifecycle->markValid($this->ticket, auth()->user());
            $this->dispatch('toast', message: 'Ticket marked Valid (In Progress).');
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function markInvalid(TicketLifecycleService $lifecycle): void
    {
        if (! auth()->user()->hasScopedPermission('ticket.mark_invalid', $this->ticket->project_id)) {
            abort(403);
        }
        $this->validate(['invalidReason' => ['required', 'string', 'min:3']]);
        try {
            $this->ticket = $lifecycle->markInvalid($this->ticket, auth()->user(), $this->invalidReason);
            $this->reset(['showInvalidModal', 'invalidReason']);
            $this->dispatch('toast', message: 'Ticket marked Invalid; QA Head notified.');
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function qaHeadDecision(string $decision, TicketLifecycleService $lifecycle): void
    {
        if (! auth()->user()->hasScopedPermission('ticket.invalid_decision', $this->ticket->project_id)) {
            abort(403);
        }
        try {
            $this->ticket = $lifecycle->qaHeadInvalidDecision($this->ticket, auth()->user(), $decision, $this->qaHeadComment);
            $this->qaHeadComment = '';
            $this->dispatch('toast', message: $decision === 'accepted_invalid' ? 'Invalid mark accepted (Closed).' : 'Sent back to Developer.');
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function resolve(TicketLifecycleService $lifecycle): void
    {
        if (! auth()->user()->hasScopedPermission('ticket.resolve', $this->ticket->project_id)) {
            abort(403);
        }
        $this->validate(['resolutionNote' => ['required', 'string', 'min:3']]);
        try {
            $this->ticket = $lifecycle->resolveTicket($this->ticket, auth()->user(), $this->resolutionNote, $this->fixBuildVersion ?: null);

            foreach ($this->resolutionAttachments as $file) {
                $path = $file->store('ticket-attachments', 'local');
                TicketAttachment::create([
                    'ticket_id' => $this->ticket->id,
                    'uploaded_by' => auth()->id(),
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'size' => $file->getSize(),
                    'mime' => $file->getMimeType() ?? 'application/octet-stream',
                    'context' => 'resolution',
                ]);
            }

            $this->reset(['showResolveModal', 'resolutionNote', 'fixBuildVersion', 'resolutionAttachments']);
            $this->dispatch('toast', message: 'Ticket resolved and sent for QA reverification.');
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function reverifyPass(TicketLifecycleService $lifecycle): void
    {
        if (! auth()->user()->hasScopedPermission('ticket.reverify', $this->ticket->project_id)) {
            abort(403);
        }
        try {
            $this->ticket = $lifecycle->reverifyTicket($this->ticket, auth()->user(), true, 'Reverification passed');
            $this->dispatch('toast', message: 'Ticket verified and closed.');
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function reverifyFail(TicketLifecycleService $lifecycle): void
    {
        if (! auth()->user()->hasScopedPermission('ticket.reopen', $this->ticket->project_id)) {
            abort(403);
        }
        $this->validate(['reverifyComment' => ['required', 'string', 'min:3']]);
        try {
            $this->ticket = $lifecycle->reverifyTicket($this->ticket, auth()->user(), false, $this->reverifyComment);
            $this->reset(['showReverifyFailModal', 'reverifyComment']);
            $this->dispatch('toast', message: 'Ticket reopened and developer notified.');
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function reopenClosed(TicketLifecycleService $lifecycle): void
    {
        if (! auth()->user()->hasScopedPermission('ticket.reopen_closed', $this->ticket->project_id)) {
            abort(403);
        }
        $this->validate(['reopenClosedReason' => ['required', 'string', 'min:3']]);
        $this->ticket = $lifecycle->reopenClosedTicket($this->ticket, auth()->user(), $this->reopenClosedReason);
        $this->reset(['showReopenClosedModal', 'reopenClosedReason']);
        $this->dispatch('toast', message: 'Closed ticket reopened.');
    }

    public function addComment(): void
    {
        if (! auth()->user()->hasScopedPermission('ticket.comment', $this->ticket->project_id)) {
            abort(403);
        }
        $this->validate(['commentBody' => ['required', 'string', 'min:1']]);

        TicketComment::create([
            'ticket_id' => $this->ticket->id,
            'user_id' => auth()->id(),
            'body' => HtmlSanitizer::clean(nl2br(e($this->commentBody))),
        ]);

        $this->commentBody = '';
        $this->dispatch('toast', message: 'Comment added.');
    }

    public function discussInGroup()
    {
        $group = ChatGroup::where('project_id', $this->ticket->project_id)->first();
        if ($group) {
            return $this->redirectRoute('discussions.index', ['group' => $group->id, 'tag_ticket' => $this->ticket->id]);
        }

        return $this->redirectRoute('discussions.index');
    }

    public function render()
    {
        $this->ticket->load([
            'project', 'module', 'environment', 'release', 'raiser', 'assignee',
            'attachments.uploader', 'comments.user',
            'statusHistory.actor', 'assignments.fromUser', 'assignments.toUser', 'validations.developer',
        ]);

        $developers = User::where('is_active', true)
            ->whereHas('projectMemberships', fn ($q) => $q->where('project_id', $this->ticket->project_id))
            ->orderBy('name')
            ->get()
            ->filter(fn (User $u) => $u->hasScopedPermission('ticket.pick', $this->ticket->project_id));

        return view('livewire.tickets.ticket-detail', [
            'developers' => $developers,
        ]);
    }
}
