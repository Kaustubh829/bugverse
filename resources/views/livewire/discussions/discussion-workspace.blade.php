<div class="h-[calc(100vh-7.5rem)] flex bv-card overflow-hidden"
     x-data="{
         groupId: @entangle('activeGroupId'),
         mobilePane: '{{ $activeGroupId ? 'chat' : 'groups' }}',
         online: navigator.onLine,
         sendFailed: false,
         mentionOpen: false,
         typingUser: null,
         typingTimer: null,
         init() {
             window.addEventListener('online', () => this.online = true);
             window.addEventListener('offline', () => this.online = false);
             this.subscribe(this.groupId);
             this.restoreDraft(this.groupId);
             this.$watch('groupId', (val) => {
                 this.subscribe(val);
                 this.restoreDraft(val);
                 if (val) this.mobilePane = 'chat';
             });
         },
         restoreDraft(id) {
             if (!id) return;
             const saved = localStorage.getItem('bv-chat-draft-' + id);
             if (saved && !$wire.messageBody) {
                 $wire.set('messageBody', saved, false);
             }
         },
         saveDraft(val) {
             if (!this.groupId) return;
             localStorage.setItem('bv-chat-draft-' + this.groupId, val || '');
         },
         insertMention(name) {
             const cur = $wire.messageBody || '';
             $wire.set('messageBody', cur.replace(/@\w*$/, '@' + name + ' '), false);
             this.mentionOpen = false;
             this.$refs.chatInput?.focus();
         },
         subscribe(id) {
             if (!id || !window.Echo) return;
             window.Echo.private('chat.group.' + id)
                 .listen('.message.sent', () => { $wire.$refresh(); })
                 .listen('.user.typing', (e) => {
                     if (e.userId !== {{ auth()->id() }}) {
                         this.typingUser = e.userName;
                         clearTimeout(this.typingTimer);
                         this.typingTimer = setTimeout(() => this.typingUser = null, 2500);
                     }
                 });
         }
     }"
     wire:poll.5s>

    {{-- Left Sidebar: Groups --}}
    <div :class="mobilePane === 'groups' ? 'flex w-full md:w-72' : 'hidden md:flex md:w-72'"
         class="border-r border-bv-border flex-col bg-bv-surface shrink-0">
        <div class="p-3 border-b border-bv-border flex items-center justify-between">
            <h1 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Discussion Groups</h1>
            @scopedcan('group.create')
                <button wire:click="$toggle('showCreateGroup')" class="bv-btn-primary py-1 px-2 text-[11px]">+ Group</button>
            @endscopedcan
        </div>

        @if($showCreateGroup)
            <form wire:submit="createGroup" class="p-3 border-b border-bv-border bg-bv-elevated/60 space-y-2 text-xs">
                <select wire:model="newGroupProjectId" class="bv-input text-xs">
                    <option value="">Select project...</option>
                    @foreach($projects as $p)
                        <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                    @endforeach
                </select>
                <input wire:model="newGroupName" type="text" placeholder="Group name..." class="bv-input text-xs">
                <select wire:model="newGroupMemberIds" multiple class="bv-input text-xs h-20">
                    @foreach($allUsers as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
                <label class="flex items-center gap-1.5 text-[11px] text-bv-muted">
                    <input type="checkbox" wire:model="newGroupAllowRemovedHistory" class="rounded border-bv-border">
                    <span>Allow removed members to read old history</span>
                </label>
                <div class="flex gap-1.5">
                    <button type="submit" class="bv-btn-primary flex-1">Create</button>
                    <button type="button" wire:click="$set('showCreateGroup', false)" class="bv-btn-secondary">Cancel</button>
                </div>
            </form>
        @endif

        <div class="flex-1 overflow-y-auto divide-y divide-bv-border/60">
            @forelse($groups as $g)
                <button wire:click="selectGroup({{ $g->id }})"
                        class="w-full text-left px-3 py-2.5 flex items-center justify-between gap-2 hover:bg-bv-elevated/60 transition-colors {{ $activeGroupId === $g->id ? 'bg-bv-accent-soft/70' : '' }}">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="font-mono text-[10px] font-semibold text-bv-accent">{{ $g->project?->code }}</span>
                            <span class="text-xs font-medium text-bv-text truncate">{{ $g->name }}</span>
                        </div>
                        <p class="text-[11px] text-bv-subtle truncate">{{ $g->description ?: 'Project bug discussion' }}</p>
                    </div>
                    @if($g->unread_count > 0)
                        <span class="px-1.5 py-0.5 rounded-full bg-bv-accent text-white text-[10px] font-semibold shrink-0">{{ $g->unread_count }}</span>
                    @endif
                </button>
            @empty
                <div class="p-6 text-center text-xs text-bv-subtle">No discussion groups yet.</div>
            @endforelse
        </div>
    </div>

    {{-- Main Chat Area --}}
    @if($activeGroup)
        <div :class="mobilePane === 'chat' ? 'flex' : 'hidden md:flex'"
             class="flex-1 flex-col min-w-0 bg-bv-bg/50">
            {{-- Group Header --}}
            <div class="px-3 sm:px-4 py-2.5 bg-bv-surface border-b border-bv-border flex flex-wrap items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-2 min-w-0">
                    <button type="button" @click="mobilePane = 'groups'" class="md:hidden p-1 rounded border border-bv-border text-bv-muted hover:text-bv-text" title="Back to groups">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    </button>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-[11px] font-semibold px-1.5 py-0.5 rounded bg-bv-accent-soft text-bv-accent shrink-0">{{ $activeGroup->project->code }}</span>
                            <h2 class="text-sm font-semibold text-bv-text truncate">{{ $activeGroup->name }}</h2>
                        </div>
                        <p class="text-[11px] text-bv-subtle flex items-center gap-2">
                            <span>{{ $activeGroup->activeMembers->count() }} members</span>
                            <span class="inline-flex items-center gap-1" :class="online ? 'text-emerald-600' : 'text-rose-600'">
                                <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                <span x-text="online ? 'Connected' : 'Offline'"></span>
                            </span>
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-1.5">
                    <button wire:click="$toggle('onlyStarred')" class="bv-btn-secondary py-1 text-[11px] {{ $onlyStarred ? 'bg-amber-50 text-amber-700 border-amber-300' : '' }}" title="Starred messages">★</button>
                    <button wire:click="$toggle('onlyAttachments')" class="bv-btn-secondary py-1 text-[11px] {{ $onlyAttachments ? 'bg-bv-accent-soft text-bv-accent' : '' }}" title="With attachments">Files</button>
                    <input wire:model.live.debounce.250ms="messageSearch" type="text" placeholder="Search..." class="bv-input w-24 sm:w-36 py-1 text-xs">
                    <button wire:click="$toggle('showGroupInfo')" class="bv-btn-secondary py-1 shrink-0">
                        <i data-lucide="users" class="w-3.5 h-3.5"></i> <span class="hidden sm:inline">Info</span>
                    </button>
                </div>
            </div>

            {{-- Pinned Messages Banner --}}
            @if($pinnedMessages->isNotEmpty())
                <div class="px-4 py-1.5 bg-amber-50/70 dark:bg-amber-950/30 border-b border-bv-border text-[11px] flex items-center justify-between gap-2">
                    <span class="truncate"><strong>Pinned:</strong> {{ $pinnedMessages->first()->sender?->name }} — {{ str()->limit($pinnedMessages->first()->body, 90) }}</span>
                    <span class="font-mono text-[10px] text-bv-subtle shrink-0">{{ $pinnedMessages->count() }} pinned</span>
                </div>
            @endif

            {{-- Messages Stream --}}
            <div class="flex-1 overflow-y-auto overflow-x-hidden p-3 sm:p-4 space-y-3" id="chatScrollArea">
                @php $lastDate = null; @endphp
                @foreach($messages as $msg)
                    @php
                        $isMine = $msg->sender_id === auth()->id();
                        $msgDate = $msg->created_at->toDateString();
                        $dateLabel = $msg->created_at->isToday() ? 'Today' : ($msg->created_at->isYesterday() ? 'Yesterday' : $msg->created_at->format('M d, Y'));
                    @endphp
                    @if($lastDate !== $msgDate)
                        @php $lastDate = $msgDate; @endphp
                        <div class="flex justify-center my-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-bv-elevated border border-bv-border text-[10px] font-medium text-bv-subtle">{{ $dateLabel }}</span>
                        </div>
                    @endif
                    <div id="msg-{{ $msg->id }}" class="flex {{ $isMine ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[92%] sm:max-w-lg min-w-0 {{ $isMine ? 'bg-bv-accent text-white' : 'bg-bv-surface border border-bv-border text-bv-text' }} rounded-xl px-3.5 py-2.5 shadow-bv-sm space-y-1.5">
                            <div class="flex items-center justify-between gap-3 text-[10px] {{ $isMine ? 'text-white/80' : 'text-bv-subtle' }}">
                                <span class="font-semibold">{{ $msg->sender?->name }}</span>
                                <span>{{ $msg->created_at->format('H:i') }} @if($msg->edited_at) (edited) @endif</span>
                            </div>

                            @if($msg->replyTo)
                                <a href="#msg-{{ $msg->replyTo->id }}"
                                   class="block text-[11px] px-2 py-1 rounded {{ $isMine ? 'bg-white/15 text-white/90' : 'bg-bv-elevated text-bv-muted' }} border-l-2 border-current hover:opacity-90">
                                    <span class="font-semibold">{{ $msg->replyTo->sender?->name }}:</span>
                                    {{ $msg->replyTo->trashed() ? 'Deleted message' : str()->limit($msg->replyTo->body, 70) }}
                                </a>
                            @endif

                            @if($msg->trashed())
                                <p class="text-xs italic opacity-75">This message was deleted by user.</p>
                            @elseif($editingMessageId === $msg->id)
                                <form wire:submit="saveEdit" class="flex gap-1.5">
                                    <input wire:model="editingBody" type="text" class="bv-input text-xs text-bv-text flex-1">
                                    <button type="submit" class="bv-btn-secondary py-1 text-[11px]">Save</button>
                                    <button type="button" wire:click="$set('editingMessageId', null)" class="text-[11px]">Cancel</button>
                                </form>
                            @else
                                @if($msg->body)
                                    <p class="text-xs whitespace-pre-wrap leading-relaxed">{{ $msg->body }}</p>
                                @endif

                                @if($msg->ticket)
                                    <a href="{{ route('tickets.show', $msg->ticket) }}"
                                       class="block p-2 rounded-md {{ $isMine ? 'bg-white/15 hover:bg-white/20 text-white' : 'bg-bv-elevated hover:bg-bv-border/60 text-bv-text' }} border {{ $isMine ? 'border-white/20' : 'border-bv-border' }} transition-colors">
                                        <div class="flex items-center justify-between gap-2 text-[10px]">
                                            <span class="font-mono font-semibold">{{ $msg->ticket->ticket_no }}</span>
                                            <span class="uppercase">{{ $msg->ticket->severity }}</span>
                                        </div>
                                        <p class="text-[11px] font-medium truncate mt-0.5">{{ $msg->ticket->title }}</p>
                                    </a>
                                @endif

                                @foreach($msg->attachments as $att)
                                    <a href="{{ route('attachments.chat.download', $att) }}"
                                       class="flex items-center gap-2 px-2.5 py-1.5 rounded text-[11px] {{ $isMine ? 'bg-white/15 text-white' : 'bg-bv-elevated text-bv-text' }}">
                                        <i data-lucide="paperclip" class="w-3.5 h-3.5"></i>
                                        <span class="truncate">{{ $att->original_name }}</span>
                                    </a>
                                @endforeach

                                {{-- Reactions + Actions --}}
                                <div class="flex items-center justify-between gap-3 pt-1 text-[10px]">
                                    <div class="flex flex-wrap items-center gap-1">
                                        @foreach($msg->reactions->groupBy('emoji') as $emoji => $group)
                                            <button wire:click="toggleReaction({{ $msg->id }}, '{{ $emoji }}')"
                                                    class="px-1.5 py-0.5 rounded-full {{ $isMine ? 'bg-white/20' : 'bg-bv-elevated border border-bv-border' }}">
                                                {{ $emoji }} {{ $group->count() }}
                                            </button>
                                        @endforeach
                                        @foreach(['👍', '❤️', '👀'] as $quickEmoji)
                                            <button wire:click="toggleReaction({{ $msg->id }}, '{{ $quickEmoji }}')" class="opacity-60 hover:opacity-100">{{ $quickEmoji }}</button>
                                        @endforeach
                                    </div>
                                    <div class="flex items-center gap-2 {{ $isMine ? 'text-white/80' : 'text-bv-subtle' }}">
                                        <button wire:click="$set('replyToId', {{ $msg->id }})" class="hover:underline">Reply</button>
                                        <button wire:click="togglePin({{ $msg->id }})" class="hover:underline">{{ $msg->is_pinned ? 'Unpin' : 'Pin' }}</button>
                                        <button wire:click="toggleStar({{ $msg->id }})" class="hover:underline">{{ $msg->stars->contains('user_id', auth()->id()) ? '★' : '☆' }}</button>
                                        @if($isMine)
                                            <button wire:click="startEdit({{ $msg->id }})" class="hover:underline">Edit</button>
                                        @endif
                                        @if($isMine || auth()->user()->hasScopedPermission('group.moderate', $activeGroup->project_id))
                                            <button wire:click="deleteMessage({{ $msg->id }})" class="hover:underline">Delete</button>
                                        @endif
                                        @if($isMine && $msg->reads->count() > 0)
                                            <span title="Seen by {{ $msg->reads->count() }}">&#10003;&#10003; {{ $msg->reads->count() }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Typing Indicator --}}
            <div x-show="typingUser" x-cloak class="px-4 py-1 text-[11px] text-bv-subtle italic">
                <span x-text="typingUser"></span> is typing...
            </div>

            {{-- Composer with Mention Autocomplete, Drag-and-Drop & Retry --}}
            <form @submit.prevent="if (!online) { sendFailed = true; return; } sendFailed = false; localStorage.removeItem('bv-chat-draft-' + groupId); $wire.sendMessage()"
                  @dragover.prevent
                  @drop.prevent="if ($event.dataTransfer.files.length) { $wire.uploadMultiple('attachments', $event.dataTransfer.files); }"
                  class="relative p-3 bg-bv-surface border-t border-bv-border space-y-2 shrink-0">
                <div x-show="sendFailed" x-cloak class="flex items-center justify-between px-2.5 py-1 rounded bg-rose-50 text-rose-700 text-[11px]">
                    <span>Connection offline — message queued in draft.</span>
                    <button type="submit" class="font-semibold underline">Retry</button>
                </div>
                <div x-show="mentionOpen" x-cloak class="absolute bottom-16 left-12 w-56 bv-card p-1.5 z-30 shadow-bv-md space-y-0.5 text-xs">
                    @foreach($activeGroup->activeMembers as $gm)
                        <button type="button" @click="insertMention('{{ addslashes($gm->user?->name ?? '') }}')" class="w-full text-left px-2 py-1 rounded hover:bg-bv-elevated">
                            {{ $gm->user?->name }}
                        </button>
                    @endforeach
                </div>
                @if($replyToId)
                    <div class="flex items-center justify-between px-2.5 py-1 rounded bg-bv-elevated text-[11px] text-bv-muted">
                        <span>Replying to message #{{ $replyToId }}</span>
                        <button type="button" wire:click="$set('replyToId', null)" class="text-rose-600">&times;</button>
                    </div>
                @endif
                <div class="flex items-center gap-2">
                    <label class="p-2 rounded-md border border-bv-border hover:bg-bv-elevated cursor-pointer text-bv-muted" title="Attach image, video or document">
                        <i data-lucide="paperclip" class="w-4 h-4"></i>
                        <input wire:model="attachments" type="file" multiple class="hidden">
                    </label>
                    <input x-ref="chatInput"
                           wire:model="messageBody"
                           @input="saveDraft($event.target.value); mentionOpen = /@\w*$/.test($event.target.value)"
                           @input.debounce.600ms="$wire.notifyTyping()"
                           type="text"
                           placeholder="Message {{ $activeGroup->name }}... (#BVX-101 to tag, @ to mention)"
                           class="bv-input flex-1">
                    <button type="submit" class="bv-btn-primary px-4 py-2">Send</button>
                </div>
                @if(!empty($attachments))
                    <div class="text-[11px] text-bv-accent">{{ count($attachments) }} file(s) staged</div>
                @endif
                @error('attachments.*') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
            </form>
        </div>

        {{-- Group Info, Members & Shared Media Drawer --}}
        @if($showGroupInfo)
            <div class="fixed inset-y-0 right-0 z-40 w-72 md:static md:w-64 border-l border-bv-border bg-bv-surface p-3 flex flex-col gap-3 overflow-y-auto shrink-0 shadow-bv-md md:shadow-none">
                <div class="flex items-center justify-between">
                    <div class="flex gap-2 text-xs">
                        <button wire:click="$set('drawerTab', 'members')" class="font-semibold {{ $drawerTab === 'members' ? 'text-bv-accent' : 'text-bv-subtle' }}">Members</button>
                        <button wire:click="$set('drawerTab', 'media')" class="font-semibold {{ $drawerTab === 'media' ? 'text-bv-accent' : 'text-bv-subtle' }}">Media ({{ $sharedMedia->count() }})</button>
                    </div>
                    <button wire:click="$set('showGroupInfo', false)" class="text-xs text-bv-subtle">&times;</button>
                </div>

                @if($drawerTab === 'media')
                    <div class="space-y-2 text-xs">
                        @forelse($sharedMedia as $media)
                            <a href="{{ route('attachments.chat.download', $media) }}" class="block p-2 rounded bg-bv-elevated border border-bv-border hover:border-bv-accent truncate">
                                <span class="font-medium block truncate">{{ $media->original_name }}</span>
                                <span class="text-[10px] text-bv-subtle">{{ strtoupper($media->media_type) }}</span>
                            </a>
                        @empty
                            <p class="text-bv-subtle text-center py-4">No shared files yet.</p>
                        @endforelse
                    </div>
                @else
                @can('manageMembers', $activeGroup)
                    <form wire:submit="addMember" class="space-y-1.5 pb-3 border-b border-bv-border">
                        <select wire:model="addMemberUserId" class="bv-input text-xs">
                            <option value="">Add member...</option>
                            @foreach($allUsers as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="bv-btn-primary w-full py-1">Add to Group</button>
                    </form>
                @endcan

                <div class="space-y-2 text-xs">
                    @foreach($activeGroup->activeMembers as $m)
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <x-avatar :user="$m->user" size="xs" />
                                <span class="truncate text-bv-text">{{ $m->user?->name }}</span>
                            </div>
                            @can('manageMembers', $activeGroup)
                                @if($m->user_id !== auth()->id())
                                    <button wire:click="removeMember({{ $m->id }})" class="text-[10px] text-rose-600 hover:underline">Remove</button>
                                @endif
                            @endcan
                        </div>
                    @endforeach
                </div>
                @endif
            </div>
        @endif
    @else
        <div class="flex-1 flex items-center justify-center">
            <x-empty-state icon="message-square" title="Select a discussion group" description="Choose a project group from the left or create a new one." />
        </div>
    @endif
</div>
