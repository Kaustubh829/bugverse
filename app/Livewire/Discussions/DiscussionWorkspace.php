<?php

namespace App\Livewire\Discussions;

use App\Events\ChatMessageSent;
use App\Events\UserTypingInGroup;
use App\Models\ChatGroup;
use App\Models\ChatGroupMember;
use App\Models\ChatMessage;
use App\Models\ChatMessageAttachment;
use App\Models\ChatMessageReaction;
use App\Models\ChatMessageRead;
use App\Models\ChatMessageStar;
use App\Models\Project;
use App\Models\SystemSetting;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\NotificationDispatcher;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app', ['title' => 'Discussions'])]
class DiscussionWorkspace extends Component
{
    use WithFileUploads;

    public ?int $activeGroupId = null;
    public string $messageBody = '';
    public ?int $replyToId = null;
    public array $attachments = [];
    public string $messageSearch = '';
    public bool $showGroupInfo = false;
    public bool $showCreateGroup = false;
    public string $drawerTab = 'members';
    public bool $onlyStarred = false;
    public bool $onlyAttachments = false;
    public ?int $editingMessageId = null;
    public string $editingBody = '';

    // Create group form
    public string $newGroupProjectId = '';
    public string $newGroupName = '';
    public string $newGroupDesc = '';
    public array $newGroupMemberIds = [];
    public bool $newGroupAllowRemovedHistory = false;

    // Add member
    public string $addMemberUserId = '';

    public function mount(): void
    {
        $user = auth()->user();
        if (! $user->hasScopedPermission('group.view')) {
            abort(403);
        }

        $requestedGroup = request()->query('group');
        if ($requestedGroup) {
            $g = ChatGroup::find((int) $requestedGroup);
            if ($g && $user->can('view', $g)) {
                $this->activeGroupId = $g->id;
            }
        }

        if (! $this->activeGroupId) {
            $first = $this->accessibleGroups()->first();
            $this->activeGroupId = $first?->id;
        }

        if ($tagTicketId = request()->query('tag_ticket')) {
            $t = Ticket::find((int) $tagTicketId);
            if ($t && $user->canAccessProject($t->project_id)) {
                $this->messageBody = "Discussing #{$t->ticket_no}: ";
            }
        }

        $this->markGroupRead();
    }

    public function selectGroup(int $groupId): void
    {
        $group = ChatGroup::findOrFail($groupId);
        if (! auth()->user()->can('view', $group)) {
            abort(403);
        }
        $this->activeGroupId = $groupId;
        $this->replyToId = null;
        $this->messageSearch = '';
        $this->markGroupRead();
    }

    private function markGroupRead(): void
    {
        if (! $this->activeGroupId) {
            return;
        }
        $userId = auth()->id();

        ChatGroupMember::where('group_id', $this->activeGroupId)
            ->where('user_id', $userId)
            ->update(['last_read_at' => now()]);

        $unreadIds = ChatMessage::where('group_id', $this->activeGroupId)
            ->where('sender_id', '!=', $userId)
            ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $userId))
            ->pluck('id');

        foreach ($unreadIds as $mid) {
            ChatMessageRead::firstOrCreate(
                ['message_id' => $mid, 'user_id' => $userId],
                ['read_at' => now()]
            );
        }
    }

    public function createGroup(): void
    {
        $user = auth()->user();
        $projectId = (int) $this->newGroupProjectId;

        if (! $user->canAccessProject($projectId) || ! $user->hasScopedPermission('group.create', $projectId)) {
            abort(403);
        }

        $this->validate([
            'newGroupProjectId' => ['required', 'exists:projects,id'],
            'newGroupName' => ['required', 'string', 'max:80'],
            'newGroupDesc' => ['nullable', 'string', 'max:300'],
        ]);

        $group = ChatGroup::create([
            'project_id' => $projectId,
            'name' => $this->newGroupName,
            'description' => $this->newGroupDesc,
            'created_by' => $user->id,
            'allow_removed_history' => $this->newGroupAllowRemovedHistory,
        ]);

        $memberIds = collect($this->newGroupMemberIds)->map(fn ($id) => (int) $id)->push($user->id)->unique();
        foreach ($memberIds as $uid) {
            ChatGroupMember::create([
                'group_id' => $group->id,
                'user_id' => $uid,
                'role' => $uid === $user->id ? 'admin' : 'member',
                'joined_at' => now(),
            ]);
        }

        $this->activeGroupId = $group->id;
        $this->reset(['showCreateGroup', 'newGroupName', 'newGroupDesc', 'newGroupMemberIds', 'newGroupAllowRemovedHistory']);
        $this->dispatch('toast', message: "Group \"{$group->name}\" created.");
    }

    public function sendMessage(NotificationDispatcher $notifications): void
    {
        if (! $this->activeGroupId) {
            return;
        }
        $group = ChatGroup::findOrFail($this->activeGroupId);
        $user = auth()->user();

        if (! $user->can('send', $group)) {
            abort(403, 'You are not an active member of this group.');
        }

        $maxMb = (int) SystemSetting::getValue('chat.max_size_mb', 15);
        $allowedExt = implode(',', (array) SystemSetting::getValue('chat.allowed_extensions', ['png', 'jpg', 'jpeg', 'gif', 'mp4', 'pdf', 'txt', 'log', 'docx', 'xlsx']));

        $this->validate([
            'messageBody' => ['nullable', 'string', 'max:4000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:'.($maxMb * 1024), "mimes:{$allowedExt}"],
        ]);

        if (trim($this->messageBody) === '' && empty($this->attachments)) {
            return;
        }

        // Detect #TICKET-NO tag
        $ticketId = null;
        if (preg_match('/#([A-Z0-9]+-\d+)/i', $this->messageBody, $m)) {
            $ticket = Ticket::where('ticket_no', strtoupper($m[1]))->first();
            if ($ticket && $user->canAccessProject($ticket->project_id)) {
                $ticketId = $ticket->id;
            }
        }

        // Detect @mentions
        $mentionedIds = [];
        if (preg_match_all('/@([A-Za-z0-9_\.\'\s]{2,30})/', $this->messageBody, $matches)) {
            $groupUsers = $group->activeMembers()->with('user')->get()->pluck('user')->filter();
            foreach ($matches[1] as $nameFragment) {
                $found = $groupUsers->first(fn ($u) => stripos($u->name, trim($nameFragment)) === 0);
                if ($found) {
                    $mentionedIds[] = $found->id;
                }
            }
        }

        $message = ChatMessage::create([
            'group_id' => $group->id,
            'sender_id' => $user->id,
            'body' => trim($this->messageBody) !== '' ? $this->messageBody : null,
            'ticket_id' => $ticketId,
            'reply_to_id' => $this->replyToId,
            'mentions' => array_values(array_unique($mentionedIds)),
        ]);

        foreach ($this->attachments as $file) {
            $mime = $file->getMimeType() ?? 'application/octet-stream';
            $mediaType = str_starts_with($mime, 'image/') ? 'image' : (str_starts_with($mime, 'video/') ? 'video' : 'document');
            $path = $file->store('chat-attachments', 'local');

            ChatMessageAttachment::create([
                'message_id' => $message->id,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
                'mime' => $mime,
                'media_type' => $mediaType,
            ]);
        }

        try {
            broadcast(new ChatMessageSent($message))->toOthers();
        } catch (\Throwable) {
            // Reverb server optional during offline unit tests
        }

        $notifications->chatMessageSent($group, $message, $mentionedIds);

        $this->reset(['messageBody', 'replyToId', 'attachments']);
        $this->markGroupRead();
    }

    public function notifyTyping(): void
    {
        if (! $this->activeGroupId) {
            return;
        }
        try {
            broadcast(new UserTypingInGroup($this->activeGroupId, auth()->id(), auth()->user()->name))->toOthers();
        } catch (\Throwable) {
        }
    }

    public function toggleReaction(int $messageId, string $emoji): void
    {
        $userId = auth()->id();
        $existing = ChatMessageReaction::where('message_id', $messageId)
            ->where('user_id', $userId)
            ->where('emoji', $emoji)
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            ChatMessageReaction::create([
                'message_id' => $messageId,
                'user_id' => $userId,
                'emoji' => $emoji,
                'created_at' => now(),
            ]);
        }
    }

    public function deleteMessage(int $messageId): void
    {
        $msg = ChatMessage::findOrFail($messageId);
        $user = auth()->user();
        if ($msg->sender_id !== $user->id && ! $user->hasScopedPermission('group.moderate', $msg->group->project_id)) {
            abort(403);
        }

        $msg->delete();
        AuditLogger::log('chat.message_deleted', ChatMessage::class, $msg->id);
        $this->dispatch('toast', message: 'Message deleted.');
    }

    public function togglePin(int $messageId): void
    {
        $msg = ChatMessage::findOrFail($messageId);
        $user = auth()->user();
        if (! $user->can('send', $msg->group)) {
            abort(403);
        }
        $msg->update(['is_pinned' => ! $msg->is_pinned]);
        $this->dispatch('toast', message: $msg->is_pinned ? 'Message pinned.' : 'Message unpinned.');
    }

    public function toggleStar(int $messageId): void
    {
        $msg = ChatMessage::findOrFail($messageId);
        if (! auth()->user()->can('view', $msg->group)) {
            abort(403);
        }
        $existing = ChatMessageStar::where('message_id', $messageId)->where('user_id', auth()->id())->first();
        if ($existing) {
            $existing->delete();
        } else {
            ChatMessageStar::create(['message_id' => $messageId, 'user_id' => auth()->id(), 'created_at' => now()]);
        }
    }

    public function startEdit(int $messageId): void
    {
        $msg = ChatMessage::findOrFail($messageId);
        if ($msg->sender_id !== auth()->id()) {
            abort(403);
        }
        $this->editingMessageId = $msg->id;
        $this->editingBody = (string) $msg->body;
    }

    public function saveEdit(): void
    {
        if (! $this->editingMessageId) {
            return;
        }
        $msg = ChatMessage::findOrFail($this->editingMessageId);
        if ($msg->sender_id !== auth()->id()) {
            abort(403);
        }
        $this->validate(['editingBody' => ['required', 'string', 'max:4000']]);
        $history = $msg->edit_history ?? [];
        $history[] = ['body' => $msg->body, 'edited_at' => now()->toIso8601String()];

        $msg->update([
            'body' => $this->editingBody,
            'edited_at' => now(),
            'edit_history' => $history,
        ]);

        $this->reset(['editingMessageId', 'editingBody']);
        $this->dispatch('toast', message: 'Message updated.');
    }

    public function addMember(): void
    {
        $group = ChatGroup::findOrFail($this->activeGroupId);
        if (! auth()->user()->can('manageMembers', $group)) {
            abort(403);
        }

        $this->validate(['addMemberUserId' => ['required', 'exists:users,id']]);

        ChatGroupMember::updateOrCreate(
            ['group_id' => $group->id, 'user_id' => (int) $this->addMemberUserId],
            ['removed_at' => null, 'joined_at' => now(), 'role' => 'member']
        );

        $this->addMemberUserId = '';
        $this->dispatch('toast', message: 'Member added to group.');
    }

    public function removeMember(int $memberId): void
    {
        $group = ChatGroup::findOrFail($this->activeGroupId);
        if (! auth()->user()->can('manageMembers', $group)) {
            abort(403);
        }

        ChatGroupMember::where('group_id', $group->id)
            ->where('id', $memberId)
            ->update(['removed_at' => now()]);
        $this->dispatch('toast', message: 'Member removed from group.');
    }

    private function accessibleGroups()
    {
        $user = auth()->user();

        return ChatGroup::query()
            ->with('project:id,code,name')
            ->whereHas('members', function ($q) use ($user) {
                $q->where('user_id', $user->id)->where(function ($sub) {
                    $sub->whereNull('removed_at')->orWhereHas('group', fn ($g) => $g->where('allow_removed_history', true));
                });
            })
            ->orWhere(function ($q) use ($user) {
                if ($user->hasScopedPermission('project.manage_all')) {
                    $q->whereNotNull('id');
                } else {
                    $q->whereRaw('1 = 0');
                }
            })
            ->orderBy('name')
            ->get();
    }

    public function render()
    {
        $user = auth()->user();
        $groups = $this->accessibleGroups()->map(function (ChatGroup $g) use ($user) {
            $member = $g->members()->where('user_id', $user->id)->first();
            $lastRead = $member?->last_read_at ?? $member?->joined_at ?? now()->subYears(5);
            $g->unread_count = ChatMessage::where('group_id', $g->id)
                ->where('sender_id', '!=', $user->id)
                ->where('created_at', '>', $lastRead)
                ->count();

            return $g;
        });

        $activeGroup = $this->activeGroupId ? ChatGroup::with(['project', 'activeMembers.user'])->find($this->activeGroupId) : null;
        $messages = collect();

        if ($activeGroup && $user->can('view', $activeGroup)) {
            $messages = ChatMessage::withTrashed()
                ->where('group_id', $activeGroup->id)
                ->when($this->messageSearch !== '', fn ($q) => $q->where('body', 'like', '%'.$this->messageSearch.'%'))
                ->when($this->onlyStarred, fn ($q) => $q->whereHas('stars', fn ($s) => $s->where('user_id', $user->id)))
                ->when($this->onlyAttachments, fn ($q) => $q->has('attachments'))
                ->with(['sender', 'ticket.project', 'replyTo.sender', 'attachments', 'reactions', 'reads', 'stars'])
                ->orderBy('created_at')
                ->limit(150)
                ->get();
        }

        $pinnedMessages = $activeGroup
            ? ChatMessage::where('group_id', $activeGroup->id)->where('is_pinned', true)->with('sender:id,name')->latest()->get()
            : collect();

        $sharedMedia = $activeGroup
            ? ChatMessageAttachment::whereHas('message', fn ($q) => $q->where('group_id', $activeGroup->id))->latest()->limit(30)->get()
            : collect();

        $projects = $user->hasScopedPermission('project.manage_all')
            ? Project::orderBy('name')->get(['id', 'code', 'name'])
            : $user->projects()->orderBy('name')->get(['projects.id', 'projects.code', 'projects.name']);

        return view('livewire.discussions.discussion-workspace', [
            'groups' => $groups,
            'activeGroup' => $activeGroup,
            'messages' => $messages,
            'pinnedMessages' => $pinnedMessages,
            'sharedMedia' => $sharedMedia,
            'projects' => $projects,
            'allUsers' => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
