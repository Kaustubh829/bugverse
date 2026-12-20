<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectSeverity;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketStatusHistory;
use App\Models\TicketValidation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TicketLifecycleService
{
    public function __construct(
        private WorkflowEngineService $workflowEngine,
        private NotificationDispatcher $notifications,
        private AutomationEngineService $automations
    ) {}

    public function createTicket(User $actor, array $data, bool $asDraft = false): Ticket
    {
        return DB::transaction(function () use ($actor, $data, $asDraft) {
            $project = Project::whereKey($data['project_id'])->lockForUpdate()->firstOrFail();
            $project->increment('ticket_sequence');
            $ticketNo = strtoupper($project->code).'-'.$project->ticket_sequence;

            $severity = ProjectSeverity::query()
                ->where(fn ($q) => $q->where('project_id', $project->id)->orWhereNull('project_id'))
                ->where('slug', $data['severity'])
                ->orderByRaw('project_id IS NULL ASC')
                ->first();

            $slaHours = $severity?->sla_hours ?? 24;

            $ticket = Ticket::create([
                'project_id' => $project->id,
                'ticket_no' => $ticketNo,
                'title' => trim($data['title']),
                'description' => HtmlSanitizer::clean($data['description']),
                'steps_to_reproduce' => HtmlSanitizer::clean($data['steps_to_reproduce'] ?? ''),
                'expected_result' => HtmlSanitizer::clean($data['expected_result'] ?? ''),
                'actual_result' => HtmlSanitizer::clean($data['actual_result'] ?? ''),
                'module_id' => $data['module_id'],
                'environment_id' => $data['environment_id'] ?? null,
                'build_version' => $data['build_version'] ?? null,
                'severity' => $data['severity'],
                'priority' => $data['priority'],
                'status' => $asDraft ? Ticket::STATUS_DRAFT : Ticket::STATUS_OPEN,
                'release_id' => $data['release_id'] ?? null,
                'raised_by' => $actor->id,
                'raised_at' => $asDraft ? null : now(),
                'sla_due_at' => $asDraft ? null : now()->addHours($slaHours),
            ]);

            TicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'from_status' => null,
                'to_status' => $ticket->status,
                'actor_id' => $actor->id,
                'comment' => $asDraft ? 'Saved as draft' : 'Ticket raised',
                'created_at' => now(),
            ]);

            if (! $asDraft) {
                $this->applyRaiseWorkflow($ticket, $actor);
                $this->automations->dispatch('ticket_created', $ticket);
            }

            AuditLogger::log('ticket.created', Ticket::class, $ticket->id, null, [
                'ticket_no' => $ticket->ticket_no,
                'status' => $ticket->status,
            ], $actor->id);

            return $ticket->fresh();
        });
    }

    public function submitDraft(Ticket $ticket, User $actor): Ticket
    {
        if ($ticket->status !== Ticket::STATUS_DRAFT) {
            throw new InvalidArgumentException('Only draft tickets can be submitted.');
        }

        return DB::transaction(function () use ($ticket, $actor) {
            $ticket = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            $ticket->update([
                'status' => Ticket::STATUS_OPEN,
                'raised_at' => $ticket->raised_at ?? now(),
                'sla_due_at' => $ticket->sla_due_at ?? now()->addHours(24),
            ]);

            TicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'from_status' => Ticket::STATUS_DRAFT,
                'to_status' => Ticket::STATUS_OPEN,
                'actor_id' => $actor->id,
                'comment' => 'Submitted from draft',
                'created_at' => now(),
            ]);

            $this->applyRaiseWorkflow($ticket, $actor);

            return $ticket->fresh();
        });
    }

    private function applyRaiseWorkflow(Ticket $ticket, User $actor): void
    {
        $trigger = $ticket->severity === 'critical' ? 'critical_severity' : 'ticket_raised';
        $workflow = $this->workflowEngine->findMatchingWorkflow($ticket, $trigger)
            ?? ($trigger === 'critical_severity' ? $this->workflowEngine->findMatchingWorkflow($ticket, 'ticket_raised') : null);

        if ($workflow) {
            $approval = $this->workflowEngine->initiateApproval($ticket, $workflow, $trigger, Ticket::STATUS_OPEN);
            if ($approval) {
                $ticket->update(['status' => Ticket::STATUS_PENDING_APPROVAL]);
                TicketStatusHistory::create([
                    'ticket_id' => $ticket->id,
                    'from_status' => Ticket::STATUS_OPEN,
                    'to_status' => Ticket::STATUS_PENDING_APPROVAL,
                    'actor_id' => $actor->id,
                    'comment' => "Routed to approval workflow: {$workflow->name}",
                    'created_at' => now(),
                ]);

                return;
            }
        }

        $this->notifications->ticketRaised($ticket);
    }

    public function pickTicket(Ticket $ticket, User $developer): Ticket
    {
        return DB::transaction(function () use ($ticket, $developer) {
            /** @var Ticket $locked */
            $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [Ticket::STATUS_OPEN, Ticket::STATUS_REOPENED], true)) {
                throw new InvalidArgumentException("Ticket cannot be picked in [{$locked->status}] state.");
            }

            if ($locked->current_assignee_id !== null && $locked->status === Ticket::STATUS_PICKED) {
                throw new InvalidArgumentException('Ticket was already picked by another developer.');
            }

            $fromStatus = $locked->status;
            $locked->update([
                'status' => Ticket::STATUS_PICKED,
                'current_assignee_id' => $developer->id,
                'picked_at' => $locked->picked_at ?? now(),
            ]);

            TicketAssignment::create([
                'ticket_id' => $locked->id,
                'from_user_id' => null,
                'to_user_id' => $developer->id,
                'assigned_by' => $developer->id,
                'reason' => 'Self-assigned (picked)',
                'assigned_at' => now(),
            ]);

            TicketStatusHistory::create([
                'ticket_id' => $locked->id,
                'from_status' => $fromStatus,
                'to_status' => Ticket::STATUS_PICKED,
                'actor_id' => $developer->id,
                'comment' => "Picked by {$developer->name}",
                'created_at' => now(),
            ]);

            $this->notifications->ticketAssigned($locked, $developer);
            $this->automations->dispatch('ticket_assigned', $locked);

            return $locked->fresh();
        });
    }

    public function reassignTicket(Ticket $ticket, User $actor, User $toDeveloper, ?string $reason = null): Ticket
    {
        if ($ticket->project->require_reassign_reason && trim((string) $reason) === '') {
            throw new InvalidArgumentException('A reassignment reason is required for this project.');
        }

        if ($ticket->isClosed()) {
            throw new InvalidArgumentException('Cannot reassign a closed ticket.');
        }

        return DB::transaction(function () use ($ticket, $actor, $toDeveloper, $reason) {
            $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            $fromUserId = $locked->current_assignee_id;

            $locked->update(['current_assignee_id' => $toDeveloper->id]);

            TicketAssignment::create([
                'ticket_id' => $locked->id,
                'from_user_id' => $fromUserId,
                'to_user_id' => $toDeveloper->id,
                'assigned_by' => $actor->id,
                'reason' => $reason,
                'assigned_at' => now(),
            ]);

            TicketStatusHistory::create([
                'ticket_id' => $locked->id,
                'from_status' => $locked->status,
                'to_status' => $locked->status,
                'actor_id' => $actor->id,
                'comment' => "Reassigned to {$toDeveloper->name}".($reason ? ": {$reason}" : ''),
                'created_at' => now(),
            ]);

            $this->notifications->ticketAssigned($locked, $actor);

            return $locked->fresh();
        });
    }

    public function markValid(Ticket $ticket, User $developer, ?string $comment = null): Ticket
    {
        return DB::transaction(function () use ($ticket, $developer, $comment) {
            $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, [Ticket::STATUS_PICKED, Ticket::STATUS_REOPENED], true)) {
                throw new InvalidArgumentException("Cannot validate ticket from [{$locked->status}].");
            }

            $fromStatus = $locked->status;
            $locked->update([
                'status' => Ticket::STATUS_IN_PROGRESS,
                'validated_at' => $locked->validated_at ?? now(),
            ]);

            TicketValidation::create([
                'ticket_id' => $locked->id,
                'developer_id' => $developer->id,
                'result' => 'valid',
                'reason' => $comment,
                'decided_at' => now(),
            ]);

            TicketStatusHistory::create([
                'ticket_id' => $locked->id,
                'from_status' => $fromStatus,
                'to_status' => Ticket::STATUS_IN_PROGRESS,
                'actor_id' => $developer->id,
                'comment' => $comment ?: 'Marked Valid — moved to In Progress',
                'created_at' => now(),
            ]);

            $this->notifications->ticketMarkedValid($locked);

            return $locked->fresh();
        });
    }

    public function markInvalid(Ticket $ticket, User $developer, string $reason): Ticket
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('A reason is mandatory when marking a ticket invalid.');
        }

        return DB::transaction(function () use ($ticket, $developer, $reason) {
            $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, [Ticket::STATUS_PICKED, Ticket::STATUS_IN_PROGRESS, Ticket::STATUS_REOPENED], true)) {
                throw new InvalidArgumentException("Cannot mark ticket invalid from [{$locked->status}].");
            }

            $fromStatus = $locked->status;
            $locked->update([
                'status' => Ticket::STATUS_INVALID,
                'validated_at' => $locked->validated_at ?? now(),
                'invalid_reason' => $reason,
            ]);

            TicketValidation::create([
                'ticket_id' => $locked->id,
                'developer_id' => $developer->id,
                'result' => 'invalid',
                'reason' => $reason,
                'decided_at' => now(),
            ]);

            TicketStatusHistory::create([
                'ticket_id' => $locked->id,
                'from_status' => $fromStatus,
                'to_status' => Ticket::STATUS_INVALID,
                'actor_id' => $developer->id,
                'comment' => "Marked Invalid: {$reason}",
                'created_at' => now(),
            ]);

            $this->notifications->ticketMarkedInvalid($locked, $reason);

            return $locked->fresh();
        });
    }

    public function qaHeadInvalidDecision(Ticket $ticket, User $qaHead, string $decision, ?string $comment = null): Ticket
    {
        if (! in_array($decision, ['accepted_invalid', 'sent_back'], true)) {
            throw new InvalidArgumentException('Invalid QA Head decision.');
        }

        return DB::transaction(function () use ($ticket, $qaHead, $decision, $comment) {
            $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== Ticket::STATUS_INVALID) {
                throw new InvalidArgumentException('Ticket must be in Invalid state for QA Head decision.');
            }

            $latestValidation = $locked->validations()->where('result', 'invalid')->first();
            if ($latestValidation) {
                $latestValidation->update([
                    'qa_head_decision' => $decision,
                    'qa_head_id' => $qaHead->id,
                    'qa_head_comment' => $comment,
                    'qa_head_decided_at' => now(),
                ]);
            }

            $toStatus = $decision === 'accepted_invalid' ? Ticket::STATUS_CLOSED : Ticket::STATUS_IN_PROGRESS;
            $locked->update([
                'status' => $toStatus,
                'closed_at' => $toStatus === Ticket::STATUS_CLOSED ? now() : null,
            ]);

            TicketStatusHistory::create([
                'ticket_id' => $locked->id,
                'from_status' => Ticket::STATUS_INVALID,
                'to_status' => $toStatus,
                'actor_id' => $qaHead->id,
                'comment' => $decision === 'accepted_invalid'
                    ? 'QA Head accepted Invalid mark — Closed'.($comment ? ": {$comment}" : '')
                    : 'QA Head sent ticket back to Developer'.($comment ? ": {$comment}" : ''),
                'created_at' => now(),
            ]);

            if ($toStatus === Ticket::STATUS_IN_PROGRESS && $locked->assignee) {
                $this->notifications->ticketAssigned($locked, $qaHead);
            }

            return $locked->fresh();
        });
    }

    public function resolveTicket(Ticket $ticket, User $developer, string $resolutionNote, ?string $fixBuildVersion = null): Ticket
    {
        if (trim($resolutionNote) === '') {
            throw new InvalidArgumentException('Resolution note is required.');
        }

        return DB::transaction(function () use ($ticket, $developer, $resolutionNote, $fixBuildVersion) {
            $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, [Ticket::STATUS_IN_PROGRESS, Ticket::STATUS_PICKED, Ticket::STATUS_REOPENED], true)) {
                throw new InvalidArgumentException("Cannot resolve ticket from [{$locked->status}].");
            }

            $fromStatus = $locked->status;
            $locked->update([
                'status' => Ticket::STATUS_REVERIFICATION,
                'resolved_at' => now(),
                'resolution_note' => HtmlSanitizer::clean($resolutionNote),
                'fix_build_version' => $fixBuildVersion,
            ]);

            TicketStatusHistory::create([
                'ticket_id' => $locked->id,
                'from_status' => $fromStatus,
                'to_status' => Ticket::STATUS_RESOLVED,
                'actor_id' => $developer->id,
                'comment' => $resolutionNote,
                'created_at' => now(),
            ]);

            TicketStatusHistory::create([
                'ticket_id' => $locked->id,
                'from_status' => Ticket::STATUS_RESOLVED,
                'to_status' => Ticket::STATUS_REVERIFICATION,
                'actor_id' => $developer->id,
                'comment' => 'Moved to QA Reverification',
                'created_at' => now(),
            ]);

            $this->notifications->ticketResolved($locked);
            $this->automations->dispatch('ticket_resolved', $locked);

            return $locked->fresh();
        });
    }

    public function reverifyTicket(Ticket $ticket, User $qaUser, bool $passed, ?string $comment = null): Ticket
    {
        if (! $passed && trim((string) $comment) === '') {
            throw new InvalidArgumentException('Comment is required when failing reverification.');
        }

        return DB::transaction(function () use ($ticket, $qaUser, $passed, $comment) {
            $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== Ticket::STATUS_REVERIFICATION) {
                throw new InvalidArgumentException('Ticket must be in Reverification state.');
            }

            if ($passed) {
                $locked->update([
                    'status' => Ticket::STATUS_CLOSED,
                    'closed_at' => now(),
                ]);

                TicketStatusHistory::create([
                    'ticket_id' => $locked->id,
                    'from_status' => Ticket::STATUS_REVERIFICATION,
                    'to_status' => Ticket::STATUS_CLOSED,
                    'actor_id' => $qaUser->id,
                    'comment' => $comment ?: 'Reverification passed — Ticket Closed',
                    'created_at' => now(),
                ]);
            } else {
                $locked->increment('reopen_count');
                $locked->update([
                    'status' => Ticket::STATUS_REOPENED,
                    'resolved_at' => null,
                ]);

                TicketStatusHistory::create([
                    'ticket_id' => $locked->id,
                    'from_status' => Ticket::STATUS_REVERIFICATION,
                    'to_status' => Ticket::STATUS_REOPENED,
                    'actor_id' => $qaUser->id,
                    'comment' => "Reverification failed: {$comment}",
                    'created_at' => now(),
                ]);

                $this->notifications->ticketReopened($locked, (string) $comment);
                $this->automations->dispatch('ticket_reopened', $locked);
            }

            return $locked->fresh();
        });
    }

    public function reopenClosedTicket(Ticket $ticket, User $actor, string $reason): Ticket
    {
        if (! $ticket->isClosed()) {
            throw new InvalidArgumentException('Only closed tickets require special reopen.');
        }

        return DB::transaction(function () use ($ticket, $actor, $reason) {
            $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            $locked->increment('reopen_count');
            $locked->update([
                'status' => Ticket::STATUS_REOPENED,
                'closed_at' => null,
            ]);

            TicketStatusHistory::create([
                'ticket_id' => $locked->id,
                'from_status' => Ticket::STATUS_CLOSED,
                'to_status' => Ticket::STATUS_REOPENED,
                'actor_id' => $actor->id,
                'comment' => "Reopened from Closed: {$reason}",
                'created_at' => now(),
            ]);

            return $locked->fresh();
        });
    }
}
