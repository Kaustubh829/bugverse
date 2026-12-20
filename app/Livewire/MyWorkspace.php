<?php

namespace App\Livewire;

use App\Models\ApprovalRequest;
use App\Models\Ticket;
use App\Services\WorkflowEngineService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'My Workspace'])]
class MyWorkspace extends Component
{
    public function render(WorkflowEngineService $workflowEngine)
    {
        $user = auth()->user();

        $assignedToMe = Ticket::query()
            ->where('current_assignee_id', $user->id)
            ->where('status', '!=', Ticket::STATUS_CLOSED)
            ->with('project:id,code,name')
            ->latest('updated_at')
            ->limit(15)
            ->get();

        $reverificationQueue = Ticket::query()
            ->where('raised_by', $user->id)
            ->where('status', Ticket::STATUS_REVERIFICATION)
            ->with(['project:id,code,name', 'assignee:id,name,avatar_color'])
            ->latest('resolved_at')
            ->limit(10)
            ->get();

        $raisedByMe = Ticket::query()
            ->where('raised_by', $user->id)
            ->where('status', '!=', Ticket::STATUS_CLOSED)
            ->with('project:id,code,name')
            ->latest()
            ->limit(10)
            ->get();

        $pendingApprovals = ApprovalRequest::query()
            ->where('status', 'pending')
            ->with(['ticket.project', 'currentStep'])
            ->get()
            ->filter(fn ($req) => $workflowEngine->canUserActOnRequest($user, $req));

        return view('livewire.my-workspace', [
            'assignedToMe' => $assignedToMe,
            'reverificationQueue' => $reverificationQueue,
            'raisedByMe' => $raisedByMe,
            'pendingApprovals' => $pendingApprovals,
        ]);
    }
}
