<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\TicketLifecycleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasScopedPermission('ticket.view')) {
            abort(403);
        }

        $query = Ticket::query()->with(['project:id,code,name', 'assignee:id,name', 'raiser:id,name']);
        if (! $user->hasScopedPermission('project.manage_all')) {
            $query->whereIn('project_id', $user->projectMemberships()->pluck('project_id'));
        }

        return response()->json($query->latest()->paginate(25));
    }

    public function show(Request $request, Ticket $ticket): JsonResponse
    {
        $user = $request->user();
        if (! $user->canAccessProject($ticket->project_id) || ! $user->hasScopedPermission('ticket.view', $ticket->project_id)) {
            abort(403);
        }

        return response()->json($ticket->load(['project', 'module', 'statusHistory', 'comments']));
    }

    public function pick(Request $request, Ticket $ticket, TicketLifecycleService $lifecycle): JsonResponse
    {
        $user = $request->user();
        if (! $user->canAccessProject($ticket->project_id) || ! $user->hasScopedPermission('ticket.pick', $ticket->project_id)) {
            abort(403);
        }

        return response()->json($lifecycle->pickTicket($ticket, $user));
    }
}
