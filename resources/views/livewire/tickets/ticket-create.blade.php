<div class="max-w-4xl space-y-5"
     x-data="{
         handlePaste(e) {
             const items = e.clipboardData?.items || [];
             for (const item of items) {
                 if (item.type.startsWith('image/')) {
                     const file = item.getAsFile();
                     if (file) {
                         @this.upload('attachments', file);
                         window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'Pasted screenshot attached!' } }));
                     }
                 }
             }
         }
     }"
     @paste.window="handlePaste($event)"
     wire:poll.20s="autosaveDraft">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-semibold text-bv-text tracking-tight">Raise Bug Ticket</h1>
            <p class="text-xs text-bv-muted">
                Provide clear reproduction steps. Paste screenshots directly (<kbd class="font-mono">Ctrl+V</kbd>).
                @if($autosavedAt)
                    <span class="ml-2 text-emerald-600 font-mono">Draft autosaved {{ $autosavedAt }}</span>
                @endif
            </p>
        </div>
        <div class="flex items-center gap-2">
            <div class="inline-flex rounded-md border border-bv-border bg-bv-elevated p-0.5 text-xs">
                <button type="button" wire:click="$set('createMode', 'quick')" class="px-2.5 py-1 rounded {{ $createMode === 'quick' ? 'bg-bv-surface text-bv-text font-medium shadow-bv-sm' : 'text-bv-muted' }}">Quick</button>
                <button type="button" wire:click="$set('createMode', 'detailed')" class="px-2.5 py-1 rounded {{ $createMode === 'detailed' ? 'bg-bv-surface text-bv-text font-medium shadow-bv-sm' : 'text-bv-muted' }}">Detailed</button>
            </div>
            <a href="{{ route('tickets.index') }}" class="bv-btn-secondary">Cancel</a>
        </div>
    </div>

    <div class="bv-card p-5 space-y-4">
        @if($templates->isNotEmpty() || $parentTickets->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pb-3 border-b border-bv-border">
                @if($templates->isNotEmpty())
                    <div>
                        <label class="bv-label">Apply Ticket Template</label>
                        <select wire:model="template_id" wire:change="applyTemplate($event.target.value)" class="bv-input">
                            <option value="">None (blank)</option>
                            @foreach($templates as $tpl)
                                <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if($parentTickets->isNotEmpty())
                    <div>
                        <label class="bv-label">Parent Ticket (optional)</label>
                        <select wire:model="parent_id" class="bv-input">
                            <option value="">None (standalone)</option>
                            @foreach($parentTickets as $pt)
                                <option value="{{ $pt->id }}">{{ $pt->ticket_no }} — {{ str()->limit($pt->title, 45) }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
        @endif
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label class="bv-label">Project *</label>
                <select wire:model.live="project_id" class="bv-input">
                    <option value="">Select project...</option>
                    @foreach($projects as $p)
                        <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                    @endforeach
                </select>
                @error('project_id') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="bv-label">Module *</label>
                <select wire:model="module_id" class="bv-input">
                    <option value="">Select module...</option>
                    @foreach($modules as $m)
                        <option value="{{ $m->id }}">{{ $m->name }}</option>
                    @endforeach
                </select>
                @error('module_id') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="bv-label">Environment</label>
                <select wire:model="environment_id" class="bv-input">
                    <option value="">Optional</option>
                    @foreach($environments as $env)
                        <option value="{{ $env->id }}">{{ $env->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div>
                <label class="bv-label">Severity *</label>
                <select wire:model="severity" class="bv-input">
                    @foreach($severities as $s)
                        <option value="{{ $s->slug }}">{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="bv-label">Priority *</label>
                <select wire:model="priority" class="bv-input">
                    @foreach($priorities as $pri)
                        <option value="{{ $pri->slug }}">{{ $pri->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="bv-label">Build Version</label>
                <input wire:model="build_version" type="text" placeholder="e.g. 2026.12.20" class="bv-input font-mono">
            </div>
            <div>
                <label class="bv-label">Linked Release</label>
                <select wire:model="release_id" class="bv-input">
                    <option value="">None</option>
                    @foreach($releases as $rel)
                        <option value="{{ $rel->id }}">{{ $rel->version }} — {{ $rel->title }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between">
                <label class="bv-label">Title * (max 200 chars)</label>
                <span class="text-[10px] font-mono text-bv-subtle">{{ strlen($title) }}/200</span>
            </div>
            <input wire:model.live.debounce.300ms="title" type="text" maxlength="200" placeholder="Concise summary of the bug..." class="bv-input">
            @error('title') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror

            @if($duplicates->isNotEmpty())
                <div class="mt-2 p-2.5 rounded-md bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 text-xs">
                    <p class="font-medium text-amber-800 dark:text-amber-300 mb-1">Possible duplicate tickets:</p>
                    @foreach($duplicates as $dup)
                        <a href="{{ route('tickets.show', $dup) }}" target="_blank" class="block text-[11px] text-bv-text hover:text-bv-accent">
                            <span class="font-mono font-semibold">{{ $dup->ticket_no }}</span> — {{ $dup->title }} ({{ $dup->status }})
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div>
            <label class="bv-label">Description *</label>
            <textarea wire:model="description" rows="4" placeholder="Detailed context of what happened..." class="bv-input"></textarea>
            @error('description') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>

        @if($createMode === 'detailed')
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div>
                <label class="bv-label">Steps to Reproduce</label>
                <textarea wire:model="steps_to_reproduce" rows="4" placeholder="1. Go to...&#10;2. Click..." class="bv-input"></textarea>
            </div>
            <div>
                <label class="bv-label">Expected Result</label>
                <textarea wire:model="expected_result" rows="4" placeholder="What should happen..." class="bv-input"></textarea>
            </div>
            <div>
                <label class="bv-label">Actual Result</label>
                <textarea wire:model="actual_result" rows="4" placeholder="What actually happened..." class="bv-input"></textarea>
            </div>
        </div>
        @endif

        @if($customFields->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-bv-border">
                @foreach($customFields as $cf)
                    <div>
                        <label class="bv-label">{{ $cf->name }}{{ $cf->is_required ? ' *' : '' }}</label>
                        @if($cf->field_type === 'select')
                            <select wire:model="customFieldValues.{{ $cf->field_key }}" class="bv-input">
                                <option value="">Select...</option>
                                @foreach($cf->options ?? [] as $opt)
                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                @endforeach
                            </select>
                        @else
                            <input wire:model="customFieldValues.{{ $cf->field_key }}" type="{{ $cf->field_type }}" class="bv-input">
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <div x-data="{ dragging: false }"
             @dragover.prevent="dragging = true"
             @dragleave.prevent="dragging = false"
             @drop.prevent="dragging = false; if ($event.dataTransfer.files.length) { $wire.uploadMultiple('attachments', $event.dataTransfer.files); }"
             :class="dragging ? 'border-bv-accent bg-bv-accent-soft/40' : 'border-bv-border'"
             class="p-3 rounded-lg border-2 border-dashed transition-colors">
            <label class="bv-label">Attachments — Drag &amp; drop, paste image, or browse (max {{ $maxFiles }} files, {{ $maxMb }} MB each)</label>
            <input wire:model="attachments" type="file" multiple class="block w-full text-xs text-bv-muted file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border file:border-bv-border file:text-xs file:font-medium file:bg-bv-elevated file:text-bv-text hover:file:bg-bv-border/60">
            @error('attachments') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
            @error('attachments.*') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="pt-3 border-t border-bv-border flex items-center justify-end gap-2">
            <button type="button" wire:click="submit(true)" wire:loading.attr="disabled" class="bv-btn-secondary">Save as Draft</button>
            <button type="button" wire:click="submit(false)" wire:loading.attr="disabled" class="bv-btn-primary">Submit Bug Ticket</button>
        </div>
    </div>
</div>
