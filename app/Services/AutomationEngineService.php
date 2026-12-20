<?php

namespace App\Services;

use App\Models\AutomationLog;
use App\Models\AutomationRule;
use App\Models\Release;
use App\Models\Tag;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\BugverseNotification;
use Illuminate\Support\Facades\Notification;

class AutomationEngineService
{
    /** @var array<string, bool> */
    private static array $inFlightGuard = [];

    public static function resetGuard(): void
    {
        self::$inFlightGuard = [];
    }

    public function dispatch(string $triggerEvent, ?Ticket $ticket = null, ?Release $release = null): int
    {
        $projectId = $ticket?->project_id ?? $release?->project_id;

        $rules = AutomationRule::query()
            ->where('is_active', true)
            ->where('trigger_event', $triggerEvent)
            ->when($projectId, fn ($q) => $q->where(fn ($sub) => $sub->where('project_id', $projectId)->orWhereNull('project_id')))
            ->get();

        $executed = 0;

        foreach ($rules as $rule) {
            $guardKey = "{$rule->id}:".($ticket?->id ?? 0).':'.($release?->id ?? 0);
            if (isset(self::$inFlightGuard[$guardKey])) {
                AutomationLog::create([
                    'rule_id' => $rule->id,
                    'ticket_id' => $ticket?->id,
                    'release_id' => $release?->id,
                    'status' => 'skipped',
                    'details' => ['reason' => 'Loop prevention guard triggered'],
                    'executed_at' => now(),
                ]);
                continue;
            }

            if (! $this->matchesConditions($rule->conditions ?? [], $ticket)) {
                continue;
            }

            self::$inFlightGuard[$guardKey] = true;

            try {
                $ranActions = [];
                foreach ($rule->actions ?? [] as $action) {
                    $ranActions[] = $this->executeAction($action, $ticket, $release);
                }

                $rule->increment('execution_count');
                $rule->update(['last_executed_at' => now()]);

                AutomationLog::create([
                    'rule_id' => $rule->id,
                    'ticket_id' => $ticket?->id,
                    'release_id' => $release?->id,
                    'status' => 'success',
                    'details' => ['actions' => $ranActions],
                    'executed_at' => now(),
                ]);
                $executed++;
            } catch (\Throwable $e) {
                AutomationLog::create([
                    'rule_id' => $rule->id,
                    'ticket_id' => $ticket?->id,
                    'release_id' => $release?->id,
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                    'executed_at' => now(),
                ]);
            }
        }

        return $executed;
    }

    private function matchesConditions(array $conditions, ?Ticket $ticket): bool
    {
        if (! $ticket) {
            return true;
        }
        if (! empty($conditions['severities']) && ! in_array($ticket->severity, (array) $conditions['severities'], true)) {
            return false;
        }
        if (! empty($conditions['priorities']) && ! in_array($ticket->priority, (array) $conditions['priorities'], true)) {
            return false;
        }

        return true;
    }

    private function executeAction(array $action, ?Ticket $ticket, ?Release $release): string
    {
        $type = $action['type'] ?? '';
        $target = $action['target'] ?? null;

        if ($type === 'change_priority' && $ticket && $target && ! $ticket->isClosed()) {
            $ticket->update(['priority' => (string) $target]);

            return "Changed priority to {$target}";
        }

        if ($type === 'add_tag' && $ticket && $target) {
            $tag = Tag::firstOrCreate(['project_id' => $ticket->project_id, 'name' => trim((string) $target)]);
            $ticket->tags()->syncWithoutDetaching([$tag->id]);

            return "Added tag {$tag->name}";
        }

        if ($type === 'assign_developer' && $ticket && $target && ! $ticket->isClosed()) {
            $dev = User::where('id', (int) $target)->where('is_active', true)->first();
            if ($dev && $dev->canAccessProject($ticket->project_id) && $dev->hasScopedPermission('ticket.pick', $ticket->project_id)) {
                $ticket->update(['current_assignee_id' => $dev->id]);

                return "Assigned to {$dev->name}";
            }

            return 'Skipped assign_developer (ineligible user)';
        }

        if ($type === 'notify_user' && $target) {
            $u = User::where('id', (int) $target)->where('is_active', true)->first();
            if ($u) {
                $title = $ticket ? "Automation: {$ticket->ticket_no}" : 'Automation Alert';
                $msg = $ticket ? $ticket->title : ($release?->title ?? 'Triggered rule');
                $url = $ticket ? route('tickets.show', $ticket) : route('overview');
                Notification::send($u, new BugverseNotification('ticket_raised', $title, $msg, $url));

                return "Notified {$u->name}";
            }
        }

        if ($type === 'escalate_manager' && $ticket && $ticket->raiser?->reportingManager) {
            $mgr = $ticket->raiser->reportingManager;
            Notification::send($mgr, new BugverseNotification(
                'approval_pending',
                "Escalated: {$ticket->ticket_no}",
                $ticket->title,
                route('tickets.show', $ticket)
            ));

            return "Escalated to {$mgr->name}";
        }

        return "Action [{$type}] processed";
    }
}
