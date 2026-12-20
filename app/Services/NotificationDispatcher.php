<?php

namespace App\Services;

use App\Models\ApprovalRequest;
use App\Models\ChatGroup;
use App\Models\ChatMessage;
use App\Models\Release;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\BugverseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class NotificationDispatcher
{
    public function ticketRaised(Ticket $ticket): void
    {
        $recipients = $this->projectUsersWithPermission($ticket->project_id, 'ticket.pick')
            ->reject(fn (User $u) => $u->id === $ticket->raised_by);

        $this->send(
            $recipients,
            'ticket_raised',
            "New bug {$ticket->ticket_no}: {$ticket->title}",
            "{$ticket->raiser->name} raised a {$ticket->severity} ticket in {$ticket->project->name}.",
            route('tickets.show', $ticket),
            ['ticket_id' => $ticket->id, 'ticket_no' => $ticket->ticket_no]
        );
    }

    public function ticketAssigned(Ticket $ticket, ?User $actor = null): void
    {
        $recipients = collect([$ticket->assignee, $ticket->raiser])
            ->filter()
            ->unique('id')
            ->reject(fn (User $u) => $actor && $u->id === $actor->id);

        $assigneeName = $ticket->assignee?->name ?? 'Unassigned';

        $this->send(
            $recipients,
            'ticket_assigned',
            "{$ticket->ticket_no} assigned to {$assigneeName}",
            "Ticket \"{$ticket->title}\" is now assigned to {$assigneeName}.",
            route('tickets.show', $ticket),
            ['ticket_id' => $ticket->id, 'ticket_no' => $ticket->ticket_no]
        );
    }

    public function ticketMarkedInvalid(Ticket $ticket, string $reason): void
    {
        $qaHeads = $this->projectUsersWithPermission($ticket->project_id, 'ticket.invalid_decision');
        $recipients = $qaHeads->push($ticket->raiser)->filter()->unique('id');

        $this->send(
            $recipients,
            'ticket_invalid',
            "{$ticket->ticket_no} marked Invalid — QA Head review needed",
            "Reason: {$reason}",
            route('tickets.show', $ticket),
            ['ticket_id' => $ticket->id, 'ticket_no' => $ticket->ticket_no]
        );
    }

    public function ticketMarkedValid(Ticket $ticket): void
    {
        if ($ticket->raiser) {
            $this->send(
                collect([$ticket->raiser]),
                'ticket_valid',
                "{$ticket->ticket_no} validated — In Progress",
                "Developer validated \"{$ticket->title}\" and started working on a fix.",
                route('tickets.show', $ticket),
                ['ticket_id' => $ticket->id, 'ticket_no' => $ticket->ticket_no]
            );
        }
    }

    public function ticketResolved(Ticket $ticket): void
    {
        if ($ticket->raiser) {
            $this->send(
                collect([$ticket->raiser]),
                'ticket_resolved',
                "{$ticket->ticket_no} resolved — Ready for reverification",
                "A fix has been submitted for \"{$ticket->title}\". Please reverify.",
                route('tickets.show', $ticket),
                ['ticket_id' => $ticket->id, 'ticket_no' => $ticket->ticket_no]
            );
        }
    }

    public function ticketReopened(Ticket $ticket, string $comment): void
    {
        if ($ticket->assignee) {
            $this->send(
                collect([$ticket->assignee]),
                'ticket_reopened',
                "{$ticket->ticket_no} reopened (Reopen #{$ticket->reopen_count})",
                "Reverification failed: {$comment}",
                route('tickets.show', $ticket),
                ['ticket_id' => $ticket->id, 'ticket_no' => $ticket->ticket_no]
            );
        }
    }

    public function approvalPending(ApprovalRequest $request, Collection $approvers, bool $isEscalation = false): void
    {
        $ticket = $request->ticket;
        $prefix = $isEscalation ? 'ESCALATED Approval' : 'Approval Required';

        $this->send(
            $approvers,
            'approval_pending',
            "{$prefix}: {$ticket->ticket_no}",
            "Step \"{$request->currentStep?->step_name}\" requires your decision on \"{$ticket->title}\".",
            route('approvals.index'),
            ['approval_request_id' => $request->id, 'ticket_id' => $ticket->id]
        );
    }

    public function releasePublished(Release $release): void
    {
        $qaUsers = $this->projectUsersWithPermission($release->project_id, 'ticket.create');

        $this->send(
            $qaUsers,
            'release_published',
            "Release {$release->version} published for {$release->project->name}",
            "{$release->title} is ready for QA testing. Review the test guide and changelog.",
            route('releases.show', $release),
            ['release_id' => $release->id, 'project_id' => $release->project_id]
        );
    }

    public function chatMessageSent(ChatGroup $group, ChatMessage $message, array $mentionedUserIds = []): void
    {
        $activeMemberUsers = $group->activeMembers()
            ->with('user')
            ->get()
            ->pluck('user')
            ->filter()
            ->reject(fn (User $u) => $u->id === $message->sender_id);

        if (! empty($mentionedUserIds)) {
            $mentioned = $activeMemberUsers->whereIn('id', $mentionedUserIds);
            $this->send(
                $mentioned,
                'group_mention',
                "Mentioned in {$group->name}",
                "{$message->sender->name}: ".str()->limit(strip_tags((string) $message->body), 120),
                route('discussions.index', ['group' => $group->id]),
                ['group_id' => $group->id, 'message_id' => $message->id]
            );
        }

        $others = empty($mentionedUserIds)
            ? $activeMemberUsers
            : $activeMemberUsers->whereNotIn('id', $mentionedUserIds);

        $this->send(
            $others,
            'group_message',
            "New message in {$group->name}",
            "{$message->sender->name}: ".str()->limit(strip_tags((string) $message->body), 120),
            route('discussions.index', ['group' => $group->id]),
            ['group_id' => $group->id, 'message_id' => $message->id]
        );
    }

    private function projectUsersWithPermission(int $projectId, string $permission): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('projectMemberships', fn ($q) => $q->where('project_id', $projectId))
            ->get()
            ->filter(fn (User $user) => $user->hasScopedPermission($permission, $projectId));
    }

    private function send(Collection $recipients, string $eventKey, string $title, string $message, string $url, array $meta = []): void
    {
        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients->unique('id'), new BugverseNotification($eventKey, $title, $message, $url, $meta));
    }
}
