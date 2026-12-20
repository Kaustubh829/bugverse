<?php

namespace App\Livewire\Admin;

use App\Models\Project;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowStep;
use App\Models\WorkflowVersion;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Role;

#[Layout('components.layouts.app', ['title' => 'Workflow Builder'])]
class WorkflowBuilder extends Component
{
    public ?int $editingWorkflowId = null;
    public string $name = '';
    public string $description = '';
    public string $project_id = '';
    public string $trigger_event = 'ticket_raised';
    public string $fallback_status = 'draft';
    public array $condition_severities = [];
    public array $steps = [];

    public function mount(): void
    {
        if (! auth()->user()->hasScopedPermission('workflow.manage')) {
            abort(403);
        }
        $this->addStep();
    }

    public function addStep(): void
    {
        $this->steps[] = [
            'step_name' => 'Approval Step '.(count($this->steps) + 1),
            'approver_type' => 'role',
            'approver_id' => '',
            'approval_mode' => 'sequential',
            'sla_hours' => 12,
            'escalate_to_user_id' => '',
        ];
    }

    public function removeStep(int $index): void
    {
        unset($this->steps[$index]);
        $this->steps = array_values($this->steps);
    }

    public function editWorkflow(int $id): void
    {
        $wf = Workflow::with('versions.steps')->findOrFail($id);
        $this->editingWorkflowId = $wf->id;
        $this->name = $wf->name;
        $this->description = (string) $wf->description;
        $this->project_id = (string) ($wf->project_id ?? '');
        $this->trigger_event = $wf->trigger_event;
        $this->fallback_status = $wf->fallback_status;
        $this->condition_severities = $wf->conditions['severities'] ?? [];

        $latest = $wf->latestVersion();
        $this->steps = $latest ? $latest->steps->map(fn ($s) => [
            'step_name' => $s->step_name,
            'approver_type' => $s->approver_type,
            'approver_id' => (string) ($s->approver_id ?? ''),
            'approval_mode' => $s->approval_mode,
            'sla_hours' => $s->sla_hours,
            'escalate_to_user_id' => (string) ($s->escalate_to_user_id ?? ''),
        ])->toArray() : [];
    }

    public function resetForm(): void
    {
        $this->reset(['editingWorkflowId', 'name', 'description', 'project_id', 'condition_severities']);
        $this->trigger_event = 'ticket_raised';
        $this->fallback_status = 'draft';
        $this->steps = [];
        $this->addStep();
    }

    public function saveWorkflow(): void
    {
        if (! auth()->user()->hasScopedPermission('workflow.manage')) {
            abort(403);
        }

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'trigger_event' => ['required', 'in:ticket_raised,critical_severity,ticket_invalid,ticket_resolved'],
            'fallback_status' => ['required', 'in:draft,open'],
            'steps' => ['required', 'array', 'min:1'],
            'steps.*.step_name' => ['required', 'string', 'max:80'],
            'steps.*.approver_type' => ['required', 'in:role,user,reporting_manager'],
            'steps.*.approval_mode' => ['required', 'in:sequential,any_one_of,all_of'],
            'steps.*.sla_hours' => ['required', 'integer', 'min:1', 'max:720'],
        ]);

        DB::transaction(function () {
            $conditions = ! empty($this->condition_severities) ? ['severities' => $this->condition_severities] : null;

            if ($this->editingWorkflowId) {
                $wf = Workflow::findOrFail($this->editingWorkflowId);
                $newVersionNum = $wf->current_version + 1;
                $wf->update([
                    'name' => $this->name,
                    'description' => $this->description,
                    'project_id' => $this->project_id ? (int) $this->project_id : null,
                    'trigger_event' => $this->trigger_event,
                    'conditions' => $conditions,
                    'fallback_status' => $this->fallback_status,
                    'current_version' => $newVersionNum,
                ]);
            } else {
                $newVersionNum = 1;
                $wf = Workflow::create([
                    'name' => $this->name,
                    'description' => $this->description,
                    'project_id' => $this->project_id ? (int) $this->project_id : null,
                    'trigger_event' => $this->trigger_event,
                    'conditions' => $conditions,
                    'fallback_status' => $this->fallback_status,
                    'is_active' => true,
                    'current_version' => 1,
                    'created_by' => auth()->id(),
                ]);
            }

            $version = WorkflowVersion::create([
                'workflow_id' => $wf->id,
                'version' => $newVersionNum,
                'definition' => ['trigger' => $this->trigger_event, 'conditions' => $conditions, 'steps' => $this->steps],
                'created_by' => auth()->id(),
                'created_at' => now(),
            ]);

            foreach ($this->steps as $i => $step) {
                WorkflowStep::create([
                    'workflow_version_id' => $version->id,
                    'step_order' => $i + 1,
                    'step_name' => $step['step_name'],
                    'approver_type' => $step['approver_type'],
                    'approver_id' => $step['approver_type'] === 'reporting_manager' ? null : ($step['approver_id'] ? (int) $step['approver_id'] : null),
                    'approval_mode' => $step['approval_mode'],
                    'sla_hours' => (int) $step['sla_hours'],
                    'escalate_to_user_id' => ! empty($step['escalate_to_user_id']) ? (int) $step['escalate_to_user_id'] : null,
                ]);
            }

            AuditLogger::log('workflow.saved', Workflow::class, $wf->id, null, ['version' => $newVersionNum, 'name' => $wf->name]);
        });

        $this->resetForm();
        $this->dispatch('toast', message: 'Workflow saved & new version published.');
    }

    public function toggleActive(int $id): void
    {
        $wf = Workflow::findOrFail($id);
        $wf->update(['is_active' => ! $wf->is_active]);
        AuditLogger::log('workflow.toggled', Workflow::class, $wf->id, null, ['is_active' => $wf->is_active]);
    }

    public function render()
    {
        return view('livewire.admin.workflow-builder', [
            'workflows' => Workflow::with(['project', 'versions.steps'])->latest()->get(),
            'projects' => Project::orderBy('name')->get(['id', 'code', 'name']),
            'roles' => Role::where('project_id', 0)->orderBy('name')->get(['id', 'name']),
            'users' => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
