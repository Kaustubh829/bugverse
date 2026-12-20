<?php

namespace App\Services;

use App\Models\ApprovalAction;
use App\Models\ApprovalDelegation;
use App\Models\ApprovalRequest;
use App\Models\Ticket;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowStep;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Spatie\Permission\Models\Role;

class WorkflowEngineService
{
    public function __construct(
        private NotificationDispatcher $notifications
    ) {}

    public function findMatchingWorkflow(Ticket $ticket, string $triggerEvent): ?Workflow
    {
        $candidates = Workflow::query()
            ->where('is_active', true)
            ->where('trigger_event', $triggerEvent)
            ->where(function ($q) use ($ticket) {
                $q->where('project_id', $ticket->project_id)->orWhereNull('project_id');
            })
            ->orderByRaw('project_id IS NULL ASC')
            ->get();

        foreach ($candidates as $workflow) {
            if ($this->matchesConditions($workflow->conditions ?? [], $ticket)) {
                return $workflow;
            }
        }

        return null;
    }

    private function matchesConditions(array $conditions, Ticket $ticket): bool
    {
        if (! empty($conditions['severities']) && ! in_array($ticket->severity, (array) $conditions['severities'], true)) {
            return false;
        }

        if (! empty($conditions['module_ids']) && ! in_array($ticket->module_id, array_map('intval', (array) $conditions['module_ids']), true)) {
            return false;
        }

        return true;
    }

    public function initiateApproval(Ticket $ticket, Workflow $workflow, string $triggerEvent, string $targetStatusOnApprove): ?ApprovalRequest
    {
        $version = $workflow->latestVersion();
        if (! $version) {
            return null;
        }

        $firstStep = $version->steps()->orderBy('step_order')->first();
        if (! $firstStep) {
            return null;
        }

        $request = ApprovalRequest::create([
            'ticket_id' => $ticket->id,
            'workflow_version_id' => $version->id,
            'current_step_id' => $firstStep->id,
            'trigger_event' => $triggerEvent,
            'status' => 'pending',
            'target_status_on_approve' => $targetStatusOnApprove,
            'fallback_status' => $workflow->fallback_status ?: Ticket::STATUS_DRAFT,
            'due_at' => now()->addHours($firstStep->sla_hours ?: 24),
        ]);

        $ticket->update(['workflow_version_id' => $version->id]);

        $approvers = $this->resolveEligibleApprovers($firstStep, $ticket);
        $this->notifications->approvalPending($request, $approvers);

        return $request;
    }

    public function resolveEligibleApprovers(WorkflowStep $step, Ticket $ticket): Collection
    {
        $baseUsers = collect();

        if ($step->approver_type === 'user' && $step->approver_id) {
            $u = User::where('id', $step->approver_id)->where('is_active', true)->first();
            if ($u) {
                $baseUsers->push($u);
            }
        } elseif ($step->approver_type === 'reporting_manager') {
            $manager = $ticket->raiser?->reportingManager;
            if ($manager && $manager->is_active) {
                $baseUsers->push($manager);
            }
        } elseif ($step->approver_type === 'role' && $step->approver_id) {
            $role = Role::find($step->approver_id);
            if ($role) {
                $baseUsers = User::query()
                    ->where('is_active', true)
                    ->get()
                    ->filter(function (User $user) use ($role, $ticket) {
                        $membership = $user->projectMemberships()->where('project_id', $ticket->project_id)->first();
                        if ($membership && $membership->role_id === $role->id) {
                            return true;
                        }

                        return $user->hasRole($role->name);
                    });
            }
        }

        // Apply active delegations
        $now = now();
        $delegated = collect();
        foreach ($baseUsers as $approver) {
            $activeDelegations = ApprovalDelegation::query()
                ->where('delegator_id', $approver->id)
                ->where('is_active', true)
                ->where('starts_at', '<=', $now)
                ->where('ends_at', '>=', $now)
                ->where(function ($q) use ($ticket) {
                    $q->whereNull('project_id')->orWhere('project_id', $ticket->project_id);
                })
                ->with('delegate')
                ->get();

            foreach ($activeDelegations as $d) {
                if ($d->delegate && $d->delegate->is_active) {
                    $delegated->push($d->delegate);
                }
            }
        }

        return $baseUsers->merge($delegated)->unique('id')->values();
    }

    public function canUserActOnRequest(User $user, ApprovalRequest $request): bool
    {
        if ($request->status !== 'pending' || ! $request->currentStep) {
            return false;
        }

        if ($user->hasScopedPermission('workflow.manage', $request->ticket->project_id)) {
            return true;
        }

        if (! $user->hasScopedPermission('approval.act', $request->ticket->project_id)) {
            return false;
        }

        return $this->resolveEligibleApprovers($request->currentStep, $request->ticket)
            ->contains('id', $user->id);
    }

    public function act(ApprovalRequest $request, User $actor, string $action, ?string $comment = null): ApprovalRequest
    {
        if ($request->status !== 'pending') {
            throw new InvalidArgumentException('This approval request is no longer pending.');
        }

        if ($action === 'rejected' && trim((string) $comment) === '') {
            throw new InvalidArgumentException('A comment is mandatory when rejecting an approval request.');
        }

        return DB::transaction(function () use ($request, $actor, $action, $comment) {
            $step = $request->currentStep;
            $ticket = $request->ticket()->lockForUpdate()->first();

            // Check if acting as delegate
            $delegation = ApprovalDelegation::query()
                ->where('delegate_id', $actor->id)
                ->where('is_active', true)
                ->where('starts_at', '<=', now())
                ->where('ends_at', '>=', now())
                ->first();

            ApprovalAction::create([
                'approval_request_id' => $request->id,
                'step_id' => $step->id,
                'approver_id' => $actor->id,
                'delegated_from_id' => $delegation?->delegator_id,
                'action' => $action,
                'comment' => $comment,
                'acted_at' => now(),
            ]);

            if ($action === 'rejected' || $action === 'sent_back') {
                $fromStatus = $ticket->status;
                $toStatus = $action === 'rejected' ? $request->fallback_status : Ticket::STATUS_DRAFT;

                $request->update([
                    'status' => $action,
                    'completed_at' => now(),
                ]);

                $ticket->update(['status' => $toStatus]);

                TicketStatusHistory::create([
                    'ticket_id' => $ticket->id,
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus,
                    'actor_id' => $actor->id,
                    'comment' => "[Approval {$action}] ".($comment ?? ''),
                    'created_at' => now(),
                ]);

                AuditLogger::log("approval.{$action}", ApprovalRequest::class, $request->id, null, [
                    'ticket_no' => $ticket->ticket_no,
                    'comment' => $comment,
                ], $actor->id);

                return $request->fresh();
            }

            // Approve action: check if all_of requires remaining approvers
            $stepComplete = true;
            if ($step->approval_mode === 'all_of') {
                $eligibleIds = $this->resolveEligibleApprovers($step, $ticket)->pluck('id');
                $actedIds = $request->actions()
                    ->where('step_id', $step->id)
                    ->where('action', 'approved')
                    ->pluck('approver_id');
                if ($eligibleIds->diff($actedIds)->isNotEmpty()) {
                    $stepComplete = false;
                }
            }

            if ($stepComplete) {
                $nextStep = $request->workflowVersion->steps()
                    ->where('step_order', '>', $step->step_order)
                    ->orderBy('step_order')
                    ->first();

                if ($nextStep) {
                    $request->update([
                        'current_step_id' => $nextStep->id,
                        'due_at' => now()->addHours($nextStep->sla_hours ?: 24),
                        'reminded_at' => null,
                        'escalated_at' => null,
                    ]);
                    $this->notifications->approvalPending($request, $this->resolveEligibleApprovers($nextStep, $ticket));
                } else {
                    $fromStatus = $ticket->status;
                    $toStatus = $request->target_status_on_approve;

                    $request->update([
                        'status' => 'approved',
                        'completed_at' => now(),
                    ]);

                    $ticket->update(['status' => $toStatus]);

                    TicketStatusHistory::create([
                        'ticket_id' => $ticket->id,
                        'from_status' => $fromStatus,
                        'to_status' => $toStatus,
                        'actor_id' => $actor->id,
                        'comment' => "[Approval approved] ".($comment ?? 'Approved'),
                        'created_at' => now(),
                    ]);

                    if ($toStatus === Ticket::STATUS_OPEN) {
                        $this->notifications->ticketRaised($ticket);
                    }
                }
            }

            AuditLogger::log('approval.approved', ApprovalRequest::class, $request->id, null, [
                'ticket_no' => $ticket->ticket_no,
                'step' => $step->step_name,
            ], $actor->id);

            return $request->fresh();
        });
    }

    public function processSlaEscalations(): array
    {
        $reminded = 0;
        $escalated = 0;

        $pending = ApprovalRequest::query()
            ->where('status', 'pending')
            ->whereNotNull('due_at')
            ->with(['ticket', 'currentStep'])
            ->get();

        foreach ($pending as $request) {
            if (! $request->currentStep) {
                continue;
            }

            // Reminder at 75% of SLA if not reminded yet
            if (! $request->reminded_at && now()->greaterThanOrEqualTo($request->due_at->copy()->subHours(2))) {
                $approvers = $this->resolveEligibleApprovers($request->currentStep, $request->ticket);
                $this->notifications->approvalPending($request, $approvers, false);
                $request->update(['reminded_at' => now()]);
                $reminded++;
            }

            // Escalation after due_at
            if (! $request->escalated_at && now()->greaterThan($request->due_at)) {
                $escalateUsers = collect();
                if ($request->currentStep->escalate_to_user_id) {
                    $u = User::find($request->currentStep->escalate_to_user_id);
                    if ($u) {
                        $escalateUsers->push($u);
                    }
                }
                if ($escalateUsers->isEmpty()) {
                    $escalateUsers = $this->resolveEligibleApprovers($request->currentStep, $request->ticket);
                }

                $this->notifications->approvalPending($request, $escalateUsers, true);
                $request->update(['escalated_at' => now()]);
                $escalated++;
            }
        }

        return ['reminded' => $reminded, 'escalated' => $escalated];
    }
}
