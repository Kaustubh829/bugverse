<?php

namespace App\Livewire\Releases;

use App\Models\Release;
use App\Models\ReleaseRevision;
use App\Models\ReleaseSignoff;
use App\Models\ReleaseTestCase;
use App\Models\ReleaseTestExecution;
use App\Models\User;
use App\Services\HtmlSanitizer;
use App\Services\NotificationDispatcher;
use App\Services\TicketLifecycleService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'Release Detail'])]
class ReleaseDetail extends Component
{
    public Release $release;
    public bool $editing = false;
    public string $title = '';
    public string $change_log = '';
    public string $test_guide = '';
    public string $change_summary = '';

    // v2: Interactive QA Test Cases & Sign-off
    public bool $showAddTestCase = false;
    public string $tcTitle = '';
    public string $tcPreconditions = '';
    public string $tcSteps = '';
    public string $tcExpected = '';
    public string $tcPriority = 'p2';
    public string $tcTesterId = '';
    public array $tcActuals = [];
    public string $signoffComment = '';

    public function mount(Release $release): void
    {
        $user = auth()->user();
        if (! $user->canAccessProject($release->project_id) || ! $user->hasScopedPermission('release.view', $release->project_id)) {
            abort(403);
        }

        $this->release = $release;
        $this->title = $release->title;
        $this->change_log = $release->change_log;
        $this->test_guide = $release->test_guide;
    }

    public function publish(NotificationDispatcher $notifications): void
    {
        if (! auth()->user()->hasScopedPermission('release.publish', $this->release->project_id)) {
            abort(403);
        }

        $this->release->update([
            'status' => 'published',
            'published_at' => $this->release->published_at ?? now(),
        ]);

        $notifications->releasePublished($this->release);
        $this->dispatch('toast', message: 'Release published and QA team notified.');
    }

    public function saveEdit(): void
    {
        if (! auth()->user()->hasScopedPermission('release.edit', $this->release->project_id)) {
            abort(403);
        }

        $this->validate([
            'title' => ['required', 'string', 'max:200'],
            'change_log' => ['required', 'string'],
            'test_guide' => ['required', 'string'],
        ]);

        $newRev = $this->release->revision_number + 1;
        $this->release->update([
            'title' => $this->title,
            'change_log' => HtmlSanitizer::clean($this->change_log),
            'test_guide' => HtmlSanitizer::clean($this->test_guide),
            'revision_number' => $newRev,
        ]);

        ReleaseRevision::create([
            'release_id' => $this->release->id,
            'editor_id' => auth()->id(),
            'revision_number' => $newRev,
            'snapshot' => $this->release->only(['version', 'title', 'change_log', 'test_guide', 'status']),
            'change_summary' => $this->change_summary ?: "Edited revision #{$newRev}",
            'created_at' => now(),
        ]);

        $this->editing = false;
        $this->change_summary = '';
        $this->dispatch('toast', message: "Saved revision #{$newRev}.");
    }

    public function addTestCase(): void
    {
        if (! auth()->user()->hasScopedPermission('release.edit', $this->release->project_id)) {
            abort(403);
        }
        $this->validate([
            'tcTitle' => ['required', 'string', 'max:200'],
            'tcSteps' => ['required', 'string'],
            'tcExpected' => ['required', 'string'],
        ]);

        ReleaseTestCase::create([
            'release_id' => $this->release->id,
            'title' => $this->tcTitle,
            'preconditions' => $this->tcPreconditions ?: null,
            'steps' => $this->tcSteps,
            'expected_result' => $this->tcExpected,
            'priority' => $this->tcPriority,
            'assigned_tester_id' => $this->tcTesterId ? (int) $this->tcTesterId : null,
            'status' => 'untested',
            'created_by' => auth()->id(),
        ]);

        $this->reset(['showAddTestCase', 'tcTitle', 'tcPreconditions', 'tcSteps', 'tcExpected', 'tcTesterId']);
        $this->dispatch('toast', message: 'Test case added to release.');
    }

    public function updateTestCaseStatus(int $tcId, string $status): void
    {
        $user = auth()->user();
        if (! $user->canAccessProject($this->release->project_id) || ! $user->hasScopedPermission('ticket.reverify', $this->release->project_id)) {
            if (! $user->hasScopedPermission('release.edit', $this->release->project_id)) {
                abort(403);
            }
        }
        $tc = ReleaseTestCase::where('release_id', $this->release->id)->findOrFail($tcId);
        $actual = $this->tcActuals[$tcId] ?? $tc->actual_result;
        $tc->update(['status' => $status, 'actual_result' => $actual]);

        ReleaseTestExecution::create([
            'test_case_id' => $tc->id,
            'executor_id' => $user->id,
            'status' => $status,
            'actual_result' => $actual,
            'executed_at' => now(),
        ]);

        $this->dispatch('toast', message: "Test case marked {$status}.");
    }

    public function createBugFromTestCase(int $tcId, TicketLifecycleService $lifecycle)
    {
        $user = auth()->user();
        if (! $user->hasScopedPermission('ticket.create', $this->release->project_id)) {
            abort(403);
        }
        $tc = ReleaseTestCase::where('release_id', $this->release->id)->findOrFail($tcId);
        $moduleId = $this->release->modules()->first()?->id
            ?? $this->release->project->modules()->firstOrFail()->id;

        $ticket = $lifecycle->createTicket($user, [
            'project_id' => $this->release->project_id,
            'module_id' => $moduleId,
            'release_id' => $this->release->id,
            'build_version' => $this->release->build_number ?: $this->release->version,
            'severity' => $tc->priority === 'p0' ? 'critical' : ($tc->priority === 'p1' ? 'high' : 'medium'),
            'priority' => $tc->priority,
            'title' => "[{$this->release->version}] Failed Test: {$tc->title}",
            'description' => "<p>Raised from failed release test case #{$tc->id}.</p>",
            'steps_to_reproduce' => nl2br(e($tc->steps)),
            'expected_result' => nl2br(e($tc->expected_result)),
            'actual_result' => nl2br(e((string) $tc->actual_result)),
        ]);

        $tc->update(['linked_ticket_id' => $ticket->id]);
        session()->flash('success', "Bug {$ticket->ticket_no} created from failed test case.");

        return $this->redirectRoute('tickets.show', $ticket);
    }

    public function signOff(string $decision): void
    {
        $user = auth()->user();
        if (! $user->hasScopedPermission('approval.act', $this->release->project_id) && ! $user->hasScopedPermission('release.publish', $this->release->project_id)) {
            abort(403);
        }
        ReleaseSignoff::create([
            'release_id' => $this->release->id,
            'signer_id' => $user->id,
            'decision' => $decision,
            'comment' => $this->signoffComment ?: null,
            'signed_at' => now(),
        ]);
        $this->signoffComment = '';
        $this->dispatch('toast', message: "Release sign-off recorded ({$decision}).");
    }

    public function render()
    {
        $this->release->load([
            'project', 'developer', 'modules', 'attachments', 'revisions.editor',
            'raisedTickets.assignee', 'fixedTickets',
            'testCases.assignedTester', 'testCases.linkedTicket', 'testCases.executions.executor',
            'signoffs.signer',
        ]);

        return view('livewire.releases.release-detail', [
            'readiness' => $this->release->readinessSummary(),
            'testers' => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
