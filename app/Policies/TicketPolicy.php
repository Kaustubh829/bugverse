<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function view(User $user, Ticket $ticket): bool
    {
        return $user->canAccessProject($ticket->project_id)
            && $user->hasScopedPermission('ticket.view', $ticket->project_id);
    }

    public function create(User $user, ?int $projectId = null): bool
    {
        if ($projectId !== null && ! $user->canAccessProject($projectId)) {
            return false;
        }

        return $user->hasScopedPermission('ticket.create', $projectId);
    }

    public function update(User $user, Ticket $ticket): bool
    {
        if ($ticket->isClosed()) {
            return false;
        }

        return $user->canAccessProject($ticket->project_id)
            && $user->hasScopedPermission('ticket.edit', $ticket->project_id);
    }

    public function pick(User $user, Ticket $ticket): bool
    {
        return $user->canAccessProject($ticket->project_id)
            && $user->hasScopedPermission('ticket.pick', $ticket->project_id);
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->canAccessProject($ticket->project_id)
            && $user->hasScopedPermission('ticket.assign', $ticket->project_id);
    }

    public function validateTicket(User $user, Ticket $ticket): bool
    {
        return $user->canAccessProject($ticket->project_id)
            && ($user->hasScopedPermission('ticket.mark_valid', $ticket->project_id)
                || $user->hasScopedPermission('ticket.mark_invalid', $ticket->project_id));
    }

    public function invalidDecision(User $user, Ticket $ticket): bool
    {
        return $user->canAccessProject($ticket->project_id)
            && $user->hasScopedPermission('ticket.invalid_decision', $ticket->project_id);
    }

    public function resolve(User $user, Ticket $ticket): bool
    {
        return $user->canAccessProject($ticket->project_id)
            && $user->hasScopedPermission('ticket.resolve', $ticket->project_id);
    }

    public function reverify(User $user, Ticket $ticket): bool
    {
        return $user->canAccessProject($ticket->project_id)
            && $user->hasScopedPermission('ticket.reverify', $ticket->project_id);
    }

    public function reopenClosed(User $user, Ticket $ticket): bool
    {
        return $user->canAccessProject($ticket->project_id)
            && $user->hasScopedPermission('ticket.reopen_closed', $ticket->project_id);
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return $user->canAccessProject($ticket->project_id)
            && $user->hasScopedPermission('ticket.comment', $ticket->project_id);
    }
}
