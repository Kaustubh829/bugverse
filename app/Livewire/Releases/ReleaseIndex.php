<?php

namespace App\Livewire\Releases;

use App\Models\Project;
use App\Models\ProjectModule;
use App\Models\Release;
use App\Models\ReleaseAttachment;
use App\Models\ReleaseRevision;
use App\Services\HtmlSanitizer;
use App\Services\NotificationDispatcher;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app', ['title' => 'Releases'])]
class ReleaseIndex extends Component
{
    use WithFileUploads;

    public string $projectId = '';
    public string $statusFilter = '';
    public bool $showCreate = false;

    public string $project_id = '';
    public string $version = '';
    public string $build_number = '';
    public string $title = '';
    public string $release_date = '';
    public string $change_log = '';
    public string $test_guide = '';
    public string $test_data = '';
    public string $expected_results = '';
    public string $known_limitations = '';
    public array $moduleIds = [];
    public array $attachments = [];

    public function mount(): void
    {
        if (! auth()->user()->hasScopedPermission('release.view')) {
            abort(403);
        }
        $this->projectId = (string) (session('active_project_id') ?? '');
        $this->release_date = now()->toDateString();
    }

    public function createRelease(bool $publish, NotificationDispatcher $notifications)
    {
        $user = auth()->user();
        $pid = (int) $this->project_id;
        if (! $user->canAccessProject($pid) || ! $user->hasScopedPermission('release.create', $pid)) {
            abort(403);
        }
        if ($publish && ! $user->hasScopedPermission('release.publish', $pid)) {
            abort(403);
        }

        $this->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'version' => ['required', 'string', 'max:64'],
            'title' => ['required', 'string', 'max:200'],
            'change_log' => ['required', 'string'],
            'test_guide' => ['required', 'string'],
        ]);

        $release = Release::create([
            'project_id' => $pid,
            'developer_id' => $user->id,
            'version' => $this->version,
            'build_number' => $this->build_number ?: null,
            'title' => $this->title,
            'release_date' => $this->release_date ?: now()->toDateString(),
            'change_log' => HtmlSanitizer::clean($this->change_log),
            'test_guide' => HtmlSanitizer::clean($this->test_guide),
            'test_data' => $this->test_data ?: null,
            'expected_results' => $this->expected_results ?: null,
            'known_limitations' => $this->known_limitations ?: null,
            'status' => $publish ? 'published' : 'draft',
            'published_at' => $publish ? now() : null,
            'revision_number' => 1,
        ]);

        if (! empty($this->moduleIds)) {
            $release->modules()->sync(array_map('intval', $this->moduleIds));
        }

        foreach ($this->attachments as $file) {
            $path = $file->store('release-attachments', 'local');
            ReleaseAttachment::create([
                'release_id' => $release->id,
                'uploaded_by' => $user->id,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
                'mime' => $file->getMimeType() ?? 'application/octet-stream',
            ]);
        }

        ReleaseRevision::create([
            'release_id' => $release->id,
            'editor_id' => $user->id,
            'revision_number' => 1,
            'snapshot' => $release->only(['version', 'title', 'change_log', 'test_guide', 'status']),
            'change_summary' => $publish ? 'Initial release published' : 'Created draft',
            'created_at' => now(),
        ]);

        if ($publish) {
            $notifications->releasePublished($release);
        }

        $this->reset(['showCreate', 'version', 'build_number', 'title', 'change_log', 'test_guide', 'test_data', 'expected_results', 'known_limitations', 'moduleIds', 'attachments']);
        $this->dispatch('toast', message: $publish ? "Release {$release->version} published & QA notified." : "Release draft {$release->version} saved.");
    }

    public function render()
    {
        $user = auth()->user();
        $query = Release::query()
            ->with(['project:id,code,name', 'developer:id,name,avatar_color'])
            ->withCount('raisedTickets');

        if (! $user->hasScopedPermission('project.manage_all')) {
            $query->whereIn('project_id', $user->projectMemberships()->pluck('project_id'));
        }
        if ($this->projectId !== '') {
            $query->where('project_id', (int) $this->projectId);
        }
        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        $projects = $user->hasScopedPermission('project.manage_all')
            ? Project::orderBy('name')->get(['id', 'code', 'name'])
            : $user->projects()->orderBy('name')->get(['projects.id', 'projects.code', 'projects.name']);

        $modules = $this->project_id ? ProjectModule::where('project_id', (int) $this->project_id)->get() : collect();

        return view('livewire.releases.release-index', [
            'releases' => $query->latest()->get(),
            'projects' => $projects,
            'modules' => $modules,
        ]);
    }
}
