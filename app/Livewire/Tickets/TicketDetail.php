<?php

namespace App\Livewire\Tickets;

use App\Models\ChatGroup;
use App\Models\RecentlyViewedTicket;
use App\Models\Tag;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketComment;
use App\Models\TicketRelationship;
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

    // v2: Relationships, Tags, Activity Filter, Quick Upload
    public string $activityFilter = 'all';
    public string $relType = 'relates_to';
    public string $relTicketNo = '';
    public string $selectedTagId = '';
    public array $extraAttachments = [];
    public ?int $previewAttachmentId = null;

    // v3: Inline Editing
    public bool $editingInline = false;
    public string $inlineTitle = '';
    public string $inlineSeverity = '';
    public string $inlinePriority = '';

    public function mount(Ticket $ticket): void
    {
        $user = auth()->user();
        if (! $user->canAccessProject($ticket->project_id) || ! $user->hasScopedPermission('ticket.view', $ticket->project_id)) {
            abort(403);
        }

        $this->ticket = $ticket;
        $this->inlineTitle = $ticket->title;
        $this->inlineSeverity = $ticket->severity;
        $this->inlinePriority = $ticket->priority;

        RecentlyViewedTicket::updateOrCreate(
            ['user_id' => $user->id, 'ticket_id' => $ticket->id],
            ['viewed_at' => now()]
        );
    }

    public function saveInlineEdit(): void
    {
        $user = auth()->user();
        if ($this->ticket->isClosed() || ! $user->hasScopedPermission('ticket.edit', $this->ticket->project_id)) {
            abort(403);
        }
        $this->validate([
            'inlineTitle' => ['required', 'string', 'max:200'],
            'inlineSeverity' => ['required', 'string', 'max:40'],
            'inlinePriority' => ['required', 'string', 'max:40'],
        ]);

        $old = $this->ticket->only(['title', 'severity', 'priority']);
        $this->ticket->update([
            'title' => trim($this->inlineTitle),
            'severity' => $this->inlineSeverity,
            'priority' => $this->inlinePriority,
        ]);

        \App\Services\AuditLogger::log('ticket.inline_edited', Ticket::class, $this->ticket->id, $old, $this->ticket->only(['title', 'severity', 'priority']));
        $this->editingInline = false;
        $this->dispatch('toast', message: 'Ticket updated inline.');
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

    public function toggleWatch(): void
    {
        $uid = auth()->id();
        if ($this->ticket->watchers()->where('user_id', $uid)->exists()) {
            $this->ticket->watchers()->detach($uid);
            $this->dispatch('toast', message: 'Removed from watchers.');
        } else {
            $this->ticket->watchers()->attach($uid, ['created_at' => now()]);
            $this->dispatch('toast', message: 'Watching ticket.');
        }
    }

    public function toggleBookmark(): void
    {
        $uid = auth()->id();
        if ($this->ticket->bookmarkers()->where('user_id', $uid)->exists()) {
            $this->ticket->bookmarkers()->detach($uid);
            $this->dispatch('toast', message: 'Bookmark removed.');
        } else {
            $this->ticket->bookmarkers()->attach($uid, ['created_at' => now()]);
            $this->dispatch('toast', message: 'Ticket bookmarked.');
        }
    }

    public function addTag(): void
    {
        if (! auth()->user()->hasScopedPermission('ticket.edit', $this->ticket->project_id)) {
            abort(403);
        }
        if ($this->selectedTagId) {
            $this->ticket->tags()->syncWithoutDetaching([(int) $this->selectedTagId]);
            $this->selectedTagId = '';
        }
    }

    public function removeTag(int $tagId): void
    {
        if (! auth()->user()->hasScopedPermission('ticket.edit', $this->ticket->project_id)) {
            abort(403);
        }
        $this->ticket->tags()->detach($tagId);
    }

    public function addRelationship(): void
    {
        if (! auth()->user()->hasScopedPermission('ticket.edit', $this->ticket->project_id)) {
            abort(403);
        }
        $code = strtoupper(ltrim(trim($this->relTicketNo), '#'));
        $related = Ticket::where('ticket_no', $code)->first();
        if (! $related || $related->id === $this->ticket->id || ! auth()->user()->canAccessProject($related->project_id)) {
            $this->addError('relTicketNo', 'Valid accessible ticket number required.');

            return;
        }
        TicketRelationship::firstOrCreate([
            'ticket_id' => $this->ticket->id,
            'related_ticket_id' => $related->id,
            'type' => $this->relType,
        ], [
            'created_by' => auth()->id(),
            'created_at' => now(),
        ]);
        $this->relTicketNo = '';
        $this->dispatch('toast', message: "Linked {$related->ticket_no}.");
    }

    public function updatedExtraAttachments(): void
    {
        if (! auth()->user()->hasScopedPermission('ticket.edit', $this->ticket->project_id)) {
            abort(403);
        }
        $maxFiles = (int) \App\Models\SystemSetting::getValue('attachments.max_files_per_ticket', 5);
        $currentCount = $this->ticket->attachments()->where('is_annotated', false)->count();
        foreach ($this->extraAttachments as $file) {
            if ($currentCount >= $maxFiles) {
                $this->dispatch('toast', type: 'error', message: "Maximum {$maxFiles} original attachments reached.");
                break;
            }
            $path = $file->store('ticket-attachments', 'local');
            TicketAttachment::create([
                'ticket_id' => $this->ticket->id,
                'uploaded_by' => auth()->id(),
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
                'mime' => $file->getMimeType() ?? 'application/octet-stream',
                'context' => 'ticket',
            ]);
            $currentCount++;
        }
        $this->extraAttachments = [];
        $this->dispatch('toast', message: 'Attachment uploaded.');
    }

    public function saveAnnotatedAttachment(int $parentAttachmentId, string $dataUrl): void
    {
        if (! auth()->user()->canAccessProject($this->ticket->project_id)) {
            abort(403);
        }
        $parent = TicketAttachment::where('ticket_id', $this->ticket->id)->findOrFail($parentAttachmentId);
        if (! preg_match('/^data:image\/png;base64,(.+)$/', $dataUrl, $m)) {
            $this->dispatch('toast', type: 'error', message: 'Invalid annotated image data.');

            return;
        }
        $binary = base64_decode($m[1], true);
        if ($binary === false || strlen($binary) > 20 * 1024 * 1024) {
            $this->dispatch('toast', type: 'error', message: 'Annotated image exceeds size limit.');

            return;
        }
        $path = 'ticket-attachments/annotated-'.uniqid().'.png';
        \Illuminate\Support\Facades\Storage::disk('local')->put($path, $binary);

        TicketAttachment::create([
            'ticket_id' => $this->ticket->id,
            'uploaded_by' => auth()->id(),
            'file_path' => $path,
            'original_name' => 'annotated-'.pathinfo($parent->original_name, PATHINFO_FILENAME).'.png',
            'size' => strlen($binary),
            'mime' => 'image/png',
            'context' => $parent->context,
            'parent_attachment_id' => $parent->id,
            'is_annotated' => true,
        ]);

        $this->dispatch('toast', message: 'Annotated screenshot saved (original preserved).');
    }

    public function render()
    {
        $this->ticket->load([
            'project', 'module', 'environment', 'release', 'raiser', 'assignee',
            'parent:id,ticket_no,title,status', 'children:id,parent_id,ticket_no,title,status',
            'relationships.relatedTicket:id,ticket_no,title,status',
            'tags', 'watchers', 'bookmarkers',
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
            'projectTags' => Tag::where('project_id', $this->ticket->project_id)->orderBy('name')->get(),
            'isWatching' => $this->ticket->watchers->contains('id', auth()->id()),
            'isBookmarked' => $this->ticket->bookmarkers->contains('id', auth()->id()),
            'previewAttachment' => $this->previewAttachmentId ? $this->ticket->attachments->firstWhere('id', $this->previewAttachmentId) : null,
            'automationLogs' => \App\Models\AutomationLog::where('ticket_id', $this->ticket->id)->with('rule:id,name')->latest('executed_at')->get(),
            'approvalActions' => \App\Models\ApprovalAction::whereHas('approvalRequest', fn ($q) => $q->where('ticket_id', $this->ticket->id))->with(['approver:id,name', 'step:id,step_name'])->latest('acted_at')->get(),
        ]);
    }
}
