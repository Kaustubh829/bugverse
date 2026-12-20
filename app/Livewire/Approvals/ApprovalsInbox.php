<?php

namespace App\Livewire\Approvals;

use App\Models\ApprovalDelegation;
use App\Models\ApprovalRequest;
use App\Models\User;
use App\Services\WorkflowEngineService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'Approvals Inbox'])]
class ApprovalsInbox extends Component
{
    public string $tab = 'pending';
    public array $comments = [];

    public bool $showDelegateForm = false;
    public string $delegate_id = '';
    public string $starts_at = '';
    public string $ends_at = '';

    public function mount(): void
    {
        if (! auth()->user()->hasScopedPermission('approval.view')) {
            abort(403);
        }
        $this->starts_at = now()->format('Y-m-d\TH:i');
        $this->ends_at = now()->addDays(7)->format('Y-m-d\TH:i');
    }

    public function act(int $requestId, string $action, WorkflowEngineService $engine): void
    {
        $request = ApprovalRequest::with(['ticket', 'currentStep'])->findOrFail($requestId);
        $user = auth()->user();

        if (! $engine->canUserActOnRequest($user, $request)) {
            abort(403, 'You are not authorized to act on this approval request.');
        }

        $comment = $this->comments[$requestId] ?? '';

        try {
            $engine->act($request, $user, $action, $comment);
            unset($this->comments[$requestId]);
            $this->dispatch('toast', message: "Approval request {$action}.");
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function saveDelegation(): void
    {
        if (! auth()->user()->hasScopedPermission('approval.delegate')) {
            abort(403);
        }

        $this->validate([
            'delegate_id' => ['required', 'exists:users,id', 'different:'.auth()->id()],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);

        ApprovalDelegation::create([
            'delegator_id' => auth()->id(),
            'delegate_id' => (int) $this->delegate_id,
            'starts_at' => $this->starts_at,
            'ends_at' => $this->ends_at,
            'is_active' => true,
        ]);

        $this->reset(['showDelegateForm', 'delegate_id']);
        $this->dispatch('toast', message: 'Approval delegation active.');
    }

    public function revokeDelegation(int $id): void
    {
        ApprovalDelegation::where('delegator_id', auth()->id())->where('id', $id)->update(['is_active' => false]);
        $this->dispatch('toast', message: 'Delegation revoked.');
    }

    public function render(WorkflowEngineService $engine)
    {
        $user = auth()->user();

        $pending = ApprovalRequest::query()
            ->where('status', 'pending')
            ->with(['ticket.project', 'ticket.raiser', 'currentStep', 'workflowVersion.workflow'])
            ->latest()
            ->get()
            ->filter(fn ($req) => $engine->canUserActOnRequest($user, $req));

        $history = ApprovalRequest::query()
            ->whereIn('status', ['approved', 'rejected', 'sent_back'])
            ->with(['ticket.project', 'workflowVersion.workflow', 'actions.approver'])
            ->latest('completed_at')
            ->limit(25)
            ->get();

        $delegations = ApprovalDelegation::where('delegator_id', $user->id)
            ->where('is_active', true)
            ->with('delegate')
            ->get();

        return view('livewire.approvals.approvals-inbox', [
            'pending' => $pending,
            'history' => $history,
            'delegations' => $delegations,
            'users' => User::where('is_active', true)->where('id', '!=', $user->id)->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
