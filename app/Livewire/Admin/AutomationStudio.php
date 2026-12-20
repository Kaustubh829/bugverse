<?php

namespace App\Livewire\Admin;

use App\Models\AutomationLog;
use App\Models\AutomationRule;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditLogger;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'Automation Studio'])]
class AutomationStudio extends Component
{
    public string $name = '';
    public string $project_id = '';
    public string $trigger_event = 'ticket_created';
    public array $condition_severities = [];
    public string $action_type = 'change_priority';
    public string $action_target = '';

    public function mount(): void
    {
        if (! auth()->user()->hasScopedPermission('workflow.manage')) {
            abort(403);
        }
    }

    public function createRule(): void
    {
        if (! auth()->user()->hasScopedPermission('workflow.manage')) {
            abort(403);
        }

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'trigger_event' => ['required', 'string'],
            'action_type' => ['required', 'string'],
        ]);

        $rule = AutomationRule::create([
            'project_id' => $this->project_id ? (int) $this->project_id : null,
            'name' => $this->name,
            'trigger_event' => $this->trigger_event,
            'conditions' => ! empty($this->condition_severities) ? ['severities' => $this->condition_severities] : null,
            'actions' => [['type' => $this->action_type, 'target' => $this->action_target]],
            'is_active' => true,
            'created_by' => auth()->id(),
        ]);

        AuditLogger::log('automation.created', AutomationRule::class, $rule->id, null, ['name' => $rule->name]);
        $this->reset(['name', 'project_id', 'condition_severities', 'action_target']);
        $this->dispatch('toast', message: "Automation rule \"{$rule->name}\" created.");
    }

    public function toggleRule(int $id): void
    {
        if (! auth()->user()->hasScopedPermission('workflow.manage')) {
            abort(403);
        }
        $rule = AutomationRule::findOrFail($id);
        $rule->update(['is_active' => ! $rule->is_active]);
    }

    public function render()
    {
        return view('livewire.admin.automation-studio', [
            'rules' => AutomationRule::with('project')->latest()->get(),
            'logs' => AutomationLog::with(['rule', 'ticket'])->latest('executed_at')->limit(30)->get(),
            'projects' => Project::orderBy('name')->get(['id', 'code', 'name']),
            'users' => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
