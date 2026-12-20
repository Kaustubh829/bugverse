<?php

namespace App\Livewire\Projects;

use App\Models\Project;
use App\Models\ProjectEnvironment;
use App\Models\ProjectMember;
use App\Models\ProjectModule;
use App\Services\AuditLogger;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'Projects'])]
class ProjectIndex extends Component
{
    public string $search = '';
    public bool $showCreate = false;
    public string $name = '';
    public string $code = '';
    public string $description = '';
    public string $start_date = '';

    public function createProject(): void
    {
        if (! auth()->user()->hasScopedPermission('project.create')) {
            abort(403);
        }

        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'alpha_num', 'min:2', 'max:10', 'unique:projects,code'],
            'description' => ['nullable', 'string', 'max:1000'],
            'start_date' => ['nullable', 'date'],
        ]);

        $project = Project::create([
            'name' => $data['name'],
            'code' => strtoupper($data['code']),
            'description' => $data['description'],
            'status' => 'active',
            'start_date' => $data['start_date'] ?: now()->toDateString(),
            'created_by' => auth()->id(),
        ]);

        ProjectModule::create(['project_id' => $project->id, 'name' => 'General']);
        ProjectEnvironment::create(['project_id' => $project->id, 'name' => 'Staging']);
        ProjectEnvironment::create(['project_id' => $project->id, 'name' => 'Production']);
        ProjectMember::create([
            'project_id' => $project->id,
            'user_id' => auth()->id(),
            'role_id' => auth()->user()->roles->first()?->id,
        ]);

        AuditLogger::log('project.created', Project::class, $project->id, null, $project->toArray());
        $this->reset(['showCreate', 'name', 'code', 'description', 'start_date']);
        $this->dispatch('toast', message: "Project {$project->code} created.");
    }

    public function render()
    {
        $user = auth()->user();
        if (! $user->hasScopedPermission('project.view')) {
            abort(403);
        }

        $query = Project::query()
            ->withCount(['tickets', 'members', 'releases'])
            ->when($this->search, fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'like', "%{$this->search}%")->orWhere('code', 'like', "%{$this->search}%")));

        if (! $user->hasScopedPermission('project.manage_all')) {
            $query->whereIn('id', $user->projectMemberships()->pluck('project_id'));
        }

        return view('livewire.projects.project-index', [
            'projects' => $query->orderBy('name')->get(),
        ]);
    }
}
