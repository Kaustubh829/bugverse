<?php

namespace App\Livewire\Releases;

use App\Models\Release;
use App\Models\ReleaseRevision;
use App\Services\HtmlSanitizer;
use App\Services\NotificationDispatcher;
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

    public function render()
    {
        $this->release->load(['project', 'developer', 'modules', 'attachments', 'revisions.editor', 'raisedTickets.assignee', 'fixedTickets']);

        return view('livewire.releases.release-detail');
    }
}
