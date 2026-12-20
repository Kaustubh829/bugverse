<?php

namespace App\Livewire\Projects;

use App\Models\Project;
use App\Models\ProjectCustomField;
use App\Models\ProjectEnvironment;
use App\Models\ProjectMember;
use App\Models\ProjectModule;
use App\Models\Tag;
use App\Models\TicketTemplate;
use App\Models\User;
use App\Services\AuditLogger;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Role;

#[Layout('components.layouts.app', ['title' => 'Project Detail'])]
class ProjectDetail extends Component
{
    public Project $project;
    public string $tab = 'members';

    public string $editName = '';
    public string $editDescription = '';
    public string $editStatus = 'active';
    public bool $requireReassignReason = true;

    public string $newMemberUserId = '';
    public string $newMemberRoleId = '';
    public string $newModuleName = '';
    public string $newEnvName = '';

    // v2: Custom Fields, Tags, Templates
    public string $cfName = '';
    public string $cfType = 'text';
    public string $cfOptions = '';
    public bool $cfRequired = false;
    public string $newTagName = '';
    public string $newTagColor = '#5B5BD6';
    public string $tplName = '';
    public string $tplSeverity = 'medium';
    public string $tplDescription = '';

    public function mount(Project $project): void
    {
        if (! auth()->user()->canAccessProject($project->id) || ! auth()->user()->hasScopedPermission('project.view', $project->id)) {
            abort(403);
        }

        $this->project = $project;
        $this->editName = $project->name;
        $this->editDescription = (string) $project->description;
        $this->editStatus = $project->status;
        $this->requireReassignReason = (bool) $project->require_reassign_reason;
    }

    public function saveProject(): void
    {
        if (! auth()->user()->hasScopedPermission('project.edit', $this->project->id)) {
            abort(403);
        }

        $this->validate([
            'editName' => ['required', 'string', 'max:120'],
            'editStatus' => ['required', 'in:active,on_hold,archived'],
        ]);

        $old = $this->project->only(['name', 'description', 'status', 'require_reassign_reason']);
        $this->project->update([
            'name' => $this->editName,
            'description' => $this->editDescription,
            'status' => $this->editStatus,
            'require_reassign_reason' => $this->requireReassignReason,
        ]);

        AuditLogger::log('project.updated', Project::class, $this->project->id, $old, $this->project->only(array_keys($old)));
        $this->dispatch('toast', message: 'Project settings updated.');
    }

    public function addMember(): void
    {
        if (! auth()->user()->hasScopedPermission('project.manage_members', $this->project->id)) {
            abort(403);
        }

        $this->validate([
            'newMemberUserId' => ['required', 'exists:users,id'],
            'newMemberRoleId' => ['required', 'exists:roles,id'],
        ]);

        ProjectMember::updateOrCreate(
            ['project_id' => $this->project->id, 'user_id' => (int) $this->newMemberUserId],
            ['role_id' => (int) $this->newMemberRoleId]
        );

        AuditLogger::log('project.member_updated', Project::class, $this->project->id, null, [
            'user_id' => $this->newMemberUserId,
            'role_id' => $this->newMemberRoleId,
        ]);

        $this->reset(['newMemberUserId', 'newMemberRoleId']);
        $this->dispatch('toast', message: 'Project member saved.');
    }

    public function removeMember(int $memberId): void
    {
        if (! auth()->user()->hasScopedPermission('project.manage_members', $this->project->id)) {
            abort(403);
        }

        ProjectMember::where('project_id', $this->project->id)->where('id', $memberId)->delete();
        $this->dispatch('toast', message: 'Member removed from project.');
    }

    public function addModule(): void
    {
        if (! auth()->user()->hasScopedPermission('project.manage_settings', $this->project->id)) {
            abort(403);
        }
        $this->validate(['newModuleName' => ['required', 'string', 'max:80']]);
        ProjectModule::create(['project_id' => $this->project->id, 'name' => $this->newModuleName]);
        $this->newModuleName = '';
        $this->dispatch('toast', message: 'Module added.');
    }

    public function addEnvironment(): void
    {
        if (! auth()->user()->hasScopedPermission('project.manage_settings', $this->project->id)) {
            abort(403);
        }
        $this->validate(['newEnvName' => ['required', 'string', 'max:80']]);
        ProjectEnvironment::create(['project_id' => $this->project->id, 'name' => $this->newEnvName]);
        $this->newEnvName = '';
        $this->dispatch('toast', message: 'Environment added.');
    }

    public function addCustomField(): void
    {
        if (! auth()->user()->hasScopedPermission('project.manage_settings', $this->project->id)) {
            abort(403);
        }
        $this->validate(['cfName' => ['required', 'string', 'max:80'], 'cfType' => ['required', 'in:text,number,select,date']]);
        $key = \Illuminate\Support\Str::slug($this->cfName, '_');
        $options = $this->cfType === 'select'
            ? array_values(array_filter(array_map('trim', explode(',', $this->cfOptions))))
            : null;
        ProjectCustomField::updateOrCreate(
            ['project_id' => $this->project->id, 'field_key' => $key],
            ['name' => $this->cfName, 'field_type' => $this->cfType, 'options' => $options, 'is_required' => $this->cfRequired]
        );
        $this->reset(['cfName', 'cfOptions', 'cfRequired']);
        $this->dispatch('toast', message: 'Custom field saved.');
    }

    public function addTag(): void
    {
        if (! auth()->user()->hasScopedPermission('project.manage_settings', $this->project->id)) {
            abort(403);
        }
        $this->validate(['newTagName' => ['required', 'string', 'max:40']]);
        Tag::firstOrCreate(
            ['project_id' => $this->project->id, 'name' => trim($this->newTagName)],
            ['color' => $this->newTagColor]
        );
        $this->reset(['newTagName']);
        $this->dispatch('toast', message: 'Tag added.');
    }

    public function addTemplate(): void
    {
        if (! auth()->user()->hasScopedPermission('project.manage_settings', $this->project->id)) {
            abort(403);
        }
        $this->validate(['tplName' => ['required', 'string', 'max:100'], 'tplDescription' => ['required', 'string']]);
        TicketTemplate::create([
            'project_id' => $this->project->id,
            'name' => $this->tplName,
            'default_severity' => $this->tplSeverity,
            'default_priority' => 'p2',
            'description_template' => $this->tplDescription,
            'created_by' => auth()->id(),
        ]);
        $this->reset(['tplName', 'tplDescription']);
        $this->dispatch('toast', message: 'Ticket template saved.');
    }

    public function render()
    {
        return view('livewire.projects.project-detail', [
            'members' => $this->project->members()->with(['user', 'role'])->get(),
            'modules' => $this->project->modules()->orderBy('name')->get(),
            'environments' => $this->project->environments()->orderBy('name')->get(),
            'customFields' => ProjectCustomField::where('project_id', $this->project->id)->get(),
            'tags' => Tag::where('project_id', $this->project->id)->get(),
            'templates' => TicketTemplate::where('project_id', $this->project->id)->get(),
            'allUsers' => User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'email']),
            'roles' => Role::where('project_id', 0)->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
