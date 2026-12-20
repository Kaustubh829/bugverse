<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-bv-text tracking-tight">Projects</h1>
            <p class="text-xs text-bv-muted">Independent products with scoped teams, modules, environments, and ticket numbering.</p>
        </div>
        <div class="flex items-center gap-2">
            <input wire:model.live.debounce.200ms="search" type="text" placeholder="Filter projects..." class="bv-input w-48">
            @scopedcan('project.create')
                <button wire:click="$set('showCreate', true)" class="bv-btn-primary">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i> New Project
                </button>
            @endscopedcan
        </div>
    </div>

    @if($showCreate)
        <form wire:submit="createProject" class="bv-card p-4 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Create Project</h2>
                <button type="button" wire:click="$set('showCreate', false)" class="text-xs text-bv-subtle hover:text-bv-text">Cancel</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="bv-label">Project Name</label>
                    <input wire:model="name" type="text" required class="bv-input" placeholder="e.g. Core Billing">
                    @error('name') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="bv-label">Key / Code</label>
                    <input wire:model="code" type="text" required maxlength="10" class="bv-input font-mono uppercase" placeholder="e.g. BILL">
                    @error('code') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="bv-label">Start Date</label>
                    <input wire:model="start_date" type="date" class="bv-input">
                </div>
            </div>
            <div>
                <label class="bv-label">Description</label>
                <textarea wire:model="description" rows="2" class="bv-input"></textarea>
            </div>
            <button type="submit" class="bv-btn-primary">Create Project</button>
        </form>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($projects as $p)
            <a href="{{ route('projects.show', $p) }}" class="bv-card p-4 hover:border-bv-accent/60 transition-colors flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-bv-accent-soft text-bv-accent">{{ $p->code }}</span>
                        <span class="text-[11px] px-2 py-0.5 rounded bg-bv-elevated text-bv-muted capitalize">{{ $p->status }}</span>
                    </div>
                    <h3 class="text-sm font-semibold text-bv-text mt-2.5">{{ $p->name }}</h3>
                    <p class="text-xs text-bv-muted mt-1 line-clamp-2">{{ $p->description ?: 'No description provided.' }}</p>
                </div>
                <div class="mt-4 pt-3 border-t border-bv-border flex items-center justify-between text-[11px] text-bv-subtle">
                    <span>{{ $p->tickets_count }} tickets</span>
                    <span>{{ $p->members_count }} members</span>
                    <span>{{ $p->releases_count }} releases</span>
                </div>
            </a>
        @empty
            <div class="col-span-full bv-card">
                <x-empty-state icon="folder-kanban" title="No projects found" description="Create a project or ask an administrator to add you to a project team." />
            </div>
        @endforelse
    </div>
</div>
