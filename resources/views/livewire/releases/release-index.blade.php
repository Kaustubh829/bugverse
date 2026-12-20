<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-bv-text tracking-tight">Developer Release Notes</h1>
            <p class="text-xs text-bv-muted">Changelogs, structured QA test guides, and release-linked bug tracking.</p>
        </div>
        <div class="flex items-center gap-2">
            <select wire:model.live="projectId" class="bv-input w-44">
                <option value="">All Projects</option>
                @foreach($projects as $p)
                    <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="statusFilter" class="bv-input w-32">
                <option value="">All States</option>
                <option value="published">Published</option>
                <option value="draft">Draft</option>
            </select>
            @scopedcan('release.create')
                <button wire:click="$toggle('showCreate')" class="bv-btn-primary">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i> New Release
                </button>
            @endscopedcan
        </div>
    </div>

    @if($showCreate)
        <div class="bv-card p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Create Release Note</h2>
                <button wire:click="$set('showCreate', false)" class="text-xs text-bv-subtle">Cancel</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                    <label class="bv-label">Project *</label>
                    <select wire:model.live="project_id" class="bv-input">
                        <option value="">Select project...</option>
                        @foreach($projects as $p)
                            <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="bv-label">Version *</label>
                    <input wire:model="version" type="text" placeholder="e.g. v2.5.0" class="bv-input font-mono">
                </div>
                <div>
                    <label class="bv-label">Build Number</label>
                    <input wire:model="build_number" type="text" placeholder="e.g. 2026.12.20.1" class="bv-input font-mono">
                </div>
                <div>
                    <label class="bv-label">Release Date</label>
                    <input wire:model="release_date" type="date" class="bv-input">
                </div>
            </div>
            <div>
                <label class="bv-label">Release Title *</label>
                <input wire:model="title" type="text" placeholder="Summary of new implementation or release..." class="bv-input">
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="bv-label">Change Log *</label>
                    <textarea wire:model="change_log" rows="4" placeholder="What changed in this release..." class="bv-input"></textarea>
                </div>
                <div>
                    <label class="bv-label">QA Test Guide *</label>
                    <textarea wire:model="test_guide" rows="4" placeholder="What to test, step-by-step verification..." class="bv-input"></textarea>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label class="bv-label">Test Data</label>
                    <textarea wire:model="test_data" rows="2" class="bv-input"></textarea>
                </div>
                <div>
                    <label class="bv-label">Expected Results</label>
                    <textarea wire:model="expected_results" rows="2" class="bv-input"></textarea>
                </div>
                <div>
                    <label class="bv-label">Known Limitations</label>
                    <textarea wire:model="known_limitations" rows="2" class="bv-input"></textarea>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-bv-border">
                <button wire:click="createRelease(false)" class="bv-btn-secondary">Save Draft</button>
                @scopedcan('release.publish')
                    <button wire:click="createRelease(true)" class="bv-btn-primary">Publish &amp; Notify QA</button>
                @endscopedcan
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse($releases as $rel)
            <a href="{{ route('releases.show', $rel) }}" class="bv-card p-4 hover:border-bv-accent/60 transition-colors flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-bv-accent-soft text-bv-accent">{{ $rel->project->code }} {{ $rel->version }}</span>
                            <span class="text-[11px] px-2 py-0.5 rounded {{ $rel->status === 'published' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' }}">
                                {{ ucfirst($rel->status) }}
                            </span>
                        </div>
                        <span class="text-[11px] text-bv-subtle">{{ $rel->published_at?->format('M d, Y') ?? 'Draft' }}</span>
                    </div>
                    <h3 class="text-sm font-semibold text-bv-text mt-2">{{ $rel->title }}</h3>
                </div>
                <div class="mt-4 pt-3 border-t border-bv-border flex items-center justify-between text-[11px] text-bv-subtle">
                    <span>By {{ $rel->developer?->name }}</span>
                    <span>{{ $rel->raised_tickets_count }} bug(s) raised</span>
                </div>
            </a>
        @empty
            <div class="col-span-full bv-card">
                <x-empty-state icon="package-check" title="No releases yet" description="Developers can publish release notes with QA test guides here." />
            </div>
        @endforelse
    </div>
</div>
